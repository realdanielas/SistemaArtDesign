-- Actualización: producto "Servicio de Tiempo Excedente" para cobros automáticos
-- Ejecutar en phpMyAdmin sobre la base de datos sistema_art_design

USE sistema_art_design;

INSERT INTO productos (nombre, descripcion, precio, stock, id_categoria, fecha_registro)
SELECT
    'Servicio de Tiempo Excedente',
    'Cargo automatico por tiempo excedente en ordenes.',
    0.00,
    9999,
    (SELECT id FROM categorias ORDER BY id ASC LIMIT 1),
    NOW()
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM productos WHERE nombre = 'Servicio de Tiempo Excedente' LIMIT 1
)
AND EXISTS (
    SELECT 1 FROM categorias LIMIT 1
);

INSERT INTO productos (nombre, descripcion, precio, stock, id_categoria, fecha_registro)
SELECT
    'Tiempo de diseño',
    'Cargo manual por minutos de diseno registrados en el cronometro.',
    0.15,
    999999,
    (SELECT id FROM categorias ORDER BY id ASC LIMIT 1),
    NOW()
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM productos WHERE nombre = 'Tiempo de diseño' LIMIT 1
)
AND EXISTS (
    SELECT 1 FROM categorias LIMIT 1
);

-- ---------------------------------------------------------------------------
-- Facturacion formal El Salvador: directorio de clientes y datos tributarios
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS clientes (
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

-- Columnas en pedidos (idempotente: no falla si la columna ya existe)
SET @sad_db = DATABASE();

SET @sql_id_cliente = (
    SELECT IF(
        EXISTS(
            SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = @sad_db
              AND TABLE_NAME = 'pedidos'
              AND COLUMN_NAME = 'id_cliente'
        ),
        'SELECT ''Columna id_cliente ya existe'' AS info',
        'ALTER TABLE pedidos ADD COLUMN id_cliente INT UNSIGNED NULL DEFAULT NULL AFTER id_vendedor'
    )
);
PREPARE stmt_id_cliente FROM @sql_id_cliente;
EXECUTE stmt_id_cliente;
DEALLOCATE PREPARE stmt_id_cliente;

SET @sql_tipo_comp = (
    SELECT IF(
        EXISTS(
            SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = @sad_db
              AND TABLE_NAME = 'pedidos'
              AND COLUMN_NAME = 'tipo_comprobante'
        ),
        'SELECT ''Columna tipo_comprobante ya existe'' AS info',
        'ALTER TABLE pedidos ADD COLUMN tipo_comprobante ENUM(''ticket'', ''fcf'', ''ccf'') NOT NULL DEFAULT ''ticket'' AFTER canal'
    )
);
PREPARE stmt_tipo_comp FROM @sql_tipo_comp;
EXECUTE stmt_tipo_comp;
DEALLOCATE PREPARE stmt_tipo_comp;

SET @sql_fk_cliente = (
    SELECT IF(
        EXISTS(
            SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
            WHERE TABLE_SCHEMA = @sad_db
              AND TABLE_NAME = 'pedidos'
              AND CONSTRAINT_NAME = 'fk_pedidos_cliente'
              AND CONSTRAINT_TYPE = 'FOREIGN KEY'
        ),
        'SELECT ''FK fk_pedidos_cliente ya existe'' AS info',
        'ALTER TABLE pedidos ADD CONSTRAINT fk_pedidos_cliente FOREIGN KEY (id_cliente) REFERENCES clientes(id) ON UPDATE CASCADE ON DELETE SET NULL'
    )
);
PREPARE stmt_fk_cliente FROM @sql_fk_cliente;
EXECUTE stmt_fk_cliente;
DEALLOCATE PREPARE stmt_fk_cliente;

-- Campo correo en clientes (idempotente)
SET @sql_correo_cliente = (
    SELECT IF(
        EXISTS(
            SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = @sad_db
              AND TABLE_NAME = 'clientes'
              AND COLUMN_NAME = 'correo'
        ),
        'SELECT ''Columna correo ya existe'' AS info',
        'ALTER TABLE clientes ADD COLUMN correo VARCHAR(150) NULL DEFAULT NULL AFTER giro'
    )
);
PREPARE stmt_correo_cliente FROM @sql_correo_cliente;
EXECUTE stmt_correo_cliente;
DEALLOCATE PREPARE stmt_correo_cliente;
