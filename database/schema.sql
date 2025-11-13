-- ============================================
-- ESQUEMA DE BASE DE DATOS - TIENDA E-COMMERCE
-- ============================================
-- Versión: 1.0
-- Descripción: Sistema completo de tienda online con gestión de usuarios, productos, categorías y pedidos
-- ============================================

-- Eliminar base de datos si existe y crear nueva
DROP DATABASE IF EXISTS tienda;
CREATE DATABASE tienda CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tienda;

-- ============================================
-- TABLA: roles
-- Descripción: Roles de usuario del sistema
-- ============================================
CREATE TABLE roles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE,
    descripcion VARCHAR(255) DEFAULT NULL,
    permisos TEXT DEFAULT NULL COMMENT 'JSON con permisos',
    estado TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1=Activo, 0=Inactivo',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_modificacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_estado (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLA: usuarios
-- Descripción: Usuarios del sistema (clientes y administradores)
-- ============================================
CREATE TABLE usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombres VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    clave VARCHAR(255) NOT NULL COMMENT 'Password hasheado con password_hash()',
    telefono VARCHAR(20) DEFAULT NULL,
    direccion TEXT DEFAULT NULL,
    ciudad VARCHAR(100) DEFAULT NULL,
    codigo_postal VARCHAR(10) DEFAULT NULL,
    pais VARCHAR(100) DEFAULT 'Colombia',
    id_rol INT UNSIGNED NOT NULL DEFAULT 2 COMMENT '1=Admin, 2=Cliente',
    estado TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1=Activo, 0=Inactivo, 2=Suspendido',
    email_verificado TINYINT(1) NOT NULL DEFAULT 0,
    token_verificacion VARCHAR(100) DEFAULT NULL,
    token_recuperacion VARCHAR(100) DEFAULT NULL,
    token_expiracion DATETIME DEFAULT NULL,
    ultimo_acceso DATETIME DEFAULT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_modificacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_rol) REFERENCES roles(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_email (email),
    INDEX idx_rol (id_rol),
    INDEX idx_estado (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLA: categorias
-- Descripción: Categorías de productos
-- ============================================
CREATE TABLE categorias (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    descripcion TEXT DEFAULT NULL,
    imagen VARCHAR(255) DEFAULT NULL,
    icono VARCHAR(50) DEFAULT NULL COMMENT 'Clase de Font Awesome',
    orden INT DEFAULT 0,
    estado TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1=Activo, 0=Inactivo',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_modificacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_slug (slug),
    INDEX idx_estado (estado),
    INDEX idx_orden (orden)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLA: productos
-- Descripción: Productos de la tienda
-- ============================================
CREATE TABLE productos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(50) NOT NULL UNIQUE,
    nombre VARCHAR(200) NOT NULL,
    slug VARCHAR(200) NOT NULL UNIQUE,
    descripcion TEXT DEFAULT NULL,
    descripcion_corta VARCHAR(500) DEFAULT NULL,
    precio DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    precio_oferta DECIMAL(10,2) DEFAULT NULL,
    costo DECIMAL(10,2) DEFAULT NULL COMMENT 'Precio de costo',
    stock INT NOT NULL DEFAULT 0,
    stock_minimo INT DEFAULT 5,
    imagen VARCHAR(255) DEFAULT NULL,
    galeria TEXT DEFAULT NULL COMMENT 'JSON con array de imágenes',
    peso DECIMAL(8,2) DEFAULT NULL COMMENT 'Peso en kg',
    dimensiones VARCHAR(100) DEFAULT NULL COMMENT 'LxWxH en cm',
    id_categoria INT UNSIGNED NOT NULL,
    marca VARCHAR(100) DEFAULT NULL,
    modelo VARCHAR(100) DEFAULT NULL,
    sku VARCHAR(100) DEFAULT NULL,
    tags TEXT DEFAULT NULL COMMENT 'Etiquetas separadas por comas',
    destacado TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1=Destacado en homepage',
    nuevo TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1=Nuevo producto',
    oferta TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1=En oferta',
    visitas INT UNSIGNED DEFAULT 0,
    ventas INT UNSIGNED DEFAULT 0,
    estado TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1=Activo, 0=Inactivo',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_modificacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_categoria) REFERENCES categorias(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_codigo (codigo),
    INDEX idx_slug (slug),
    INDEX idx_categoria (id_categoria),
    INDEX idx_precio (precio),
    INDEX idx_destacado (destacado),
    INDEX idx_estado (estado),
    FULLTEXT idx_busqueda (nombre, descripcion, tags)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLA: pedidos
-- Descripción: Pedidos realizados por los clientes
-- ============================================
CREATE TABLE pedidos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    numero_pedido VARCHAR(20) NOT NULL UNIQUE,
    id_usuario INT UNSIGNED NOT NULL,
    total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    subtotal DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    impuestos DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    descuento DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    costo_envio DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    metodo_pago VARCHAR(50) NOT NULL COMMENT 'paypal, tarjeta, transferencia, efectivo',
    estado_pago VARCHAR(30) NOT NULL DEFAULT 'pendiente' COMMENT 'pendiente, pagado, rechazado, reembolsado',
    estado_envio VARCHAR(30) NOT NULL DEFAULT 'pendiente' COMMENT 'pendiente, procesando, enviado, entregado, cancelado',
    transaccion_id VARCHAR(255) DEFAULT NULL COMMENT 'ID de PayPal u otro gateway',
    -- Datos de facturación
    nombre_facturacion VARCHAR(200) NOT NULL,
    email_facturacion VARCHAR(150) NOT NULL,
    telefono_facturacion VARCHAR(20) DEFAULT NULL,
    direccion_facturacion TEXT NOT NULL,
    ciudad_facturacion VARCHAR(100) NOT NULL,
    codigo_postal_facturacion VARCHAR(10) DEFAULT NULL,
    pais_facturacion VARCHAR(100) DEFAULT 'Colombia',
    -- Datos de envío
    nombre_envio VARCHAR(200) DEFAULT NULL,
    direccion_envio TEXT DEFAULT NULL,
    ciudad_envio VARCHAR(100) DEFAULT NULL,
    codigo_postal_envio VARCHAR(10) DEFAULT NULL,
    pais_envio VARCHAR(100) DEFAULT NULL,
    notas TEXT DEFAULT NULL,
    codigo_seguimiento VARCHAR(100) DEFAULT NULL,
    fecha_pago DATETIME DEFAULT NULL,
    fecha_envio DATETIME DEFAULT NULL,
    fecha_entrega DATETIME DEFAULT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_modificacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_numero_pedido (numero_pedido),
    INDEX idx_usuario (id_usuario),
    INDEX idx_estado_pago (estado_pago),
    INDEX idx_estado_envio (estado_envio),
    INDEX idx_fecha_creacion (fecha_creacion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLA: detalle_pedidos
-- Descripción: Detalle de productos en cada pedido
-- ============================================
CREATE TABLE detalle_pedidos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_pedido INT UNSIGNED NOT NULL,
    id_producto INT UNSIGNED NOT NULL,
    cantidad INT NOT NULL DEFAULT 1,
    precio_unitario DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    nombre_producto VARCHAR(200) NOT NULL COMMENT 'Guardado para histórico',
    codigo_producto VARCHAR(50) DEFAULT NULL,
    imagen_producto VARCHAR(255) DEFAULT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pedido) REFERENCES pedidos(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_producto) REFERENCES productos(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_pedido (id_pedido),
    INDEX idx_producto (id_producto)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLA: carrito
-- Descripción: Carrito de compras temporal
-- ============================================
CREATE TABLE carrito (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT UNSIGNED DEFAULT NULL COMMENT 'NULL para usuarios no registrados',
    session_id VARCHAR(255) NOT NULL COMMENT 'ID de sesión para usuarios no registrados',
    id_producto INT UNSIGNED NOT NULL,
    cantidad INT NOT NULL DEFAULT 1,
    precio DECIMAL(10,2) NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_modificacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_producto) REFERENCES productos(id) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX idx_usuario (id_usuario),
    INDEX idx_session (session_id),
    INDEX idx_producto (id_producto)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLA: cupones
-- Descripción: Cupones de descuento
-- ============================================
CREATE TABLE cupones (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(50) NOT NULL UNIQUE,
    descripcion VARCHAR(255) DEFAULT NULL,
    tipo VARCHAR(20) NOT NULL COMMENT 'porcentaje, fijo',
    valor DECIMAL(10,2) NOT NULL,
    minimo_compra DECIMAL(10,2) DEFAULT NULL,
    usos_maximos INT DEFAULT NULL COMMENT 'NULL = ilimitado',
    usos_actuales INT DEFAULT 0,
    fecha_inicio DATE DEFAULT NULL,
    fecha_fin DATE DEFAULT NULL,
    estado TINYINT(1) NOT NULL DEFAULT 1,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_modificacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_codigo (codigo),
    INDEX idx_estado (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLA: resenas
-- Descripción: Reseñas de productos
-- ============================================
CREATE TABLE resenas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_producto INT UNSIGNED NOT NULL,
    id_usuario INT UNSIGNED NOT NULL,
    calificacion TINYINT(1) NOT NULL COMMENT '1-5 estrellas',
    titulo VARCHAR(200) DEFAULT NULL,
    comentario TEXT DEFAULT NULL,
    verificado TINYINT(1) DEFAULT 0 COMMENT '1=Compra verificada',
    estado TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0=Pendiente, 1=Aprobado, 2=Rechazado',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_modificacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_producto) REFERENCES productos(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX idx_producto (id_producto),
    INDEX idx_usuario (id_usuario),
    INDEX idx_estado (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLA: configuracion
-- Descripción: Configuración general del sistema
-- ============================================
CREATE TABLE configuracion (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    clave VARCHAR(100) NOT NULL UNIQUE,
    valor TEXT DEFAULT NULL,
    tipo VARCHAR(50) DEFAULT 'text' COMMENT 'text, number, boolean, json',
    descripcion VARCHAR(255) DEFAULT NULL,
    fecha_modificacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_clave (clave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLA: logs_actividad
-- Descripción: Registro de actividades importantes
-- ============================================
CREATE TABLE logs_actividad (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT UNSIGNED DEFAULT NULL,
    accion VARCHAR(100) NOT NULL,
    descripcion TEXT DEFAULT NULL,
    ip VARCHAR(45) DEFAULT NULL,
    user_agent TEXT DEFAULT NULL,
    datos_adicionales TEXT DEFAULT NULL COMMENT 'JSON con información extra',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_usuario (id_usuario),
    INDEX idx_accion (accion),
    INDEX idx_fecha (fecha_creacion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- DATOS INICIALES
-- ============================================

-- Insertar roles por defecto
INSERT INTO roles (id, nombre, descripcion, permisos, estado) VALUES
(1, 'Administrador', 'Acceso total al sistema', '{"all": true}', 1),
(2, 'Cliente', 'Usuario cliente de la tienda', '{"shopping": true}', 1),
(3, 'Vendedor', 'Gestiona productos y pedidos', '{"products": true, "orders": true}', 1);

-- Insertar usuario administrador por defecto
-- Contraseña: admin123 (CAMBIAR DESPUÉS)
INSERT INTO usuarios (id, nombres, apellidos, email, clave, id_rol, estado, email_verificado) VALUES
(1, 'Administrador', 'Sistema', 'admin@tienda.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 1, 1);

-- Insertar categorías de ejemplo
INSERT INTO categorias (nombre, slug, descripcion, icono, orden, estado) VALUES
('Electrónicos', 'electronicos', 'Productos electrónicos y gadgets', 'fa-laptop', 1, 1),
('Ropa', 'ropa', 'Ropa y accesorios para hombre y mujer', 'fa-tshirt', 2, 1),
('Hogar', 'hogar', 'Artículos para el hogar y decoración', 'fa-home', 3, 1),
('Deportes', 'deportes', 'Equipamiento deportivo y fitness', 'fa-futbol', 4, 1),
('Libros', 'libros', 'Libros físicos y digitales', 'fa-book', 5, 1),
('Juguetes', 'juguetes', 'Juguetes para niños y niñas', 'fa-gamepad', 6, 1);

-- Insertar productos de ejemplo
INSERT INTO productos (codigo, nombre, slug, descripcion, descripcion_corta, precio, stock, imagen, id_categoria, destacado, estado) VALUES
('PROD-001', 'Laptop HP 15.6"', 'laptop-hp-156', 'Laptop HP con procesador Intel Core i5, 8GB RAM, 256GB SSD', 'Laptop potente para trabajo y estudio', 899.99, 15, 'laptop-hp.jpg', 1, 1, 1),
('PROD-002', 'Camiseta Deportiva', 'camiseta-deportiva', 'Camiseta deportiva de alta calidad, material transpirable', 'Ideal para entrenamientos', 29.99, 50, 'camiseta.jpg', 2, 0, 1),
('PROD-003', 'Lámpara LED Moderna', 'lampara-led-moderna', 'Lámpara LED de diseño moderno para sala o dormitorio', 'Iluminación eficiente y elegante', 45.00, 30, 'lampara.jpg', 3, 1, 1),
('PROD-004', 'Balón de Fútbol', 'balon-futbol', 'Balón de fútbol profesional, tamaño oficial', 'Para entrenamientos y partidos', 35.50, 25, 'balon.jpg', 4, 0, 1),
('PROD-005', 'Libro: El Principito', 'libro-principito', 'Edición especial del clásico literario', 'Un viaje mágico y filosófico', 15.99, 100, 'libro.jpg', 5, 1, 1);

-- Insertar configuración básica
INSERT INTO configuracion (clave, valor, tipo, descripcion) VALUES
('sitio_nombre', 'Mi Tienda Online', 'text', 'Nombre del sitio web'),
('sitio_email', 'contacto@tutienda.com', 'text', 'Email de contacto'),
('sitio_telefono', '+1234567890', 'text', 'Teléfono de contacto'),
('moneda', 'USD', 'text', 'Moneda del sitio'),
('impuesto_porcentaje', '19', 'number', 'Porcentaje de IVA'),
('costo_envio_base', '5.00', 'number', 'Costo base de envío'),
('envio_gratis_desde', '100.00', 'number', 'Monto mínimo para envío gratis'),
('productos_por_pagina', '12', 'number', 'Productos por página en listados'),
('mantenimiento', '0', 'boolean', 'Modo mantenimiento (0=No, 1=Sí)');

-- ============================================
-- VISTAS ÚTILES
-- ============================================

-- Vista: Productos con información completa
CREATE VIEW vista_productos_completa AS
SELECT
    p.*,
    c.nombre AS categoria_nombre,
    c.slug AS categoria_slug,
    CASE
        WHEN p.precio_oferta IS NOT NULL AND p.precio_oferta > 0
        THEN p.precio_oferta
        ELSE p.precio
    END AS precio_final,
    CASE
        WHEN p.precio_oferta IS NOT NULL AND p.precio_oferta > 0
        THEN ROUND(((p.precio - p.precio_oferta) / p.precio) * 100, 2)
        ELSE 0
    END AS descuento_porcentaje,
    (SELECT AVG(calificacion) FROM resenas WHERE id_producto = p.id AND estado = 1) AS calificacion_promedio,
    (SELECT COUNT(*) FROM resenas WHERE id_producto = p.id AND estado = 1) AS total_resenas
FROM productos p
INNER JOIN categorias c ON p.id_categoria = c.id;

-- Vista: Resumen de pedidos
CREATE VIEW vista_resumen_pedidos AS
SELECT
    p.*,
    u.nombres,
    u.apellidos,
    u.email,
    COUNT(dp.id) AS total_productos,
    SUM(dp.cantidad) AS total_items
FROM pedidos p
INNER JOIN usuarios u ON p.id_usuario = u.id
LEFT JOIN detalle_pedidos dp ON p.id = dp.id_pedido
GROUP BY p.id;

-- ============================================
-- FIN DEL ESQUEMA
-- ============================================
