<?php
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=UTF-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesion no valida.']);
    exit;
}

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metodo no permitido.']);
    exit;
}

$source = $_SERVER['REQUEST_METHOD'] === 'GET' ? $_GET : $_POST;
$idPedido = (int) ($source['id'] ?? 0);
$accion = trim((string) ($source['accion'] ?? ''));

if ($idPedido <= 0 || !in_array($accion, ['cobrar', 'entregar'], true)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Datos invalidos para actualizar estado.']);
    exit;
}

try {
    if (isEmployee()) {
        $sqlPedido = 'SELECT id, estado_pago, estado_entrega
                      FROM pedidos
                      WHERE id = ? AND id_vendedor = ?
                      LIMIT 1';
        $stmtPedido = $conn->prepare($sqlPedido);
        $idVendedor = getUserId();
        $stmtPedido->bind_param('ii', $idPedido, $idVendedor);
    } else {
        $sqlPedido = 'SELECT id, estado_pago, estado_entrega
                      FROM pedidos
                      WHERE id = ?
                      LIMIT 1';
        $stmtPedido = $conn->prepare($sqlPedido);
        $stmtPedido->bind_param('i', $idPedido);
    }

    $stmtPedido->execute();
    $pedido = $stmtPedido->get_result()->fetch_assoc();
    $stmtPedido->close();

    if (!$pedido) {
        throw new RuntimeException('Pedido no encontrado.');
    }

    if ($accion === 'cobrar') {
        if ((string) $pedido['estado_pago'] === 'cobrado') {
            echo json_encode(['success' => true, 'message' => 'El pedido ya estaba cobrado.']);
            exit;
        }
        $sqlCobrar = 'UPDATE pedidos SET estado_pago = "cobrado" WHERE id = ?';
        $stmtCobrar = $conn->prepare($sqlCobrar);
        $stmtCobrar->bind_param('i', $idPedido);
        $stmtCobrar->execute();
        $stmtCobrar->close();
        echo json_encode(['success' => true, 'message' => 'Pedido cobrado correctamente.']);
        exit;
    }

    if ((string) $pedido['estado_pago'] !== 'cobrado') {
        echo json_encode([
            'success' => false,
            'message' => 'No se puede entregar un pedido que no ha sido cobrado',
        ]);
        exit;
    }
    if ((string) $pedido['estado_entrega'] === 'entregado') {
        echo json_encode(['success' => true, 'message' => 'El pedido ya estaba entregado.']);
        exit;
    }

    $sqlEntregar = 'UPDATE pedidos SET estado_entrega = "entregado" WHERE id = ?';
    $stmtEntregar = $conn->prepare($sqlEntregar);
    $stmtEntregar->bind_param('i', $idPedido);
    $stmtEntregar->execute();
    $stmtEntregar->close();
    echo json_encode(['success' => true, 'message' => 'Pedido entregado correctamente.']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'No se pudo actualizar el estado del pedido.']);
}
