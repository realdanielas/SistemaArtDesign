<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/facturacion.php';

if (!isLoggedIn()) {
    http_response_code(401);
    exit('Sesion no valida.');
}

$idPedido = (int) ($_GET['id'] ?? 0);
if ($idPedido <= 0) {
    http_response_code(422);
    exit('Pedido invalido.');
}

$idUsuario = getUserId();

if (isEmployee()) {
    $sqlPedido = 'SELECT p.id, p.fecha, p.total, p.canal, p.estado_pago, p.tipo_comprobante, u.nombre AS vendedor
                  FROM pedidos p
                  INNER JOIN usuarios u ON u.id = p.id_vendedor
                  WHERE p.id = ? AND p.id_vendedor = ?
                  LIMIT 1';
    $stmtPedido = $conn->prepare($sqlPedido);
    $stmtPedido->bind_param('ii', $idPedido, $idUsuario);
} else {
    $sqlPedido = 'SELECT p.id, p.fecha, p.total, p.canal, p.estado_pago, p.tipo_comprobante, u.nombre AS vendedor
                  FROM pedidos p
                  INNER JOIN usuarios u ON u.id = p.id_vendedor
                  WHERE p.id = ?
                  LIMIT 1';
    $stmtPedido = $conn->prepare($sqlPedido);
    $stmtPedido->bind_param('i', $idPedido);
}

$stmtPedido->execute();
$pedidoResult = $stmtPedido->get_result();
$pedido = $pedidoResult->fetch_assoc();
$stmtPedido->close();

if (!$pedido) {
    http_response_code(isEmployee() ? 403 : 404);
    exit(isEmployee() ? 'Acceso denegado.' : 'Pedido no encontrado.');
}

$tipoComprobante = (string) ($pedido['tipo_comprobante'] ?? 'ticket');
if ($tipoComprobante === 'ticket') {
    header('Location: ticket_pdf.php?id=' . urlencode((string) $idPedido));
    exit;
}
if (in_array($tipoComprobante, ['fcf', 'ccf'], true)) {
    header('Location: comprobante_pdf.php?id=' . urlencode((string) $idPedido));
    exit;
}

$sqlDetalle = 'SELECT d.cantidad, d.precio_unitario, p.nombre
               FROM detalle_pedido d
               INNER JOIN productos p ON p.id = d.id_producto
               WHERE d.id_pedido = ?';
$stmtDetalle = $conn->prepare($sqlDetalle);
$stmtDetalle->bind_param('i', $idPedido);
$stmtDetalle->execute();
$detalleResult = $stmtDetalle->get_result();

$items = [];
while ($row = $detalleResult->fetch_assoc()) {
    $items[] = $row;
}
$stmtDetalle->close();

$totalFinal = (float) $pedido['total'];
$desglose = desglosarIvaElSalvador($totalFinal);
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ticket Pedido #<?= e((string) $pedido['id']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            @page { margin: 0; }
            body { padding: 0 !important; margin: 0 !important; }
            .container { max-width: 100% !important; width: 100% !important; padding: 0 !important; margin: 0 !important; }
            .table { width: 100% !important; font-size: 12px; }
            .table th, .table td { padding: 2px 4px !important; }
            img { max-height: 50px !important; }
        }
    </style>
</head>
<body class="p-4">
    <div class="container" style="max-width: 760px;">
        <div class="text-center mb-3">
            <img src="../img/logo.png" alt="Logo" style="max-height:70px;" onerror="this.style.display='none';">
            <h1 class="h4 mt-2 mb-1"><?= e(EMISOR_RAZON_SOCIAL); ?></h1>
            <p class="text-muted mb-0">Ticket de Pedido #<?= e((string) $pedido['id']); ?></p>
        </div>
        <div class="mb-3">
            <div><strong>Fecha:</strong> <?= e((string) $pedido['fecha']); ?></div>
            <div><strong>Vendedor:</strong> <?= e((string) $pedido['vendedor']); ?></div>
            <div><strong>Canal:</strong> <?= e((string) $pedido['canal']); ?></div>
            <div><strong>Estado pago:</strong> <?= e((string) $pedido['estado_pago']); ?></div>
        </div>
        <table class="table table-sm">
            <thead class="table-light">
                <tr>
                    <th>Producto</th>
                    <th>Cantidad</th>
                    <th>Precio Unit.</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= e((string) $item['nombre']); ?></td>
                    <td><?= e((string) $item['cantidad']); ?></td>
                    <td><?= e(formatCurrencySV((float) $item['precio_unitario'])); ?></td>
                    <td><?= e(formatCurrencySV((float) $item['precio_unitario'] * (int) $item['cantidad'])); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="3" class="text-end">Subtotal (sin IVA)</th>
                    <th><?= e(formatCurrencySV($desglose['subtotal'])); ?></th>
                </tr>
                <tr>
                    <th colspan="3" class="text-end">IVA (13%)</th>
                    <th><?= e(formatCurrencySV($desglose['iva'])); ?></th>
                </tr>
                <tr>
                    <th colspan="3" class="text-end">Total</th>
                    <th><?= e(formatCurrencySV($desglose['total'])); ?></th>
                </tr>
            </tfoot>
        </table>
        <p class="text-center text-muted small mt-4 mb-0"><?= e(EMISOR_RAZON_SOCIAL); ?> — <?= e(EMISOR_DIRECCION); ?></p>
    </div>
    <script>window.print();</script>
</body>
</html>
