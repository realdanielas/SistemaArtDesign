<?php
require_once __DIR__ . '/../config/db.php';

if (!isLoggedIn()) {
    http_response_code(401);
    exit('Sesion no valida.');
}

if (!isEmployee()) {
    http_response_code(403);
    exit('Acceso denegado.');
}
?>
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <h2 class="h5 mb-3">Mi perfil</h2>
        <form id="form-editar-perfil" novalidate>
            <input type="hidden" name="id" id="perfil-id" value="<?= (int) getUserId(); ?>">
            <div class="mb-3">
                <label for="perfil-nombre" class="form-label">Nombre</label>
                <input type="text" class="form-control" id="perfil-nombre" name="nombre" required maxlength="100">
            </div>
            <div class="mb-3">
                <label for="perfil-correo" class="form-label">Correo</label>
                <input type="email" class="form-control" id="perfil-correo" name="correo" required maxlength="150">
            </div>
            <div class="mb-3">
                <label for="perfil-password" class="form-label">Contrasena (opcional)</label>
                <input type="password" class="form-control" id="perfil-password" name="password" minlength="8" maxlength="72">
            </div>
            <div class="mb-3">
                <label class="form-label">Rol</label>
                <input type="text" class="form-control" value="<?= e(roleDisplayName()); ?>" readonly disabled>
            </div>
            <button type="submit" class="btn btn-primary" id="btn-guardar-perfil">Guardar cambios</button>
        </form>
    </div>
</div>
