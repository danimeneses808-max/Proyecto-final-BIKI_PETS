<?php
/**
 * API PARA NEWSLETTER
 * POST /api/newsletter.php
 * 
 * Parámetros:
 * - email (string, requerido)
 * - nombre (string, opcional)
 * - accion (string) - 'suscribir' o 'desuscribir'
 */

require_once 'config.php';

// Solo permitir POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder_json([
        'success' => false,
        'error' => 'Método no permitido'
    ], 405);
}

// Obtener datos
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    $data = $_POST;
}

// Validar email
$email = sanitizar($data['email'] ?? '');

if (!validar_email($email)) {
    responder_json([
        'success' => false,
        'error' => 'Email inválido'
    ], 400);
}

$nombre = sanitizar($data['nombre'] ?? '');
$accion = $data['accion'] ?? 'suscribir';

try {
    if ($accion === 'suscribir') {
        // Verificar si ya existe
        $query_check = "SELECT id FROM newsletter_suscriptores WHERE email = ?";
        $existe = obtener_registro($query_check, [$email], 's');
        
        if ($existe) {
            // Si existe pero está inactivo, reactivar
            $query_update = "UPDATE newsletter_suscriptores SET activo = TRUE, fecha_confirmacion = NOW() WHERE email = ?";
            ejecutar_query($query_update, [$email], 's');
            
            responder_json([
                'success' => true,
                'message' => 'Ya estabas suscrito. Tu suscripción ha sido reactivada.'
            ], 200);
        }
        
        // Insertar nuevo suscriptor
        $query_insert = "INSERT INTO newsletter_suscriptores (email, nombre, activo, fecha_suscripcion, fecha_confirmacion) 
                        VALUES (?, ?, TRUE, NOW(), NOW())";
        
        $resultado = ejecutar_query($query_insert, [$email, $nombre], 'ss');
        
        if ($resultado) {
            // Registrar auditoría
            registrar_auditoria(null, 'NEWSLETTER_SUSCRIPCION', 'newsletter_suscriptores', 0, [
                'email' => $email,
                'nombre' => $nombre
            ]);
            
            responder_json([
                'success' => true,
                'message' => '¡Gracias por suscribirte! Recibirás las últimas noticias de BIKI-PETS.'
            ], 200);
        } else {
            throw new Exception('Error al guardar suscripción');
        }
        
    } elseif ($accion === 'desuscribir') {
        // Desuscribir
        $query_delete = "UPDATE newsletter_suscriptores SET activo = FALSE, fecha_baja = NOW() WHERE email = ?";
        
        $resultado = ejecutar_query($query_delete, [$email], 's');
        
        if ($resultado) {
            responder_json([
                'success' => true,
                'message' => 'Te has desuscrito de nuestro newsletter.'
            ], 200);
        } else {
            throw new Exception('Error al desuscribir');
        }
        
    } else {
        responder_json([
            'success' => false,
            'error' => 'Acción no válida'
        ], 400);
    }
    
} catch (Exception $e) {
    error_log("Newsletter Error: " . $e->getMessage());
    
    responder_json([
        'success' => false,
        'error' => 'Error en el servidor'
    ], 500);
}

?>
