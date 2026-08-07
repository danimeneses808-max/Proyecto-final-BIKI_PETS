<?php
/**
 * API DE LOGIN/AUTENTICACIÓN
 * POST /api/login.php
 * 
 * Parámetros:
 * - email (string, requerido)
 * - password (string, requerido)
 * 
 * Respuestas:
 * - 200: Login exitoso
 * - 400: Datos inválidos
 * - 401: Credenciales incorrectas
 * - 500: Error de servidor
 */

require_once 'config.php';

// Solo permitir POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder_json([
        'success' => false,
        'error' => 'Método no permitido'
    ], 405);
}

// Obtener datos del formulario
$data = json_decode(file_get_contents('php://input'), true);

// Validar que se envíen datos
if (!$data) {
    $data = $_POST;
}

// Validar campos requeridos
if (empty($data['email']) || empty($data['password'])) {
    responder_json([
        'success' => false,
        'error' => 'Email y contraseña son requeridos'
    ], 400);
}

// Sanitizar datos
$email = sanitizar($data['email']);
$password = $data['password'];

// Validar formato de email
if (!validar_email($email)) {
    responder_json([
        'success' => false,
        'error' => 'Email inválido'
    ], 400);
}

try {
    // Buscar usuario por email
    $query = "SELECT id, nombre, email, password, rol, estado FROM usuarios WHERE email = ?";
    $usuario = obtener_registro($query, [$email], 's');
    
    // Verificar que el usuario exista
    if (!$usuario) {
        responder_json([
            'success' => false,
            'error' => 'Credenciales incorrectas'
        ], 401);
    }
    
    // Verificar que el usuario esté activo
    if ($usuario['estado'] !== 'activo') {
        responder_json([
            'success' => false,
            'error' => 'Usuario inactivo o bloqueado'
        ], 401);
    }
    
    // Verificar contraseña
    if (!verificar_password($password, $usuario['password'])) {
        responder_json([
            'success' => false,
            'error' => 'Credenciales incorrectas'
        ], 401);
    }
    
    // Actualizar último login
    $query_update = "UPDATE usuarios SET ultimo_login = NOW() WHERE id = ?";
    ejecutar_query($query_update, [$usuario['id']], 'i');
    
    // Registrar en auditoría
    registrar_auditoria($usuario['id'], 'LOGIN', 'usuarios', $usuario['id']);
    
    // Crear sesión
    $_SESSION['usuario_id'] = $usuario['id'];
    $_SESSION['usuario_email'] = $usuario['email'];
    $_SESSION['usuario_nombre'] = $usuario['nombre'];
    $_SESSION['usuario_rol'] = $usuario['rol'];
    $_SESSION['login_time'] = time();
    
    // Generar token JWT (opcional, para API calls futuro)
    $token = generar_token(64);
    
    // Guardar token en base de datos (opcional)
    // $query_token = "UPDATE usuarios SET token_api = ? WHERE id = ?";
    // ejecutar_query($query_token, [$token, $usuario['id']], 'si');
    
    // Respuesta exitosa
    responder_json([
        'success' => true,
        'message' => 'Login exitoso',
        'usuario' => [
            'id' => $usuario['id'],
            'nombre' => $usuario['nombre'],
            'email' => $usuario['email'],
            'rol' => $usuario['rol']
        ],
        'token' => $token
    ], 200);
    
} catch (Exception $e) {
    // Log de error
    error_log("Login Error: " . $e->getMessage());
    
    responder_json([
        'success' => false,
        'error' => 'Error en el servidor'
    ], 500);
}

?>
