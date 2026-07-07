<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/facturacion.php';

/**
 * Carga pedido, detalle e informacion del cliente para generar comprobantes.
 *
 * @return array{pedido: array<string, mixed>, items: list<array<string, mixed>>, cliente: ?array<string, mixed>}
 */
function cargarDatosComprobantePedido(mysqli $conn, int $idPedido, int $idUsuario, bool $soloPropio): array
{
    if ($idPedido <= 0) {
        throw new InvalidArgumentException('Pedido invalido.');
    }

    if ($soloPropio) {
        $sqlPedido = 'SELECT p.id, p.fecha, p.total, p.canal, p.estado_pago, p.tipo_comprobante,
                             p.id_cliente, u.nombre AS vendedor
                      FROM pedidos p
                      INNER JOIN usuarios u ON u.id = p.id_vendedor
                      WHERE p.id = ? AND p.id_vendedor = ?
                      LIMIT 1';
        $stmtPedido = $conn->prepare($sqlPedido);
        $stmtPedido->bind_param('ii', $idPedido, $idUsuario);
    } else {
        $sqlPedido = 'SELECT p.id, p.fecha, p.total, p.canal, p.estado_pago, p.tipo_comprobante,
                             p.id_cliente, u.nombre AS vendedor
                      FROM pedidos p
                      INNER JOIN usuarios u ON u.id = p.id_vendedor
                      WHERE p.id = ?
                      LIMIT 1';
        $stmtPedido = $conn->prepare($sqlPedido);
        $stmtPedido->bind_param('i', $idPedido);
    }

    $stmtPedido->execute();
    $pedido = $stmtPedido->get_result()->fetch_assoc();
    $stmtPedido->close();

    if (!$pedido) {
        throw new RuntimeException($soloPropio ? 'Acceso denegado.' : 'Pedido no encontrado.');
    }

    $sqlDetalle = 'SELECT d.cantidad, d.precio_unitario, pr.nombre
                   FROM detalle_pedido d
                   INNER JOIN productos pr ON pr.id = d.id_producto
                   WHERE d.id_pedido = ?
                   ORDER BY d.id ASC';
    $stmtDetalle = $conn->prepare($sqlDetalle);
    $stmtDetalle->bind_param('i', $idPedido);
    $stmtDetalle->execute();
    $resultDetalle = $stmtDetalle->get_result();

    $items = [];
    while ($row = $resultDetalle->fetch_assoc()) {
        $items[] = $row;
    }
    $stmtDetalle->close();

    $cliente = null;
    $idCliente = (int) ($pedido['id_cliente'] ?? 0);
    if ($idCliente > 0) {
        $sqlCliente = 'SELECT id, nombre_comercial, razon_social, dui, nit, nrc, giro, correo, tipo_cliente
                       FROM clientes WHERE id = ? LIMIT 1';
        $stmtCliente = $conn->prepare($sqlCliente);
        $stmtCliente->bind_param('i', $idCliente);
        $stmtCliente->execute();
        $cliente = $stmtCliente->get_result()->fetch_assoc() ?: null;
        $stmtCliente->close();
    }

    return [
        'pedido' => $pedido,
        'items' => $items,
        'cliente' => $cliente,
    ];
}
