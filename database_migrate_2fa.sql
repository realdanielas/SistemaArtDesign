-- Migracion 2FA (TOTP) - ejecutar si la tabla usuarios ya existe sin estas columnas
USE sistema_art_design;

ALTER TABLE usuarios
  ADD COLUMN google2fa_secret VARCHAR(32) NULL AFTER tipo_usuario;

ALTER TABLE usuarios
  ADD COLUMN google2fa_enabled TINYINT(1) NOT NULL DEFAULT 0 AFTER google2fa_secret;
