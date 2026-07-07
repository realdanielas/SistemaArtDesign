CREATE DATABASE IF NOT EXISTS sistema_art_design
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE sistema_art_design;

DROP TABLE IF EXISTS detalle_pedido;
DROP TABLE IF EXISTS ordenes_en_tiempo_real;
DROP TABLE IF EXISTS pedidos;
DROP TABLE IF EXISTS usuarios;
DROP TABLE IF EXISTS productos;
DROP TABLE IF EXISTS categorias;

CREATE TABLE usuarios (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  correo VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  tipo_usuario ENUM('1', '2') NOT NULL DEFAULT '1' COMMENT '1=Vendedor, 2=Administrador',
  google2fa_secret VARCHAR(32) NULL,
  google2fa_enabled TINYINT(1) NOT NULL DEFAULT 0,
  fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categorias (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL UNIQUE,
  fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE productos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(150) NOT NULL,
  descripcion TEXT NULL,
  precio DECIMAL(10,2) NOT NULL,
  stock INT NOT NULL DEFAULT 0,
  id_categoria INT UNSIGNED NOT NULL,
  fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_productos_categorias
    FOREIGN KEY (id_categoria) REFERENCES categorias(id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE clientes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre_comercial VARCHAR(150) NOT NULL DEFAULT '',
  razon_social VARCHAR(150) NOT NULL DEFAULT '',
  dui VARCHAR(20) NOT NULL DEFAULT '',
  nit VARCHAR(20) NOT NULL DEFAULT '',
  nrc VARCHAR(20) NOT NULL DEFAULT '',
  giro VARCHAR(150) NOT NULL DEFAULT '',
  correo VARCHAR(150) NULL DEFAULT NULL,
  tipo_cliente VARCHAR(30) NOT NULL DEFAULT 'consumidor_final',
  INDEX idx_clientes_nombre_comercial (nombre_comercial),
  INDEX idx_clientes_razon_social (razon_social)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pedidos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_vendedor INT UNSIGNED NOT NULL,
  id_cliente INT UNSIGNED NULL DEFAULT NULL,
  total DECIMAL(10,2) NOT NULL DEFAULT 0,
  canal ENUM('presencial', 'en_linea') NOT NULL DEFAULT 'presencial',
  tipo_comprobante ENUM('ticket', 'fcf', 'ccf') NOT NULL DEFAULT 'ticket',
  estado_pago ENUM('pendiente', 'cobrado') NOT NULL DEFAULT 'pendiente',
  estado_entrega ENUM('no_entregado', 'entregado') NOT NULL DEFAULT 'no_entregado',
  CONSTRAINT fk_pedidos_vendedor
    FOREIGN KEY (id_vendedor) REFERENCES usuarios(id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT fk_pedidos_cliente
    FOREIGN KEY (id_cliente) REFERENCES clientes(id)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE detalle_pedido (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_pedido INT UNSIGNED NOT NULL,
  id_producto INT UNSIGNED NOT NULL,
  cantidad INT UNSIGNED NOT NULL,
  precio_unitario DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_detalle_pedido_pedido
    FOREIGN KEY (id_pedido) REFERENCES pedidos(id)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT fk_detalle_pedido_producto
    FOREIGN KEY (id_producto) REFERENCES productos(id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE ordenes_en_tiempo_real (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_vendedor INT UNSIGNED NOT NULL,
  canal VARCHAR(50) NOT NULL,
  tipo_impresion VARCHAR(50) NOT NULL,
  cobrar_tiempo TINYINT(1) NOT NULL DEFAULT 1,
  inicio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fin DATETIME NULL,
  estado ENUM('activa', 'pausada', 'finalizada') NOT NULL DEFAULT 'activa',
  minutos_excedidos INT NOT NULL DEFAULT 0,
  monto_cobrado DECIMAL(10,2) NOT NULL DEFAULT 0,
  segundos_acumulados INT NOT NULL DEFAULT 0,
  CONSTRAINT fk_ordenes_tiempo_real_vendedor
    FOREIGN KEY (id_vendedor) REFERENCES usuarios(id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Administrador de prueba (password: password)
INSERT INTO usuarios (nombre, correo, password, tipo_usuario) VALUES
(
  'Administrador',
  'admin@sistemaartdesign.com',
  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
  '2'
);

-- Vendedor de prueba (password: password)
INSERT INTO usuarios (nombre, correo, password, tipo_usuario) VALUES
(
  'Vendedor Demo',
  'vendedor@sistemaartdesign.com',
  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
  '1'
);

INSERT INTO categorias (nombre) VALUES
('Ilustracion'),
('Branding');

INSERT INTO productos (nombre, descripcion, precio, stock, id_categoria) VALUES
(
  'Logo Corporativo',
  'Servicio de diseno de identidad visual.',
  350.00,
  20,
  (SELECT id FROM categorias WHERE nombre = 'Branding' LIMIT 1)
),
(
  'Pack de Ilustraciones',
  'Coleccion de ilustraciones personalizadas.',
  499.99,
  12,
  (SELECT id FROM categorias WHERE nombre = 'Ilustracion' LIMIT 1)
);
