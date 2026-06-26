<?php
/**
 * API DE PRODUCTOS
 * GET /api/productos.php
 * 
 * Parámetros:
 * - id (string, opcional) - Obtener producto específico
 * - categoria (string, opcional) - Filtrar por categoría
 * - pagina (int, opcional) - Número de página
 * - limite (int, opcional) - Productos por página (default: 12)
 * - buscar (string, opcional) - Búsqueda por nombre
 * - ordenar (string, opcional) - Ordenación (precio_asc, precio_desc, nuevo, popular)
 * 
 * Respuestas:
 * - 200: Productos obtenidos
 * - 404: Producto no encontrado
 * - 500: Error de servidor
 */

require_once 'config.php';

// Solo permitir GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responder_json([
        'success' => false,
        'error' => 'Método no permitido'
    ], 405);
}

try {
    // Obtener parámetros
    $id = $_GET['id'] ?? null;
    $categoria = $_GET['categoria'] ?? null;
    $pagina = (int)($_GET['pagina'] ?? 1);
    $limite = min((int)($_GET['limite'] ?? 12), 50); // Máximo 50
    $buscar = $_GET['buscar'] ?? null;
    $ordenar = $_GET['ordenar'] ?? 'nuevo';
    
    // Si solicitan un producto específico
    if ($id) {
        $query = "SELECT p.*, c.nombre as categoria_nombre 
                  FROM productos p 
                  LEFT JOIN categorias c ON p.categoria_id = c.id 
                  WHERE p.id = ? AND p.estado = 'disponible'";
        
        $producto = obtener_registro($query, [$id], 'i');
        
        if (!$producto) {
            responder_json([
                'success' => false,
                'error' => 'Producto no encontrado'
            ], 404);
        }
        
        responder_json([
            'success' => true,
            'producto' => $producto
        ], 200);
    }
    
    // Construir query para lista de productos
    $query = "SELECT p.*, c.nombre as categoria_nombre 
              FROM productos p 
              LEFT JOIN categorias c ON p.categoria_id = c.id 
              WHERE p.estado = 'disponible'";
    
    $params = [];
    $tipos = '';
    
    // Filtrar por categoría
    if ($categoria) {
        $query .= " AND c.slug = ?";
        $params[] = $categoria;
        $tipos .= 's';
    }
    
    // Búsqueda por nombre
    if ($buscar) {
        $query .= " AND (p.nombre LIKE ? OR p.descripcion LIKE ?)";
        $buscar_term = '%' . $buscar . '%';
        $params[] = $buscar_term;
        $params[] = $buscar_term;
        $tipos .= 'ss';
    }
    
    // Ordenación
    switch ($ordenar) {
        case 'precio_asc':
            $query .= " ORDER BY p.precio ASC";
            break;
        case 'precio_desc':
            $query .= " ORDER BY p.precio DESC";
            break;
        case 'popular':
            $query .= " ORDER BY p.calificacion_promedio DESC, p.cantidad_resenas DESC";
            break;
        case 'nuevo':
        default:
            $query .= " ORDER BY p.fecha_creacion DESC";
            break;
    }
    
    // Obtener total para paginación
    $query_count = "SELECT COUNT(*) as total FROM productos p 
                    LEFT JOIN categorias c ON p.categoria_id = c.id 
                    WHERE p.estado = 'disponible'";
    
    if ($categoria) {
        $query_count .= " AND c.slug = ?";
    }
    
    if ($buscar) {
        $query_count .= " AND (p.nombre LIKE ? OR p.descripcion LIKE ?)";
    }
    
    $resultado_count = obtener_registro($query_count, $params, $tipos);
    $total = $resultado_count['total'] ?? 0;
    $total_paginas = ceil($total / $limite);
    
    // Paginar
    $offset = ($pagina - 1) * $limite;
    $query .= " LIMIT $offset, $limite";
    
    // Ejecutar query
    $productos = obtener_datos($query, $params, $tipos);
    
    responder_json([
        'success' => true,
        'productos' => $productos,
        'paginacion' => [
            'pagina_actual' => $pagina,
            'total_paginas' => $total_paginas,
            'por_pagina' => $limite,
            'total_productos' => $total
        ]
    ], 200);
    
} catch (Exception $e) {
    error_log("Productos API Error: " . $e->getMessage());
    
    responder_json([
        'success' => false,
        'error' => 'Error al obtener productos'
    ], 500);
}

?>
