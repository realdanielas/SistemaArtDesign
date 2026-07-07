<?php
require_once __DIR__ . '/../config/db.php';

if (!isLoggedIn()) {
    http_response_code(401);
    exit('Sesion no valida.');
}
?>
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <h2 class="h5 mb-0">Gestión de Categorías</h2>
            <?php if (isAdmin()): ?>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#categoriaCrearModal">
                <i class="bi bi-plus-circle me-1"></i>Nueva Categoria
            </button>
            <?php endif; ?>
        </div>

        <div class="row g-2 mb-3">
            <div class="col-md-6">
                <label for="categorias-buscar" class="form-label small mb-1">Buscar</label>
                <input type="search" class="form-control form-control-sm" id="categorias-buscar" placeholder="Filtrar por palabra clave...">
            </div>
            <div class="col-md-4">
                <label for="categorias-orden" class="form-label small mb-1">Ordenar por nombre</label>
                <select class="form-select form-select-sm" id="categorias-orden">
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
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody id="categorias-tbody">
                    <tr>
                        <td colspan="3" class="text-center text-muted py-4">Cargando categorias...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="categoriaCrearModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="form-crear-categoria" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title">Nueva categoria</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <label for="crear-categoria-nombre" class="form-label">Nombre</label>
                    <input type="text" class="form-control" id="crear-categoria-nombre" name="nombre" required maxlength="120">
                    <div class="invalid-feedback">El nombre es obligatorio.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" id="btn-crear-categoria">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="categoriaEditarModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="form-editar-categoria" novalidate>
                <input type="hidden" name="id" id="editar-categoria-id">
                <div class="modal-header">
                    <h5 class="modal-title">Editar categoria</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <label for="editar-categoria-nombre" class="form-label">Nombre</label>
                    <input type="text" class="form-control" id="editar-categoria-nombre" name="nombre" required maxlength="120">
                    <div class="invalid-feedback">El nombre es obligatorio.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" id="btn-editar-categoria">Actualizar</button>
                </div>
            </form>
        </div>
    </div>
</div>
