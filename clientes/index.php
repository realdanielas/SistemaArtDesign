<?php
require_once __DIR__ . '/../config/db.php';

if (!isLoggedIn()) {
    http_response_code(401);
    exit('Sesión no válida.');
}
?>
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <h2 class="h5 mb-0">Directorio de Clientes</h2>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#clienteCrearModal">
                <i class="bi bi-person-plus me-1"></i>Nuevo Cliente
            </button>
        </div>

        <div class="row g-2 mb-3">
            <div class="col-md-6">
                <label for="clientes-buscar" class="form-label small mb-1">Buscar</label>
                <input type="search" class="form-control form-control-sm" id="clientes-buscar" placeholder="Filtrar por nombre, NIT, NRC o DUI...">
            </div>
            <div class="col-md-4">
                <label for="clientes-orden" class="form-label small mb-1">Ordenar por nombre</label>
                <select class="form-select form-select-sm" id="clientes-orden">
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
                        <th>Nombre comercial</th>
                        <th>Razón social</th>
                        <th>DUI</th>
                        <th>NIT</th>
                        <th>NRC</th>
                        <th>Giro</th>
                        <th>Correo</th>
                        <th>Tipo</th>
                    </tr>
                </thead>
                <tbody id="clientes-tbody">
                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">Cargando clientes...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="clienteCrearModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form id="form-crear-cliente" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title">Nuevo Cliente</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="crear-cliente-nombre-comercial" class="form-label">Nombre comercial</label>
                            <input type="text" class="form-control" id="crear-cliente-nombre-comercial" name="nombre_comercial" maxlength="150" placeholder="Nombre con el que opera el negocio">
                        </div>
                        <div class="col-md-6">
                            <label for="crear-cliente-razon-social" class="form-label">Razón social</label>
                            <input type="text" class="form-control" id="crear-cliente-razon-social" name="razon_social" maxlength="150" placeholder="Nombre legal o fiscal">
                        </div>
                        <div class="col-12">
                            <small class="text-muted">Completa al menos uno de los dos campos anteriores.</small>
                        </div>
                        <div class="col-md-4">
                            <label for="crear-cliente-dui" class="form-label">DUI</label>
                            <input type="text" class="form-control" id="crear-cliente-dui" name="dui" maxlength="20" placeholder="00000000-0">
                        </div>
                        <div class="col-md-4">
                            <label for="crear-cliente-nit" class="form-label">NIT</label>
                            <input type="text" class="form-control" id="crear-cliente-nit" name="nit" maxlength="20" placeholder="0614-000000-000-0">
                        </div>
                        <div class="col-md-4">
                            <label for="crear-cliente-nrc" class="form-label">NRC</label>
                            <input type="text" class="form-control" id="crear-cliente-nrc" name="nrc" maxlength="20">
                        </div>
                        <div class="col-md-6">
                            <label for="crear-cliente-giro" class="form-label">Giro</label>
                            <input type="text" class="form-control" id="crear-cliente-giro" name="giro" maxlength="150">
                        </div>
                        <div class="col-md-6">
                            <label for="crear-cliente-correo" class="form-label">Correo electrónico</label>
                            <input type="email" class="form-control" id="crear-cliente-correo" name="correo" maxlength="150" placeholder="cliente@ejemplo.com">
                            <div class="invalid-feedback">Ingresa un correo electrónico válido.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="crear-cliente-tipo" class="form-label">Tipo de cliente</label>
                            <select class="form-select" id="crear-cliente-tipo" name="tipo_cliente" required>
                                <option value="consumidor_final">Consumidor final</option>
                                <option value="contribuyente">Contribuyente</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar cliente</button>
                </div>
            </form>
        </div>
    </div>
</div>
