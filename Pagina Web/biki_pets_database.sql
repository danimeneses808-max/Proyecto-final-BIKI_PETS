-- ================================================
-- BASE DE DATOS BIKI-PETS
-- Sistema de Tienda Virtual de Mascotas
-- Creada: 14 de abril de 2026
-- ================================================

-- Crear base de datos
CREATE DATABASE IF NOT EXISTS biki_pets_db;
USE biki_pets_db;

-- ================================================
-- 1. TABLA DE USUARIOS
-- ================================================
CREATE TABLE IF NOT EXISTS usuarios (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    telefono VARCHAR(20),
    direccion TEXT,
    ciudad VARCHAR(50),
    pais VARCHAR(50),
    codigo_postal VARCHAR(10),
    foto_perfil VARCHAR(255),
    rol ENUM('cliente', 'admin', 'vendedor') DEFAULT 'cliente',
    estado ENUM('activo', 'inactivo', 'bloqueado') DEFAULT 'activo',
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    ultimo_login DATETIME,
    INDEX(email),
    INDEX(estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================
-- 2. TABLA DE CATEGORÍAS
-- ================================================
CREATE TABLE IF NOT EXISTS categorias (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    descripcion TEXT,
    icono VARCHAR(255),
    imagen VARCHAR(255),
    slug VARCHAR(100) UNIQUE NOT NULL,
    estado ENUM('activo', 'inactivo') DEFAULT 'activo',
    orden INT DEFAULT 0,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX(slug),
    INDEX(estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================
-- 3. TABLA DE PRODUCTOS
-- ================================================
CREATE TABLE IF NOT EXISTS productos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(150) NOT NULL,
    descripcion TEXT,
    precio DECIMAL(10, 2) NOT NULL,
    precio_original DECIMAL(10, 2),
    descuento INT DEFAULT 0,
    categoria_id INT NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    imagen_principal VARCHAR(255),
    imagenes_adicionales JSON,
    marca VARCHAR(100),
    codigo_sku VARCHAR(50) UNIQUE,
    peso_gramos DECIMAL(8, 2),
    dimensiones JSON,
    material VARCHAR(100),
    tipo_mascota ENUM('perro', 'gato', 'conejo', 'hamster', 'otro', 'todos') DEFAULT 'todos',
    calificacion_promedio DECIMAL(3, 2) DEFAULT 0,
    cantidad_resenas INT DEFAULT 0,
    estado ENUM('disponible', 'agotado', 'descontinuado') DEFAULT 'disponible',
    destacado BOOLEAN DEFAULT FALSE,
    premium BOOLEAN DEFAULT FALSE,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY(categoria_id) REFERENCES categorias(id),
    INDEX(categoria_id),
    INDEX(tipo_mascota),
    INDEX(destacado),
    INDEX(estado),
    FULLTEXT INDEX(nombre, descripcion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================
-- 4. TABLA DE RESEÑAS/COMENTARIOS
-- ================================================
CREATE TABLE IF NOT EXISTS resenas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    producto_id INT NOT NULL,
    usuario_id INT NOT NULL,
    calificacion INT NOT NULL CHECK(calificacion >= 1 AND calificacion <= 5),
    titulo VARCHAR(200),
    comentario TEXT,
    imagen_resena VARCHAR(255),
    utiles INT DEFAULT 0,
    no_utiles INT DEFAULT 0,
    estado ENUM('pendiente', 'aprobado', 'rechazado') DEFAULT 'pendiente',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(producto_id) REFERENCES productos(id) ON DELETE CASCADE,
    FOREIGN KEY(usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX(producto_id),
    INDEX(usuario_id),
    INDEX(calificacion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================
-- 5. TABLA DE CARRITOS
-- ================================================
CREATE TABLE IF NOT EXISTS carritos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    usuario_id INT,
    sesion_id VARCHAR(255),
    producto_id INT NOT NULL,
    cantidad INT NOT NULL DEFAULT 1,
    precio_unitario DECIMAL(10, 2),
    fecha_agregado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY(usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY(producto_id) REFERENCES productos(id) ON DELETE CASCADE,
    INDEX(usuario_id),
    INDEX(sesion_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================
-- 6. TABLA DE FAVORITOS
-- ================================================
CREATE TABLE IF NOT EXISTS favoritos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    usuario_id INT NOT NULL,
    producto_id INT NOT NULL,
    fecha_agregado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY(producto_id) REFERENCES productos(id) ON DELETE CASCADE,
    UNIQUE KEY unique_favorito (usuario_id, producto_id),
    INDEX(usuario_id),
    INDEX(producto_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================
-- 7. TABLA DE ÓRDENES/PEDIDOS
-- ================================================
CREATE TABLE IF NOT EXISTS ordenes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    usuario_id INT NOT NULL,
    numero_orden VARCHAR(50) UNIQUE NOT NULL,
    estado ENUM('pendiente', 'confirmada', 'procesando', 'enviada', 'entregada', 'cancelada', 'devolucion') DEFAULT 'pendiente',
    subtotal DECIMAL(10, 2) NOT NULL,
    impuesto DECIMAL(10, 2) DEFAULT 0,
    descuento DECIMAL(10, 2) DEFAULT 0,
    costo_envio DECIMAL(10, 2) DEFAULT 0,
    total DECIMAL(10, 2) NOT NULL,
    metodo_pago ENUM('tarjeta', 'transferencia', 'paypal', 'mercadopago', 'otro') DEFAULT 'tarjeta',
    estado_pago ENUM('pendiente', 'pagado', 'rechazado', 'reembolsado') DEFAULT 'pendiente',
    direccion_envio TEXT NOT NULL,
    ciudad_envio VARCHAR(100),
    codigo_postal_envio VARCHAR(10),
    numero_seguimiento VARCHAR(100),
    datos_envio JSON,
    notas TEXT,
    fecha_pedido TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_entrega DATETIME,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY(usuario_id) REFERENCES usuarios(id),
    INDEX(usuario_id),
    INDEX(estado),
    INDEX(estado_pago),
    INDEX(numero_orden)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================
-- 8. TABLA DE DETALLES DE ÓRDENES
-- ================================================
CREATE TABLE IF NOT EXISTS detalles_orden (
    id INT PRIMARY KEY AUTO_INCREMENT,
    orden_id INT NOT NULL,
    producto_id INT NOT NULL,
    cantidad INT NOT NULL,
    precio_unitario DECIMAL(10, 2) NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY(orden_id) REFERENCES ordenes(id) ON DELETE CASCADE,
    FOREIGN KEY(producto_id) REFERENCES productos(id),
    INDEX(orden_id),
    INDEX(producto_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================
-- 9. TABLA DE SUSCRIPCIÓN A NEWSLETTER
-- ================================================
CREATE TABLE IF NOT EXISTS newsletter_suscriptores (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(100) UNIQUE NOT NULL,
    nombre VARCHAR(100),
    activo BOOLEAN DEFAULT TRUE,
    tipo_interes SET('promociones', 'noticias', 'productos', 'tips') DEFAULT 'promociones,noticias',
    fecha_suscripcion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_confirmacion DATETIME,
    token_confirmacion VARCHAR(255),
    fecha_baja DATETIME,
    INDEX(email),
    INDEX(activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================
-- 10. TABLA DE CUPONES/DESCUENTOS
-- ================================================
CREATE TABLE IF NOT EXISTS cupones (
    id INT PRIMARY KEY AUTO_INCREMENT,
    codigo VARCHAR(50) UNIQUE NOT NULL,
    descripcion TEXT,
    tipo ENUM('porcentaje', 'monto_fijo') DEFAULT 'porcentaje',
    valor DECIMAL(10, 2) NOT NULL,
    minimo_compra DECIMAL(10, 2) DEFAULT 0,
    cantidad_disponible INT,
    cantidad_usada INT DEFAULT 0,
    categoria_id INT,
    valido_desde DATE NOT NULL,
    valido_hasta DATE NOT NULL,
    estado ENUM('activo', 'inactivo', 'agotado') DEFAULT 'activo',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(categoria_id) REFERENCES categorias(id),
    INDEX(codigo),
    INDEX(estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================
-- 11. TABLA DE HISTORIAL DE CUPONES USADOS
-- ================================================
CREATE TABLE IF NOT EXISTS cupones_usados (
    id INT PRIMARY KEY AUTO_INCREMENT,
    cupon_id INT NOT NULL,
    usuario_id INT,
    orden_id INT,
    email_usado VARCHAR(100),
    descuento_aplicado DECIMAL(10, 2),
    fecha_uso TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(cupon_id) REFERENCES cupones(id),
    FOREIGN KEY(usuario_id) REFERENCES usuarios(id),
    FOREIGN KEY(orden_id) REFERENCES ordenes(id),
    INDEX(cupon_id),
    INDEX(usuario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================
-- 12. TABLA DE CONTACTOS/MENSAJES
-- ================================================
CREATE TABLE IF NOT EXISTS contactos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    telefono VARCHAR(20),
    asunto VARCHAR(200) NOT NULL,
    mensaje TEXT NOT NULL,
    tipo_consulta ENUM('general', 'soporte', 'reclamo', 'sugerencia', 'otro') DEFAULT 'general',
    estado ENUM('nuevo', 'leido', 'respondido', 'cerrado') DEFAULT 'nuevo',
    respuesta TEXT,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_respuesta DATETIME,
    INDEX(email),
    INDEX(estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================
-- 13. TABLA DE CONFIGURACIÓN
-- ================================================
CREATE TABLE IF NOT EXISTS configuracion (
    id INT PRIMARY KEY AUTO_INCREMENT,
    clave VARCHAR(100) UNIQUE NOT NULL,
    valor TEXT,
    tipo ENUM('texto', 'numero', 'booleano', 'json') DEFAULT 'texto',
    descripcion VARCHAR(255),
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX(clave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================
-- 14. TABLA DE LOGS/AUDITORÍA
-- ================================================
CREATE TABLE IF NOT EXISTS logs_auditoria (
    id INT PRIMARY KEY AUTO_INCREMENT,
    usuario_id INT,
    accion VARCHAR(200) NOT NULL,
    tabla_afectada VARCHAR(100),
    registro_id INT,
    cambios_anteriores JSON,
    cambios_nuevos JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    fecha_hora TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(usuario_id) REFERENCES usuarios(id),
    INDEX(usuario_id),
    INDEX(fecha_hora)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================
-- INSERTAR DATOS DE EJEMPLO
-- ================================================

-- Insertar categorías
INSERT INTO categorias (nombre, descripcion, slug, estado, orden) VALUES
('Alimentos para Perros', 'Comida premium y balanceada para perros', 'alimentos-perros', 'activo', 1),
('Alimentos para Gatos', 'Alimentos especializados para gatos', 'alimentos-gatos', 'activo', 2),
('Juguetes', 'Juguetes interactivos y seguros', 'juguetes', 'activo', 3),
('Accesorios', 'Collares, correas y más', 'accesorios', 'activo', 4),
('Salud y Cuidado', 'Vitaminas, shampoos y medicinas', 'salud-cuidado', 'activo', 5),
('Camas y Muebles', 'Camas, casitas y muebles para mascotas', 'camas-muebles', 'activo', 6);

-- Insertar productos de ejemplo
INSERT INTO productos (nombre, descripcion, precio, precio_original, descuento, categoria_id, stock, marca, tipo_mascota, estado, destacado) VALUES
('Alimento Premium Perros 20kg', 'Alimento balanceado con proteínas naturales', 45.99, 57.49, 20, 1, 50, 'PetPro', 'perro', 'disponible', TRUE),
('Juguete Interactivo Inteligente', 'Juguete que dispensa premios automáticamente', 29.99, NULL, 0, 3, 30, 'SmartPet', 'todos', 'disponible', TRUE),
('Collar GPS para Mascotas', 'Rastreo en tiempo real de tu mascota', 199.99, NULL, 0, 4, 15, 'TrackPet', 'todos', 'disponible', FALSE),
('Cama Ortopédica Premium', 'Cama con soporte para articulaciones', 84.99, 99.99, 15, 6, 20, 'ComfortPet', 'perro', 'disponible', TRUE),
('Alimento para Gatos Deluxe', 'Comida gourmet para gatos exigentes', 39.99, NULL, 0, 2, 40, 'PetPro', 'gato', 'disponible', FALSE);

-- Insertar usuario admin
INSERT INTO usuarios (nombre, email, password, telefono, rol, estado) VALUES
('Admin BIKI-PETS', 'admin@bikipets.com', SHA2('admin123', 256), '3245515004', 'admin', 'activo');

-- Insertar usuario cliente de prueba
INSERT INTO usuarios (nombre, email, password, telefono, direccion, rol, estado) VALUES
('Cliente Demo', 'cliente@bikipets.com', SHA2('cliente123', 256), '3001234567', 'Calle Principal 123, Apto 5', 'cliente', 'activo');

-- Insertar configuración
INSERT INTO configuracion (clave, valor, tipo, descripcion) VALUES
('nombre_tienda', 'BIKI-PETS', 'texto', 'Nombre de la tienda'),
('telefono_soporte', '3245515004', 'texto', 'Teléfono de soporte'),
('email_contacto', 'soporte@bikipets.com', 'texto', 'Email de contacto'),
('costo_envio_base', '5.00', 'numero', 'Costo base de envío'),
('impuesto_ventas', '19', 'numero', 'Porcentaje de impuesto a las ventas'),
('cantidad_productos_por_pagina', '12', 'numero', 'Productos por página en tienda');

-- ================================================
-- CREAR ÍNDICES ADICIONALES PARA OPTIMIZACIÓN
-- ================================================

-- Índice para búsquedas rápidas de productos por fecha
ALTER TABLE productos ADD INDEX idx_fecha_creacion (fecha_creacion DESC);

-- Índice para órdenes por usuario y fecha
ALTER TABLE ordenes ADD INDEX idx_usuario_fecha (usuario_id, fecha_pedido DESC);

-- Índice para carrito y sesión
ALTER TABLE carritos ADD INDEX idx_sesion_fecha (sesion_id, fecha_agregado);

-- ================================================
-- FIN DE LA ESTRUCTURA
-- ================================================
-- Total de tablas: 14
-- Estructura lista para producción
-- ================================================
