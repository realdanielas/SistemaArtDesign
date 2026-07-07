<?php
/**
 * Ticket termico POS (80mm) para pedidos con tipo_comprobante = ticket.
 * Optimizado para impresoras de rollo: monospace, sin margenes amplios.
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers_comprobante.php';

if (!isLoggedIn()) {
    http_response_code(401);
    exit('Sesion no valida.');
}

$idPedido = (int) ($_GET['id'] ?? 0);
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

$totalFinal = (float) $pedido['total'];
$desglose = desglosarIvaElSalvador($totalFinal);
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ticket #<?= e((string) $pedido['id']); ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 11px;
            line-height: 1.35;
            background: #fff;
            color: #000;
        }
        .ticket {
            width: 80mm;
            max-width: 80mm;
            margin: 0 auto;
            padding: 4mm 3mm;
        }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        .sep { border-top: 1px dashed #000; margin: 6px 0; }
        table { width: 100%; border-collapse: collapse; font-size: 10px; }
        td { padding: 2px 0; vertical-align: top; }
        td.r { text-align: right; white-space: nowrap; }
        .totales td { padding-top: 3px; }
        @media print {
            @page { margin: 0; size: 80mm auto; }
            body { margin: 0; }
            .ticket { width: 80mm; padding: 2mm; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="ticket">
        <div class="center bold" style="font-size:14px;"><?= e(EMISOR_RAZON_SOCIAL); ?></div>
        <div class="center"><?= e(EMISOR_DIRECCION); ?></div>
        <div class="center">NIT: <?= e(EMISOR_NIT); ?></div>
        <div class="sep"></div>
        <div class="center bold">TICKET DE VENTA</div>
        <div class="center">No. <?= e((string) $pedido['id']); ?></div>
        <div>Fecha: <?= e((string) $pedido['fecha']); ?></div>
        <div>Vendedor: <?= e((string) $pedido['vendedor']); ?></div>
        <div>Canal: <?= e((string) $pedido['canal']); ?></div>
        <?php if ($cliente): ?>
        <?php
            $nombreClienteTicket = trim((string) ($cliente['razon_social'] ?? ''));
            if ($nombreClienteTicket === '') {
                $nombreClienteTicket = trim((string) ($cliente['nombre_comercial'] ?? ''));
            }
        ?>
        <div class="sep"></div>
        <div class="bold">Cliente</div>
        <div><?= e($nombreClienteTicket); ?></div>
        <?php if ((string) $cliente['nit'] !== ''): ?>
        <div>NIT: <?= e((string) $cliente['nit']); ?></div>
        <?php endif; ?>
        <?php endif; ?>
        <div class="sep"></div>
        <table>
            <thead>
                <tr class="bold">
                    <td>Descripcion</td>
                    <td class="r">Cant</td>
                    <td class="r">Total</td>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                <?php
                    $cantidad = (int) $item['cantidad'];
                    $precio = (float) $item['precio_unitario'];
                    $subtotal = $precio * $cantidad;
                ?>
                <tr>
                    <td><?= e((string) $item['nombre']); ?></td>
                    <td class="r"><?= e((string) $cantidad); ?></td>
                    <td class="r"><?= e(formatCurrencySV($subtotal)); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="sep"></div>
        <table class="totales">
            <tr>
                <td>Subtotal (sin IVA)</td>
                <td class="r"><?= e(formatCurrencySV($desglose['subtotal'])); ?></td>
            </tr>
            <tr>
                <td>IVA 13%</td>
                <td class="r"><?= e(formatCurrencySV($desglose['iva'])); ?></td>
            </tr>
            <tr class="bold">
                <td>TOTAL</td>
                <td class="r"><?= e(formatCurrencySV($desglose['total'])); ?></td>
            </tr>
        </table>
        <div class="sep"></div>
        <div class="center">Gracias por su compra</div>
        <div class="center" style="margin-top:8px;font-size:9px;">Documento interno — ArtDesign</div>
    </div>
    <p class="center no-print" style="margin-top:12px;">
        <button type="button" onclick="window.print()">Imprimir ticket</button>
    </p>
    <script>window.print();</script>
</body>
</html>
