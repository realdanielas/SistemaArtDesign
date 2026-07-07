<?php
require_once __DIR__ . '/../config/db.php';

if (!isLoggedIn()) {
    http_response_code(401);
    exit('Sesion no valida.');
}

if (!isAdmin()) {
    http_response_code(403);
    exit('Acceso denegado.');
}
?>
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <h2 class="h5 mb-0">Gestion de Usuarios</h2>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#usuarioCrearModal">
                <i class="bi bi-plus-circle me-1"></i>Nuevo Usuario
            </button>
        </div>

        <div class="row g-2 mb-3">
            <div class="col-md-6">
                <label for="usuarios-buscar" class="form-label small mb-1">Buscar</label>
                <input type="search" class="form-control form-control-sm" id="usuarios-buscar" placeholder="Filtrar por palabra clave...">
            </div>
            <div class="col-md-4">
                <label for="usuarios-orden" class="form-label small mb-1">Ordenar por nombre</label>
                <select class="form-select form-select-sm" id="usuarios-orden">
                    <option value="asc">A - Z</option>
                    <option value="desc">Z - A</option>
                </select>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="d-none">ID</th>
                        <th>Nombre</th>
                        <th>Correo</th>
                        <th>Tipo</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody id="usuarios-tbody">
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">Cargando usuarios...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="usuarioCrearModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="form-crear-usuario" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title">Registrar nuevo usuario</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="crear-nombre" class="form-label">Nombre</label>
                        <input type="text" class="form-control" id="crear-nombre" name="nombre" required maxlength="100">
                        <div class="invalid-feedback">El nombre es obligatorio.</div>
                    </div>
                    <div class="mb-3">
                        <label for="crear-correo" class="form-label">Correo</label>
                        <input type="email" class="form-control" id="crear-correo" name="correo" required maxlength="150">
                        <div class="invalid-feedback">Ingresa un correo valido.</div>
                    </div>
                    <div class="mb-3">
                        <label for="crear-password" class="form-label">Contrasena</label>
                        <input type="password" class="form-control" id="crear-password" name="password" required minlength="8" maxlength="72">
                        <div class="invalid-feedback">La contrasena debe tener al menos 8 caracteres.</div>
                    </div>
                    <div>
                        <label for="crear-id-tipo-usuario" class="form-label">Tipo de usuario</label>
                        <select class="form-select select-tipo-usuario" id="crear-id-tipo-usuario" name="id_tipo_usuario" required></select>
                        <div class="invalid-feedback">Selecciona un tipo de usuario.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" id="btn-crear-usuario">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="usuarioEditarModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="form-editar-usuario" novalidate>
                <input type="hidden" name="id" id="editar-id">
                <div class="modal-header">
                    <h5 class="modal-title">Editar usuario</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="editar-nombre" class="form-label">Nombre</label>
                        <input type="text" class="form-control" id="editar-nombre" name="nombre" required maxlength="100">
                        <div class="invalid-feedback">El nombre es obligatorio.</div>
                    </div>
                    <div class="mb-3">
                        <label for="editar-correo" class="form-label">Correo</label>
                        <input type="email" class="form-control" id="editar-correo" name="correo" required maxlength="150">
                        <div class="invalid-feedback">Ingresa un correo valido.</div>
                    </div>
                    <div class="mb-3">
                        <label for="editar-password" class="form-label">Contrasena (opcional)</label>
                        <input type="password" class="form-control" id="editar-password" name="password" minlength="8" maxlength="72">
                        <div class="invalid-feedback">Si ingresas una contrasena, debe tener al menos 8 caracteres.</div>
                    </div>
                    <div>
                        <label for="editar-id-tipo-usuario" class="form-label">Tipo de usuario</label>
                        <select class="form-select select-tipo-usuario" id="editar-id-tipo-usuario" name="id_tipo_usuario" required></select>
                        <div class="invalid-feedback">Selecciona un tipo de usuario.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" id="btn-editar-usuario">Actualizar</button>
                </div>
            </form>
        </div>
    </div>
</div>
