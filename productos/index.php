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
            <h2 class="h5 mb-0">Gestión de Productos</h2>
            <?php if (isAdmin()): ?>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#productoCrearModal">
                <i class="bi bi-plus-circle me-1"></i>Nuevo Producto
            </button>
            <?php endif; ?>
        </div>

        <div class="row g-2 mb-3">
            <div class="col-md-4">
                <label for="productos-buscar" class="form-label small mb-1">Buscar</label>
                <input type="search" class="form-control form-control-sm" id="productos-buscar" placeholder="Filtrar por palabra clave...">
            </div>
            <div class="col-md-4">
                <label for="productos-orden" class="form-label small mb-1">Ordenar por nombre</label>
                <select class="form-select form-select-sm" id="productos-orden">
                    <option value="asc">A - Z</option>
                    <option value="desc">Z - A</option>
                </select>
            </div>
            <div class="col-md-4">
                <label for="productos-orden-precio" class="form-label small mb-1">Orden por precio</label>
                <select class="form-select form-select-sm" id="productos-orden-precio">
                    <option value="">Sin ordenar</option>
                    <option value="desc">Mayor precio</option>
                    <option value="asc">Menor precio</option>
                </select>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="d-none">ID</th>
                        <th>Nombre</th>
                        <th>Categoria</th>
                        <th>Precio</th>
                        <th>Cantidad Disponible</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody id="productos-tbody">
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Cargando productos...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="productoCrearModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form id="form-crear-producto" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title">Nuevo producto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-7">
                            <label for="crear-producto-nombre" class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="crear-producto-nombre" name="nombre" required maxlength="150">
                            <div class="invalid-feedback">El nombre es obligatorio.</div>
                        </div>
                        <div class="col-md-5">
                            <label for="crear-producto-categoria" class="form-label">Categoria</label>
                            <select class="form-select select-categoria-producto" id="crear-producto-categoria" name="id_categoria" required></select>
                            <div class="invalid-feedback">Selecciona una categoria.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="crear-producto-precio" class="form-label">Precio</label>
                            <input type="number" class="form-control" id="crear-producto-precio" name="precio" required min="0" step="0.01">
                            <div class="invalid-feedback">Ingresa un precio valido.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="crear-producto-stock" class="form-label">Cantidad Disponible</label>
                            <input type="number" class="form-control" id="crear-producto-stock" name="stock" required min="0" step="1">
                            <div class="invalid-feedback">Ingresa una cantidad valida.</div>
                        </div>
                        <div class="col-12">
                            <label for="crear-producto-descripcion" class="form-label">Descripcion</label>
                            <textarea class="form-control" id="crear-producto-descripcion" name="descripcion" rows="3" maxlength="1000"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" id="btn-crear-producto">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="productoEditarModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form id="form-editar-producto" novalidate>
                <input type="hidden" name="id" id="editar-producto-id">
                <div class="modal-header">
                    <h5 class="modal-title">Editar producto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-7">
                            <label for="editar-producto-nombre" class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="editar-producto-nombre" name="nombre" required maxlength="150">
                            <div class="invalid-feedback">El nombre es obligatorio.</div>
                        </div>
                        <div class="col-md-5">
                            <label for="editar-producto-categoria" class="form-label">Categoria</label>
                            <select class="form-select select-categoria-producto" id="editar-producto-categoria" name="id_categoria" required></select>
                            <div class="invalid-feedback">Selecciona una categoria.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="editar-producto-precio" class="form-label">Precio</label>
                            <input type="number" class="form-control" id="editar-producto-precio" name="precio" required min="0" step="0.01">
                            <div class="invalid-feedback">Ingresa un precio valido.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="editar-producto-stock" class="form-label">Cantidad Disponible</label>
                            <input type="number" class="form-control" id="editar-producto-stock" name="stock" required min="0" step="1">
                            <div class="invalid-feedback">Ingresa una cantidad valida.</div>
                        </div>
                        <div class="col-12">
                            <label for="editar-producto-descripcion" class="form-label">Descripcion</label>
                            <textarea class="form-control" id="editar-producto-descripcion" name="descripcion" rows="3" maxlength="1000"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" id="btn-editar-producto">Actualizar</button>
                </div>
            </form>
        </div>
    </div>
</div>
