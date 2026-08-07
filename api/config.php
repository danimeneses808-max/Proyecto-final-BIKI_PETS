<?php
/**
 * CONFIGURACIÓN DE CONEXIÓN A MYSQL
 * BIKI-PETS - Tienda Virtual de Mascotas
 * 
 * Credenciales MySQL:
 * Usuario: root
 * Contraseña: 1020460208Meneses*
 */

// Configuración de Base de Datos
define('DB_HOST', 'localhost:3306');
define('DB_USER', 'root');
define('DB_PASS', '1020460208Meneses*');
define('DB_NAME', 'biki_pets_db');
define('DB_CHARSET', 'utf8mb4');

// URLs de la aplicación
define('BASE_URL', 'http://localhost/Proyecto/Pagina Web/');
define('API_URL', BASE_URL . 'api/');

// Configuración de sesión
define('SESSION_NAME', 'bikipets_session');
define('SESSION_LIFETIME', 3600); // 1 hora

// Modo de error
define('DEBUG_MODE', true);

// ================================================
// CONEXIÓN A LA BASE DE DATOS
// ================================================

try {
    // Crear conexión con MySQLi
    $db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Verificar conexión
    if ($db->connect_error) {
        throw new Exception("Error de conexión: " . $db->connect_error);
    }
    
    // Configurar charset
    if (!$db->set_charset(DB_CHARSET)) {
        throw new Exception("Error al configurar charset: " . $db->error);
    }
    
    // Log de conexión exitosa
    if (DEBUG_MODE) {
        error_log("✅ Conexión a MySQL exitosa - " . date('Y-m-d H:i:s'));
    }
    
} catch (Exception $e) {
    // Manejar error de conexión
    http_response_code(500);
    
    $error_message = DEBUG_MODE 
        ? $e->getMessage() 
        : "Error de conexión a la base de datos";
    
    // Log del error
    error_log("❌ Error de conexión: " . $e->getMessage() . " - " . date('Y-m-d H:i:s'));
    
    // Mostrar error en JSON si es una petición AJAX
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'error' => $error_message
        ]);
    } else {
        die("Error: " . $error_message);
    }
    exit;
}

// ================================================
// FUNCIONES GLOBALES DE UTILIDAD
// ================================================

/**
 * Sanitizar entrada de datos
 */
function sanitizar($data) {
    global $db;
    
    if (is_array($data)) {
        return array_map('sanitizar', $data);
    }
    
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * Validar email
 */
function validar_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Validar contraseña
 */
function validar_password($password) {
    // Mínimo 8 caracteres, 1 mayúscula, 1 número, 1 carácter especial
    return preg_match('/^(?=.*[A-Z])(?=.*[0-9])(?=.*[!@#$%^&*])(?=.{8,})/', $password);
}

/**
 * Encriptar contraseña
 */
function encriptar_password($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

/**
 * Verificar contraseña
 */
function verificar_password($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Generar token aleatorio
 */
function generar_token($longitud = 32) {
    return bin2hex(random_bytes($longitud));
}

/**
 * Responder en JSON
 */
function responder_json($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Ejecutar query y retornar resultado
 */
function ejecutar_query($query, $params = [], $tipos = '') {
    global $db;
    
    try {
        // Preparar sentencia
        $stmt = $db->prepare($query);
        
        if (!$stmt) {
            throw new Exception("Error en preparación: " . $db->error);
        }
        
        // Bind parameters si existen
        if (!empty($params) && !empty($tipos)) {
            $stmt->bind_param($tipos, ...$params);
        }
        
        // Ejecutar
        if (!$stmt->execute()) {
            throw new Exception("Error en ejecución: " . $stmt->error);
        }
        
        return $stmt;
        
    } catch (Exception $e) {
        error_log("Query Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Obtener datos de una query
 */
function obtener_datos($query, $params = [], $tipos = '') {
    $stmt = ejecutar_query($query, $params, $tipos);
    
    if (!$stmt) {
        return false;
    }
    
    $resultado = $stmt->get_result();
    $datos = [];
    
    while ($fila = $resultado->fetch_assoc()) {
        $datos[] = $fila;
    }
    
    $stmt->close();
    
    return $datos;
}

/**
 * Obtener un solo registro
 */
function obtener_registro($query, $params = [], $tipos = '') {
    $datos = obtener_datos($query, $params, $tipos);
    
    if (is_array($datos) && count($datos) > 0) {
        return $datos[0];
    }
    
    return false;
}

/**
 * Insertar registro
 */
function insertar($tabla, $datos) {
    global $db;
    
    $campos = implode(', ', array_keys($datos));
    $placeholders = implode(', ', array_fill(0, count($datos), '?'));
    
    $query = "INSERT INTO $tabla ($campos) VALUES ($placeholders)";
    $stmt = ejecutar_query($query, array_values($datos), str_repeat('s', count($datos)));
    
    if (!$stmt) {
        return false;
    }
    
    return $db->insert_id;
}

/**
 * Actualizar registro
 */
function actualizar($tabla, $datos, $condicion) {
    $sets = [];
    foreach ($datos as $campo => $valor) {
        $sets[] = "$campo = ?";
    }
    
    $query = "UPDATE $tabla SET " . implode(', ', $sets) . " WHERE $condicion";
    $params = array_merge(array_values($datos), array_values($condicion));
    
    return ejecutar_query($query, $params, str_repeat('s', count($params)));
}

/**
 * Registrar log de auditoría
 */
function registrar_auditoria($usuario_id, $accion, $tabla, $registro_id, $cambios = null) {
    global $db;
    
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $query = "INSERT INTO logs_auditoria (usuario_id, accion, tabla_afectada, registro_id, cambios_nuevos, ip_address, user_agent) 
              VALUES (?, ?, ?, ?, ?, ?, ?)";
    
    $cambios_json = json_encode($cambios);
    $tipos = "issssss";
    
    return ejecutar_query(
        $query,
        [$usuario_id, $accion, $tabla, $registro_id, $cambios_json, $ip, $user_agent],
        $tipos
    );
}

// ================================================
// HEADERS DE SEGURIDAD
// ================================================

// Permitir CORS para desarrollo
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Max-Age: 3600');

// Headers de seguridad
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

// Iniciar sesión
session_start();

?>
