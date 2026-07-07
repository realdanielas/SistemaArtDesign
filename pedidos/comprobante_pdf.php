<?php
/**
 * Comprobante tributario imprimible (FCF o CCF) segun normativa de El Salvador.
 * Emisor: ArtDesign (constantes en config/facturacion.php).
 * Receptor: datos del cliente vinculado al pedido.
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers_comprobante.php';

if (!isLoggedIn()) {
    http_response_code(401);
    exit('Sesion no valida.');
}

$idPedido = (int) ($_GET['id'] ?? 0);
$tipoSolicitado = strtolower(trim((string) ($_GET['tipo'] ?? '')));

if ($idPedido <= 0) {
    http_response_code(422);
    exit('Pedido invalido.');
}

try {
    $datos = cargarDatosComprobantePedido($conn, $idPedido, getUserId(), isEmployee());
} catch (Throwable $e) {
    http_response_code(isEmployee() ? 403 : 404);
    exit($e->getMessage());
}

$pedido = $datos['pedido'];
$items = $datos['items'];
$cliente = $datos['cliente'];
$tipoPedido = (string) ($pedido['tipo_comprobante'] ?? 'ticket');

if (!in_array($tipoPedido, ['fcf', 'ccf'], true)) {
    http_response_code(422);
    exit('Este pedido no tiene comprobante tributario FCF/CCF.');
}

if ($tipoSolicitado !== '' && $tipoSolicitado !== $tipoPedido) {
    http_response_code(422);
    exit('El tipo de comprobante solicitado no coincide con el pedido.');
}

$esCcf = $tipoPedido === 'ccf';
$tituloDocumento = $esCcf ? 'COMPROBANTE DE CREDITO FISCAL' : 'FACTURA DE CONSUMIDOR FINAL';

$totalFinal = (float) $pedido['total'];
$desglose = desglosarIvaElSalvador($totalFinal);

$nombreReceptor = 'Consumidor Final';
if ($cliente) {
    $razon = trim((string) ($cliente['razon_social'] ?? ''));
    $comercial = trim((string) ($cliente['nombre_comercial'] ?? ''));
    $nombreReceptor = $razon !== '' ? $razon : ($comercial !== '' ? $comercial : 'Consumidor Final');
}
$nitReceptor = $cliente ? (string) ($cliente['nit'] ?? '') : '';
$nrcReceptor = $cliente ? (string) ($cliente['nrc'] ?? '') : '';
$duiReceptor = $cliente ? (string) ($cliente['dui'] ?? '') : '';
$giroReceptor = $cliente ? (string) ($cliente['giro'] ?? '') : '';
$correoReceptor = $cliente ? (string) ($cliente['correo'] ?? '') : '';
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($tituloDocumento); ?> #<?= e((string) $pedido['id']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            @page { margin: 12mm; }
            .no-print { display: none !important; }
        }
        .doc-box { max-width: 820px; margin: 0 auto; border: 1px solid #333; padding: 1.25rem; }
        .doc-title { font-size: 1.1rem; font-weight: 700; letter-spacing: 0.02em; }
        .section-title { font-size: 0.75rem; text-transform: uppercase; color: #666; margin-bottom: 0.25rem; }
        .items-table th, .items-table td { font-size: 0.85rem; }
    </style>
</head>
<body class="p-4 bg-light">
    <div class="doc-box bg-white">
        <div class="text-center mb-3">
            <div class="doc-title"><?= e($tituloDocumento); ?></div>
            <div class="text-muted small">No. de documento: <?= e((string) $pedido['id']); ?></div>
            <div class="text-muted small">Fecha de emision: <?= e((string) $pedido['fecha']); ?></div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <div class="section-title">Emisor</div>
                <div><strong><?= e(EMISOR_RAZON_SOCIAL); ?></strong></div>
                <div>NIT: <?= e(EMISOR_NIT); ?></div>
                <div>NRC: <?= e(EMISOR_NRC); ?></div>
                <div>Giro: <?= e(EMISOR_GIRO); ?></div>
                <div>Direccion: <?= e(EMISOR_DIRECCION); ?></div>
            </div>
            <div class="col-md-6">
                <div class="section-title">Receptor</div>
                <div><strong><?= e($nombreReceptor); ?></strong></div>
                <?php if ($nitReceptor !== ''): ?>
                <div>NIT: <?= e($nitReceptor); ?></div>
                <?php endif; ?>
                <?php if ($esCcf && $nrcReceptor !== ''): ?>
                <div>NRC: <?= e($nrcReceptor); ?></div>
                <?php endif; ?>
                <?php if ($duiReceptor !== ''): ?>
                <div>DUI: <?= e($duiReceptor); ?></div>
                <?php endif; ?>
                <?php if ($giroReceptor !== ''): ?>
                <div>Giro: <?= e($giroReceptor); ?></div>
                <?php endif; ?>
                <?php if ($correoReceptor !== ''): ?>
                <div>Correo: <?= e($correoReceptor); ?></div>
                <?php endif; ?>
            </div>
        </div>

        <table class="table table-sm table-bordered items-table mb-3">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Descripcion</th>
                    <th class="text-end">Cant.</th>
                    <th class="text-end">Precio unit.</th>
                    <th class="text-end">Ventas gravadas</th>
                </tr>
            </thead>
            <tbody>
                <?php $num = 1; ?>
                <?php foreach ($items as $item): ?>
                <?php
                    $cantidad = (int) $item['cantidad'];
                    $precio = (float) $item['precio_unitario'];
                    $lineaTotal = round($precio * $cantidad, 2);
                ?>
                <tr>
                    <td><?= e((string) $num++); ?></td>
                    <td><?= e((string) $item['nombre']); ?></td>
                    <td class="text-end"><?= e((string) $cantidad); ?></td>
                    <td class="text-end"><?= e(formatCurrencySV($precio)); ?></td>
                    <td class="text-end"><?= e(formatCurrencySV($lineaTotal)); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="row justify-content-end">
            <div class="col-md-5">
                <table class="table table-sm mb-0">
                    <tr>
                        <td>Ventas gravadas (incluye IVA)</td>
                        <td class="text-end"><?= e(formatCurrencySV($desglose['total'])); ?></td>
                    </tr>
                    <tr>
                        <td>Subtotal (sin IVA)</td>
                        <td class="text-end"><?= e(formatCurrencySV($desglose['subtotal'])); ?></td>
                    </tr>
                    <tr>
                        <td>IVA 13%</td>
                        <td class="text-end"><?= e(formatCurrencySV($desglose['iva'])); ?></td>
                    </tr>
                    <tr class="fw-bold">
                        <td>Total a pagar</td>
                        <td class="text-end"><?= e(formatCurrencySV($desglose['total'])); ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <p class="text-muted small mt-4 mb-0 text-center">
            Documento generado por SistemaArtDesign — El Salvador. Vendedor: <?= e((string) $pedido['vendedor']); ?>
        </p>
    </div>
    <p class="text-center no-print mt-3">
        <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">Imprimir / Guardar PDF</button>
    </p>
    <script>window.print();</script>
</body>
</html>
