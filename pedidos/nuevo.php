<?php
require_once __DIR__ . '/../config/db.php';

if (!isLoggedIn()) {
    http_response_code(401);
    exit('Sesión no válida.');
}

$montoTiempoPendiente = 0.0;
$idOrdenPendiente = (int) ($_SESSION['orden_pendiente_cobro'] ?? 0);
$idVendedor = getUserId();

if ($idOrdenPendiente > 0) {
    $sqlCargo = 'SELECT monto_cobrado
                 FROM ordenes_en_tiempo_real
                 WHERE id = ? AND id_vendedor = ? AND estado = "finalizada"
                 LIMIT 1';
    $stmtCargo = $conn->prepare($sqlCargo);
    $stmtCargo->bind_param('ii', $idOrdenPendiente, $idVendedor);
    $stmtCargo->execute();
    $cargoRow = $stmtCargo->get_result()->fetch_assoc();
    $stmtCargo->close();
    if (!$cargoRow) {
        unset($_SESSION['orden_pendiente_cobro']);
        $idOrdenPendiente = 0;
    } else {
        $montoTiempoPendiente = (float) ($cargoRow['monto_cobrado'] ?? 0);
        if ($montoTiempoPendiente <= 0) {
            unset($_SESSION['orden_pendiente_cobro']);
            $idOrdenPendiente = 0;
        }
    }
}
?>
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <h2 class="h5 mb-0">Nueva Orden</h2>
            <div class="d-flex align-items-center gap-2">
                <span class="badge text-bg-dark">Cronómetro</span>
                <span class="badge text-bg-primary" id="badge-modo-orden">MODO: DISEÑO</span>
                <strong id="cronometro-tiempo">00:00:00</strong>
                <span class="text-muted small" id="cronometro-costo">$0.00</span>
            </div>
        </div>

        <form id="form-orden-tiempo" class="row g-2 mb-3">
            <div class="col-md-4">
                <label for="canal-orden-tiempo" class="form-label">Canal (Presencial / En línea)</label>
                <select class="form-select" id="canal-orden-tiempo" name="canal" required>
                    <option value="presencial">Presencial</option>
                    <option value="en_linea">En línea</option>
                </select>
            </div>
            <div class="col-md-4">
                <label for="tipo-impresion-tiempo" class="form-label">Tipo de impresión</label>
                <select class="form-select" id="tipo-impresion-tiempo" name="tipo_impresion" required>
                    <option value="Digital">Digital</option>
                    <option value="Láser">Láser</option>
                </select>
            </div>
            <div class="col-md-4 d-flex align-items-end flex-wrap gap-2">
                <button type="button" class="btn btn-success btn-sm" id="btn-iniciar-cronometro">Iniciar</button>
                <button type="button" class="btn btn-sm btn-pausar-orden" id="btn-pausar-cronometro">Pausar</button>
                <button type="button" class="btn btn-secondary btn-sm" id="btn-finalizar-cronometro">Finalizar</button>
                <button type="button" class="btn btn-info btn-sm" id="btn-agregar-tiempo" title="Agregar minutos del cronómetro al pedido">Agregar tiempo</button>
            </div>
            <div class="col-12">
                <div class="form-check form-switch mt-1">
                    <input class="form-check-input" type="checkbox" role="switch" id="switch-cobrar-tiempo" name="cobrar_tiempo" checked>
                    <label class="form-check-label" for="switch-cobrar-tiempo">¿Incluir cobro por tiempo de diseño?</label>
                </div>
                <small class="text-muted d-none" id="nota-venta-directa">El tiempo de gestión se sigue midiendo para estadísticas.</small>
            </div>
        </form>

        <hr>

        <?php if ($montoTiempoPendiente > 0): ?>
        <div class="alert alert-warning py-2 d-flex justify-content-between align-items-center" id="cargo-tiempo-pendiente" data-monto="<?= e((string) $montoTiempoPendiente); ?>">
            <span><strong>Cargo Extra por Tiempo:</strong> Este cargo se aplicará automáticamente al pedido actual.</span>
            <span class="fw-semibold">$ <?= number_format($montoTiempoPendiente, 2); ?></span>
        </div>
        <?php endif; ?>

        <form id="form-guardar-pedido">
            <fieldset class="border rounded p-3 mb-3">
                <legend class="float-none w-auto px-2 fs-6 mb-2">Datos de facturación</legend>
                <div class="row g-3">
                    <div class="col-md-7">
                        <label for="cliente-selector" class="form-label">Cliente</label>
                        <select class="form-select" id="cliente-selector" placeholder="Buscar cliente por nombre o NIT..."></select>
                        <div class="form-text" id="cliente-datos-resumen">Opcional para ticket; obligatorio para FCF/CCF.</div>
                    </div>
                    <div class="col-md-5">
                        <span class="form-label d-block">Tipo de comprobante <span class="text-danger">*</span></span>
                        <div class="d-flex flex-wrap gap-3">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="tipo_comprobante" id="tipo-comp-ticket" value="ticket" checked required>
                                <label class="form-check-label" for="tipo-comp-ticket">Ticket</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="tipo_comprobante" id="tipo-comp-fcf" value="fcf" required>
                                <label class="form-check-label" for="tipo-comp-fcf">Factura Consumidor Final</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="tipo_comprobante" id="tipo-comp-ccf" value="ccf" required>
                                <label class="form-check-label" for="tipo-comp-ccf">Crédito Fiscal (CCF)</label>
                            </div>
                        </div>
                    </div>
                </div>
            </fieldset>

            <div class="row g-3 align-items-end mb-3">
                <div class="col-md-7">
                    <label for="producto-selector" class="form-label">Producto</label>
                    <select class="form-select" id="producto-selector" placeholder="Buscar producto por nombre..."></select>
                </div>
                <div class="col-md-3">
                    <label for="cantidad-selector" class="form-label">Cantidad</label>
                    <input type="number" class="form-control" id="cantidad-selector" min="1" step="1" value="1">
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-primary w-100 btn-sm" id="btn-agregar-item">Agregar</button>
                </div>
            </div>
            <div class="d-flex justify-content-end mb-2">
                <button type="button" class="btn btn-outline-danger btn-sm" id="btn-vaciar-formulario">Vaciar Formulario</button>
            </div>

            <div class="table-responsive mb-3">
                <table class="table table-sm align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Producto</th>
                            <th>Precio Unit.</th>
                            <th>Cantidad</th>
                            <th>Subtotal</th>
                            <th>Accion</th>
                        </tr>
                    </thead>
                    <tbody id="items-pedido-tbody">
                        <tr>
                            <td colspan="5" class="text-center text-muted py-3">Sin productos agregados.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center">
                <div class="text-muted">Total pedido: <strong id="total-pedido">$0.00</strong></div>
                <button type="submit" class="btn btn-sm btn-guardar-pedido">Guardar pedido</button>
            </div>
        </form>
    </div>
</div>
