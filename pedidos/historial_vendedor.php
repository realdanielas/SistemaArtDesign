<?php
$idVendedor = getUserId();

try {
    $sqlAlertaOrden = 'SELECT estado, cobrar_tiempo,
                              segundos_acumulados + TIMESTAMPDIFF(SECOND, inicio, NOW()) AS segundos_reales
                       FROM ordenes_en_tiempo_real
                       WHERE id_vendedor = ? AND estado = "activa"
                       ORDER BY id DESC
                       LIMIT 1';
    $stmtAlertaOrden = $conn->prepare($sqlAlertaOrden);
    $stmtAlertaOrden->bind_param('i', $idVendedor);
    $stmtAlertaOrden->execute();
    $alertaOrdenActivaUsuario = $stmtAlertaOrden->get_result()->fetch_assoc();
    $stmtAlertaOrden->close();
} catch (Throwable $e) {
    $alertaOrdenActivaUsuario = null;
}
?>
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <?php if ($alertaOrdenActivaUsuario): ?>
        <div class="alert alert-warning d-flex justify-content-between align-items-center py-2 mb-3" id="banner-orden-proceso" data-segundos="<?= e((string) ((int) $alertaOrdenActivaUsuario['segundos_reales'])); ?>">
            <span>Tienes una orden activa: <strong id="banner-orden-cronometro">00:00:00</strong></span>
            <span class="badge <?= ((int) $alertaOrdenActivaUsuario['cobrar_tiempo'] === 1) ? 'text-bg-primary' : 'text-bg-secondary'; ?>">
                <?= ((int) $alertaOrdenActivaUsuario['cobrar_tiempo'] === 1) ? 'MODO: DISENO' : 'MODO: VENTA DIRECTA'; ?>
            </span>
        </div>
        <?php endif; ?>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <h2 class="h5 mb-0">Mis pedidos</h2>
            <button type="button" class="btn btn-primary btn-sm" onclick="cargarContenido('ordenes/index.php')">
                <i class="bi bi-plus-circle me-1"></i>Nueva orden
            </button>
        </div>

        <form id="filtros-pedidos" class="row g-2 mb-3">
            <input type="hidden" name="page" id="filtro-page" value="1">
            <input type="hidden" name="per_page" value="10">
            <div class="col-md-3">
                <label for="filtro-desde" class="form-label small">Desde</label>
                <input type="date" class="form-control" id="filtro-desde" name="desde">
            </div>
            <div class="col-md-3">
                <label for="filtro-hasta" class="form-label small">Hasta</label>
                <input type="date" class="form-control" id="filtro-hasta" name="hasta">
            </div>
            <div class="col-md-3">
                <label for="filtro-canal" class="form-label small">Canal</label>
                <select class="form-select" id="filtro-canal" name="canal">
                    <option value="">Todos</option>
                    <option value="presencial">Presencial</option>
                    <option value="en_linea">En linea</option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="filtro-estado-pago" class="form-label small">Estado de pago</label>
                <select class="form-select" id="filtro-estado-pago" name="estado_pago">
                    <option value="">Todos</option>
                    <option value="pendiente">Pendiente</option>
                    <option value="cobrado">Cobrado</option>
                </select>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="d-none">ID</th>
                        <th>Fecha</th>
                        <th>Canal</th>
                        <th>Tipo de Comprobante</th>
                        <th>Estado Pago</th>
                        <th>Estado Entrega</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody id="pedidos-tbody">
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Cargando pedidos...</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <nav class="mt-3" id="pedidos-paginacion" aria-label="Paginacion de pedidos"></nav>
    </div>
</div>
