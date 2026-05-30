-- =============================================================================
-- Migracion RBAC - Sistema Art Design (Laragon / MariaDB)
-- tipo_usuario ENUM('1','2'): 1 = Vendedor | 2 = Administrador
-- Ejecutar SOLO si tu tabla usuarios aun usa id_tipo_usuario + tipos_usuario
-- =============================================================================

USE sistema_art_design;

-- Paso 1: Agregar columna tipo_usuario si no existe
SET @col_exists = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'usuarios'
      AND COLUMN_NAME = 'tipo_usuario'
);

SET @sql_add_col = IF(
    @col_exists = 0,
    'ALTER TABLE usuarios ADD COLUMN tipo_usuario ENUM(''1'', ''2'') NOT NULL DEFAULT ''1'' AFTER password',
    'SELECT ''Columna tipo_usuario ya existe'' AS info'
);
PREPARE stmt_add_col FROM @sql_add_col;
EXECUTE stmt_add_col;
DEALLOCATE PREPARE stmt_add_col;

-- Paso 2: Migrar datos desde tipos_usuario (si aplica)
SET @fk_table_exists = (
    SELECT COUNT(*)
    FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'tipos_usuario'
);

SET @old_col_exists = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'usuarios'
      AND COLUMN_NAME = 'id_tipo_usuario'
);

SET @sql_migrate = IF(
    @fk_table_exists > 0 AND @old_col_exists > 0,
    'UPDATE usuarios u
     INNER JOIN tipos_usuario t ON t.id = u.id_tipo_usuario
     SET u.tipo_usuario = CASE WHEN t.nombre = ''Admin'' THEN ''2'' ELSE ''1'' END',
    'UPDATE usuarios SET tipo_usuario = ''2'' WHERE correo = ''admin@sistemaartdesign.com'''
);
PREPARE stmt_migrate FROM @sql_migrate;
EXECUTE stmt_migrate;
DEALLOCATE PREPARE stmt_migrate;

-- Paso 3: Eliminar FK y columna legacy id_tipo_usuario
SET @fk_name = (
    SELECT CONSTRAINT_NAME
    FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'usuarios'
      AND COLUMN_NAME = 'id_tipo_usuario'
      AND REFERENCED_TABLE_NAME IS NOT NULL
    LIMIT 1
);

SET @sql_drop_fk = IF(
    @fk_name IS NOT NULL,
    CONCAT('ALTER TABLE usuarios DROP FOREIGN KEY `', @fk_name, '`'),
    'SELECT ''Sin FK id_tipo_usuario'' AS info'
);
PREPARE stmt_drop_fk FROM @sql_drop_fk;
EXECUTE stmt_drop_fk;
DEALLOCATE PREPARE stmt_drop_fk;

SET @sql_drop_col = IF(
    @old_col_exists > 0,
    'ALTER TABLE usuarios DROP COLUMN id_tipo_usuario',
    'SELECT ''Columna id_tipo_usuario ya eliminada'' AS info'
);
PREPARE stmt_drop_col FROM @sql_drop_col;
EXECUTE stmt_drop_col;
DEALLOCATE PREPARE stmt_drop_col;

-- Paso 4 (opcional): eliminar tabla tipos_usuario si ya no se usa
-- DROP TABLE IF EXISTS tipos_usuario;

SELECT 'Migracion RBAC completada.' AS resultado;
