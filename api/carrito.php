<?php
/**
 * API PARA CARRITO DE COMPRAS
 * GET /api/carrito.php - Obtener carrito
 * POST /api/carrito.php - Agregar producto
 * DELETE /api/carrito.php - Eliminar producto
 * PUT /api/carrito.php - Actualizar cantidad
 * 
 * Parámetros:
 * - producto_id (int, requerido para POST/DELETE)
 * - cantidad (int, opcional, default: 1)
 * - usuario_id (int, opcional)
 */

require_once 'config.php';

try {
    $metodo = $_SERVER['REQUEST_METHOD'];
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data && $metodo !== 'GET') {
        $data = $_POST;
    }
    
    // Obtener sesión o ID de usuario
    $usuario_id = $data['usuario_id'] ?? $_SESSION['usuario_id'] ?? null;
    $sesion_id = $_COOKIE['PHPSESSID'] ?? session_id();
    
    switch ($metodo) {
        case 'GET':
            obtener_carrito($usuario_id, $sesion_id);
            break;
            
        case 'POST':
            agregar_a_carrito($data, $usuario_id, $sesion_id);
            break;
            
        case 'DELETE':
            eliminar_del_carrito($data, $usuario_id, $sesion_id);
            break;
            
        case 'PUT':
            actualizar_carrito($data, $usuario_id, $sesion_id);
            break;
            
        default:
            responder_json([
                'success' => false,
                'error' => 'Método no permitido'
            ], 405);
    }
    
} catch (Exception $e) {
    error_log("Carrito API Error: " . $e->getMessage());
    
    responder_json([
        'success' => false,
        'error' => 'Error en el servidor'
    ], 500);
}

/**
 * Obtener carrito
 */
function obtener_carrito($usuario_id, $sesion_id) {
    $query = "SELECT c.id, c.producto_id, c.cantidad, c.precio_unitario, 
                     p.nombre, p.imagen_principal, p.precio,
                     (c.cantidad * COALESCE(c.precio_unitario, p.precio)) as subtotal
              FROM carritos c
              JOIN productos p ON c.producto_id = p.id
              WHERE ";
    
    $params = [];
    $tipos = '';
    
    if ($usuario_id) {
        $query .= "c.usuario_id = ?";
        $params[] = $usuario_id;
        $tipos = 'i';
    } else {
        $query .= "c.sesion_id = ?";
        $params[] = $sesion_id;
        $tipos = 's';
    }
    
    $query .= " ORDER BY c.fecha_agregado DESC";
    
    $items = obtener_datos($query, $params, $tipos);
    
    // Calcular totales
    $total = 0;
    $cantidad_items = 0;
    
    if (is_array($items)) {
        foreach ($items as $item) {
            $total += $item['subtotal'];
            $cantidad_items += $item['cantidad'];
        }
    }
    
    responder_json([
        'success' => true,
        'items' => $items ?? [],
        'totales' => [
            'cantidad_items' => $cantidad_items,
            'subtotal' => round($total, 2),
            'impuesto' => round($total * 0.19, 2), // 19% IVA
            'costo_envio' => $total > 50 ? 0 : 5.00,
            'total' => round(($total * 1.19) + ($total > 50 ? 0 : 5.00), 2)
        ]
    ], 200);
}

/**
 * Agregar producto al carrito
 */
function agregar_a_carrito($data, $usuario_id, $sesion_id) {
    global $db;
    
    $producto_id = (int)($data['producto_id'] ?? 0);
    $cantidad = max(1, (int)($data['cantidad'] ?? 1));
    
    if ($producto_id <= 0) {
        responder_json([
            'success' => false,
            'error' => 'Producto inválido'
        ], 400);
    }
    
    // Obtener precio del producto
    $query_producto = "SELECT id, nombre, precio FROM productos WHERE id = ?";
    $producto = obtener_registro($query_producto, [$producto_id], 'i');
    
    if (!$producto) {
        responder_json([
            'success' => false,
            'error' => 'Producto no encontrado'
        ], 404);
    }
    
    // Verificar si ya existe en el carrito
    $query_check = "SELECT id, cantidad FROM carritos 
                    WHERE producto_id = ? AND ";
    
    if ($usuario_id) {
        $query_check .= "usuario_id = ?";
        $check = obtener_registro($query_check, [$producto_id, $usuario_id], 'ii');
    } else {
        $query_check .= "sesion_id = ?";
        $check = obtener_registro($query_check, [$producto_id, $sesion_id], 'is');
    }
    
    if ($check) {
        // Actualizar cantidad
        $nueva_cantidad = $check['cantidad'] + $cantidad;
        $query_update = "UPDATE carritos SET cantidad = ? WHERE id = ?";
        ejecutar_query($query_update, [$nueva_cantidad, $check['id']], 'ii');
    } else {
        // Insertar nuevo item
        $query_insert = "INSERT INTO carritos (usuario_id, sesion_id, producto_id, cantidad, precio_unitario)
                        VALUES (?, ?, ?, ?, ?)";
        
        $user = $usuario_id ?: NULL;
        ejecutar_query($query_insert, [$user, $sesion_id, $producto_id, $cantidad, $producto['precio']], 'isiii');
    }
    
    responder_json([
        'success' => true,
        'message' => $cantidad . 'x ' . $producto['nombre'] . ' agregado al carrito',
        'producto' => $producto
    ], 200);
}

/**
 * Eliminar producto del carrito
 */
function eliminar_del_carrito($data, $usuario_id, $sesion_id) {
    $producto_id = (int)($data['producto_id'] ?? 0);
    
    if ($producto_id <= 0) {
        responder_json([
            'success' => false,
            'error' => 'Producto inválido'
        ], 400);
    }
    
    $query = "DELETE FROM carritos WHERE producto_id = ? AND ";
    
    if ($usuario_id) {
        $query .= "usuario_id = ?";
        ejecutar_query($query, [$producto_id, $usuario_id], 'ii');
    } else {
        $query .= "sesion_id = ?";
        ejecutar_query($query, [$producto_id, $sesion_id], 'is');
    }
    
    responder_json([
        'success' => true,
        'message' => 'Producto eliminado del carrito'
    ], 200);
}

/**
 * Actualizar cantidad en carrito
 */
function actualizar_carrito($data, $usuario_id, $sesion_id) {
    $producto_id = (int)($data['producto_id'] ?? 0);
    $cantidad = max(0, (int)($data['cantidad'] ?? 0));
    
    if ($producto_id <= 0) {
        responder_json([
            'success' => false,
            'error' => 'Producto inválido'
        ], 400);
    }
    
    if ($cantidad <= 0) {
        // Si cantidad es 0, eliminar
        eliminar_del_carrito($data, $usuario_id, $sesion_id);
        return;
    }
    
    $query = "UPDATE carritos SET cantidad = ? WHERE producto_id = ? AND ";
    
    if ($usuario_id) {
        $query .= "usuario_id = ?";
        ejecutar_query($query, [$cantidad, $producto_id, $usuario_id], 'iii');
    } else {
        $query .= "sesion_id = ?";
        ejecutar_query($query, [$cantidad, $producto_id, $sesion_id], 'iis');
    }
    
    responder_json([
        'success' => true,
        'message' => 'Carrito actualizado'
    ], 200);
}

?>
