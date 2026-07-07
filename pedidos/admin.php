<?php
require_once __DIR__ . '/../config/db.php';

if (!isLoggedIn()) {
    http_response_code(401);
    exit('Sesion no valida.');
}

$totalProductosHoy = 0.0;
$totalTiempoHoy = 0.0;
$totalPorCobrar = 0.0;
$pedidosListosEntrega = 0;
$modoMonitoreoActual = '';
$alertaOrdenActivaUsuario = null;
$erroresDashboard = [];

try {
    $sqlProductosHoy = 'SELECT COALESCE(SUM(d.cantidad * d.precio_unitario), 0) AS total_productos_hoy
                        FROM detalle_pedido d
                        INNER JOIN pedidos pe ON pe.id = d.id_pedido
                        INNER JOIN productos pr ON pr.id = d.id_producto
                        WHERE DATE(pe.fecha) = CURDATE()
                          AND pr.nombre NOT LIKE ?';
    $stmtProductosHoy = $conn->prepare($sqlProductosHoy);
    if (!$stmtProductosHoy) {
        throw new RuntimeException('No fue posible preparar el reporte de productos de hoy.');
    }
    $filtroServicioTiempo = 'Servicio de Tiempo%';
    $stmtProductosHoy->bind_param('s', $filtroServicioTiempo);
    $stmtProductosHoy->execute();
    $totalProductosHoy = (float) ($stmtProductosHoy->get_result()->fetch_assoc()['total_productos_hoy'] ?? 0);
    $stmtProductosHoy->close();
} catch (Throwable $e) {
    $erroresDashboard[] = $e->getMessage();
}

try {
    $sqlTiempoHoy = 'SELECT COALESCE(SUM(monto_cobrado), 0) AS total_tiempo_hoy
                     FROM ordenes_en_tiempo_real
                     WHERE DATE(inicio) = CURDATE()';
    $stmtTiempoHoy = $conn->prepare($sqlTiempoHoy);
    if (!$stmtTiempoHoy) {
        throw new RuntimeException('No fue posible preparar el reporte de tiempo de hoy.');
    }
    $stmtTiempoHoy->execute();
    $totalTiempoHoy = (float) ($stmtTiempoHoy->get_result()->fetch_assoc()['total_tiempo_hoy'] ?? 0);
    $stmtTiempoHoy->close();
} catch (Throwable $e) {
    $erroresDashboard[] = $e->getMessage();
}

try {
    $sqlPorCobrar = 'SELECT COALESCE(SUM(total), 0) AS total_por_cobrar
                     FROM pedidos
                     WHERE estado_pago = ?';
    $stmtPorCobrar = $conn->prepare($sqlPorCobrar);
    if (!$stmtPorCobrar) {
        throw new RuntimeException('No fue posible preparar el reporte de cobros pendientes.');
    }
    $estadoPendiente = 'pendiente';
    $stmtPorCobrar->bind_param('s', $estadoPendiente);
    $stmtPorCobrar->execute();
    $totalPorCobrar = (float) ($stmtPorCobrar->get_result()->fetch_assoc()['total_por_cobrar'] ?? 0);
    $stmtPorCobrar->close();
} catch (Throwable $e) {
    $erroresDashboard[] = $e->getMessage();
}

try {
    $sqlListosEntrega = 'SELECT COUNT(*) AS pedidos_listos_entrega
                         FROM pedidos
                         WHERE estado_pago = ? AND estado_entrega = ?';
    $stmtListosEntrega = $conn->prepare($sqlListosEntrega);
    if (!$stmtListosEntrega) {
        throw new RuntimeException('No fue posible preparar el reporte de pedidos listos para entrega.');
    }
    $estadoCobrado = 'cobrado';
    $estadoNoEntregado = 'no_entregado';
    $stmtListosEntrega->bind_param('ss', $estadoCobrado, $estadoNoEntregado);
    $stmtListosEntrega->execute();
    $pedidosListosEntrega = (int) ($stmtListosEntrega->get_result()->fetch_assoc()['pedidos_listos_entrega'] ?? 0);
    $stmtListosEntrega->close();
} catch (Throwable $e) {
    $erroresDashboard[] = $e->getMessage();
}

try {
    $sqlModo = 'SELECT cobrar_tiempo
                FROM ordenes_en_tiempo_real
                WHERE estado IN ("activa", "pausada")
                ORDER BY id DESC
                LIMIT 1';
    $stmtModo = $conn->prepare($sqlModo);
    if (!$stmtModo) {
        throw new RuntimeException('No fue posible preparar el estado de modo de orden.');
    }
    $stmtModo->execute();
    $modoRow = $stmtModo->get_result()->fetch_assoc();
    $stmtModo->close();
    if ($modoRow) {
        $modoMonitoreoActual = ((int) ($modoRow['cobrar_tiempo'] ?? 1) === 1) ? 'DISENO' : 'VENTA DIRECTA';
    }
} catch (Throwable $e) {
    $erroresDashboard[] = $e->getMessage();
}

try {
    $idUsuarioActual = getUserId();
    if ($idUsuarioActual > 0) {
        $sqlAlertaOrden = 'SELECT estado,
                                  cobrar_tiempo,
                                  CASE
                                      WHEN estado = "activa" THEN segundos_acumulados + TIMESTAMPDIFF(SECOND, inicio, NOW())
                                      ELSE segundos_acumulados
                                  END AS segundos_reales
                           FROM ordenes_en_tiempo_real
                           WHERE id_vendedor = ? AND estado IN ("activa", "pausada")
                           ORDER BY id DESC
                           LIMIT 1';
        $stmtAlertaOrden = $conn->prepare($sqlAlertaOrden);
        if (!$stmtAlertaOrden) {
            throw new RuntimeException('No fue posible preparar el banner de orden en proceso.');
        }
        $stmtAlertaOrden->bind_param('i', $idUsuarioActual);
        $stmtAlertaOrden->execute();
        $alertaOrdenActivaUsuario = $stmtAlertaOrden->get_result()->fetch_assoc();
        $stmtAlertaOrden->close();
    }
} catch (Throwable $e) {
    $erroresDashboard[] = $e->getMessage();
}
?>
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <?php if ($alertaOrdenActivaUsuario): ?>
        <div class="alert alert-warning d-flex justify-content-between align-items-center py-2 mb-3" id="banner-orden-proceso" data-segundos="<?= e((string) ((int) $alertaOrdenActivaUsuario['segundos_reales'])); ?>">
            <span>⚠️ Tienes una orden en proceso: <strong id="banner-orden-cronometro">00:00:00</strong></span>
            <span class="badge <?= ((int) $alertaOrdenActivaUsuario['cobrar_tiempo'] === 1) ? 'text-bg-primary' : 'text-bg-secondary'; ?>">
                <?= ((int) $alertaOrdenActivaUsuario['cobrar_tiempo'] === 1) ? 'MODO: DISENO' : 'MODO: VENTA DIRECTA'; ?>
            </span>
        </div>
        <?php endif; ?>
        <?php if ($modoMonitoreoActual !== ''): ?>
        <div class="mb-3">
            <span class="badge <?= $modoMonitoreoActual === 'DISENO' ? 'text-bg-primary' : 'text-bg-secondary'; ?>">
                MODO: <?= e($modoMonitoreoActual); ?>
            </span>
        </div>
        <?php endif; ?>
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <div class="card border-0 bg-light monitoreo-kpi-card h-100">
                    <div class="card-body">
                        <h3 class="h6 text-muted mb-2">Total Productos Hoy</h3>
                        <p class="h4 mb-0" id="total-productos-hoy">$<?= number_format($totalProductosHoy, 2, '.', ','); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card border-0 bg-light monitoreo-kpi-card h-100">
                    <div class="card-body">
                        <h3 class="h6 text-muted mb-2">Total Tiempo Hoy</h3>
                        <p class="h4 mb-0" id="total-tiempo-hoy">$<?= number_format($totalTiempoHoy, 2, '.', ','); ?></p>
                    </div>
                </div>
            </div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <div class="card border-0 bg-light monitoreo-kpi-card h-100">
                    <div class="card-body py-3">
                        <h3 class="h6 text-muted mb-1">Total Dinero por Cobrar</h3>
                        <p class="h5 mb-0">$<?= number_format($totalPorCobrar, 2, '.', ','); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card border-0 bg-light monitoreo-kpi-card h-100">
                    <div class="card-body py-3">
                        <h3 class="h6 text-muted mb-1">Pedidos Listos para Entrega</h3>
                        <p class="h5 mb-0"><?= e((string) $pedidosListosEntrega); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <h2 class="h5 mb-0">Monitoreo de Pedidos</h2>
            <button type="button" class="btn btn-primary btn-sm" onclick="cargarContenido('ordenes/index.php')">
                <i class="bi bi-plus-circle me-1"></i>Nueva Orden
            </button>
        </div>

        <form id="filtros-pedidos" class="row g-2 mb-3">
            <input type="hidden" name="page" id="filtro-page" value="1">
            <input type="hidden" name="per_page" value="10">
            <div class="col-md-2">
                <label for="filtro-desde" class="form-label small">Desde</label>
                <input type="date" class="form-control" id="filtro-desde" name="desde">
            </div>
            <div class="col-md-2">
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
            <div class="col-md-2">
                <label for="filtro-estado-pago" class="form-label small">Estado de pago</label>
                <select class="form-select" id="filtro-estado-pago" name="estado_pago">
                    <option value="">Todos</option>
                    <option value="pendiente">Pendiente</option>
                    <option value="cobrado">Cobrado</option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="filtro-estado-entrega" class="form-label small">Estado de entrega</label>
                <select class="form-select" id="filtro-estado-entrega" name="estado_entrega">
                    <option value="">Todos</option>
                    <option value="no_entregado">No entregado</option>
                    <option value="entregado">Entregado</option>
                </select>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="d-none">ID</th>
                        <th>Fecha</th>
                        <th>Vendedor</th>
                        <th>Canal</th>
                        <th>Tipo de Comprobante</th>
                        <th>Estado Pago</th>
                        <th>Estado Entrega</th>
                        <th>Total</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody id="pedidos-tbody">
                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">Cargando pedidos...</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <nav class="mt-3" id="pedidos-paginacion" aria-label="Paginacion de pedidos"></nav>
        <hr>
        <h3 class="h6 mb-2">Monitoreo en tiempo real por vendedor</h3>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Vendedor</th>
                        <th>Estado</th>
                        <th>Modo</th>
                        <th>Tiempo</th>
                    </tr>
                </thead>
                <tbody id="monitoreo-ordenes-tbody">
                    <tr>
                        <td colspan="4" class="text-center text-muted py-3">Cargando monitoreo...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php if ($erroresDashboard !== []): ?>
<script>
    Swal.fire({
        icon: 'error',
        title: 'Error en reportes rápidos',
        text: <?= json_encode(implode(' ', $erroresDashboard), JSON_UNESCAPED_UNICODE); ?>,
        confirmButtonText: 'Aceptar'
    });
</script>
<?php endif; ?>
