<?php
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=UTF-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesion no valida.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metodo no permitido.']);
    exit;
}

$idVendedor = getUserId();
$canal = (string) ($_POST['canal'] ?? 'presencial');
$itemsRaw = (string) ($_POST['items'] ?? '[]');
$items = json_decode($itemsRaw, true);
$idOrdenPendiente = (int) ($_SESSION['orden_pendiente_cobro'] ?? 0);

if ($idVendedor <= 0 || !in_array($canal, ['presencial', 'en_linea'], true) || !is_array($items) || $items === []) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Datos invalidos para guardar el pedido.']);
    exit;
}

$total = 0.0;
$itemsNormalizados = [];
foreach ($items as $item) {
    $idProducto = (int) ($item['id_producto'] ?? 0);
    $cantidad = (int) ($item['cantidad'] ?? 0);
    if ($idProducto <= 0 || $cantidad <= 0) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Detalle de pedido invalido.']);
        exit;
    }
    $itemsNormalizados[] = [
        'id_producto' => $idProducto,
        'cantidad' => $cantidad,
    ];
}

try {
    $conn->begin_transaction();

    $nombreServicioTiempo = 'Servicio de Tiempo Excedente';
    $sqlServicio = 'SELECT id FROM productos WHERE nombre = ? LIMIT 1';
    $stmtServicio = $conn->prepare($sqlServicio);
    $stmtServicio->bind_param('s', $nombreServicioTiempo);
    $stmtServicio->execute();
    $servicio = $stmtServicio->get_result()->fetch_assoc();
    $stmtServicio->close();
    $idProductoServicioTiempo = (int) ($servicio['id'] ?? 0);

    if ($idProductoServicioTiempo <= 0 && isAdmin()) {
        $sqlCategoria = 'SELECT id FROM categorias WHERE id = 1 LIMIT 1';
        $stmtCategoria = $conn->prepare($sqlCategoria);
        $stmtCategoria->execute();
        $categoria = $stmtCategoria->get_result()->fetch_assoc();
        $stmtCategoria->close();

        $idCategoriaServicio = (int) ($categoria['id'] ?? 0);
        if ($idCategoriaServicio <= 0) {
            $sqlPrimeraCategoria = 'SELECT id FROM categorias ORDER BY id ASC LIMIT 1';
            $stmtPrimeraCategoria = $conn->prepare($sqlPrimeraCategoria);
            $stmtPrimeraCategoria->execute();
            $primeraCategoria = $stmtPrimeraCategoria->get_result()->fetch_assoc();
            $stmtPrimeraCategoria->close();
            $idCategoriaServicio = (int) ($primeraCategoria['id'] ?? 0);
        }
        if ($idCategoriaServicio <= 0) {
            throw new RuntimeException('No existe categoria para crear producto de tiempo excedente.');
        }

        $descripcionServicio = 'Cargo automatico por tiempo excedente en ordenes.';
        $precioServicio = 0.0;
        $stockServicio = 9999;
        $sqlCrearServicio = 'INSERT INTO productos (nombre, descripcion, precio, stock, id_categoria, fecha_registro)
                             VALUES (?, ?, ?, ?, ?, NOW())';
        $stmtCrearServicio = $conn->prepare($sqlCrearServicio);
        $stmtCrearServicio->bind_param('ssdii', $nombreServicioTiempo, $descripcionServicio, $precioServicio, $stockServicio, $idCategoriaServicio);
        $stmtCrearServicio->execute();
        $idProductoServicioTiempo = (int) $conn->insert_id;
        $stmtCrearServicio->close();
    }

    $sqlPedido = 'INSERT INTO pedidos (fecha, id_vendedor, total, canal, estado_pago, estado_entrega)
                  VALUES (NOW(), ?, 0, ?, "pendiente", "no_entregado")';
    $stmtPedido = $conn->prepare($sqlPedido);
    $stmtPedido->bind_param('is', $idVendedor, $canal);
    $stmtPedido->execute();
    $idPedido = (int) $conn->insert_id;
    $stmtPedido->close();

    $sqlProducto = 'SELECT precio, stock FROM productos WHERE id = ? LIMIT 1';
    $stmtProducto = $conn->prepare($sqlProducto);
    $sqlDetalle = 'INSERT INTO detalle_pedido (id_pedido, id_producto, cantidad, precio_unitario)
                   VALUES (?, ?, ?, ?)';
    $stmtDetalle = $conn->prepare($sqlDetalle);
    $sqlStock = 'UPDATE productos SET stock = stock - ? WHERE id = ? AND stock >= ?';
    $stmtStock = $conn->prepare($sqlStock);

    foreach ($itemsNormalizados as $item) {
        $idProducto = $item['id_producto'];
        $cantidad = $item['cantidad'];

        $stmtProducto->bind_param('i', $idProducto);
        $stmtProducto->execute();
        $producto = $stmtProducto->get_result()->fetch_assoc();
        if (!$producto) {
            throw new RuntimeException('Producto no encontrado para el detalle.');
        }

        $precioUnitario = (float) $producto['precio'];
        $stockActual = (int) $producto['stock'];
        if ($stockActual < $cantidad) {
            throw new RuntimeException('Stock insuficiente para completar el pedido.');
        }

        $total += $precioUnitario * $cantidad;

        $stmtDetalle->bind_param('iiid', $idPedido, $idProducto, $cantidad, $precioUnitario);
        $stmtDetalle->execute();

        $stmtStock->bind_param('iii', $cantidad, $idProducto, $cantidad);
        $stmtStock->execute();
        if ($stmtStock->affected_rows === 0) {
            throw new RuntimeException('No se pudo actualizar stock de producto.');
        }
    }

    $montoTiempo = 0.0;
    if ($idOrdenPendiente > 0) {
        $sqlOrdenPendiente = 'SELECT monto_cobrado, id_vendedor, estado
                              FROM ordenes_en_tiempo_real
                              WHERE id = ?
                              LIMIT 1';
        $stmtOrdenPendiente = $conn->prepare($sqlOrdenPendiente);
        $stmtOrdenPendiente->bind_param('i', $idOrdenPendiente);
        $stmtOrdenPendiente->execute();
        $ordenPendiente = $stmtOrdenPendiente->get_result()->fetch_assoc();
        $stmtOrdenPendiente->close();

        if (
            $ordenPendiente
            && (int) $ordenPendiente['id_vendedor'] === $idVendedor
            && (string) $ordenPendiente['estado'] === 'finalizada'
        ) {
            $montoTiempo = (float) ($ordenPendiente['monto_cobrado'] ?? 0);
            if ($montoTiempo > 0) {
                if ($idProductoServicioTiempo <= 0) {
                    throw new RuntimeException('No existe producto de servicio de tiempo. Contacte al administrador.');
                }
                $cantidadCargo = 1;
                $stmtDetalle->bind_param('iiid', $idPedido, $idProductoServicioTiempo, $cantidadCargo, $montoTiempo);
                $stmtDetalle->execute();
                $total += $montoTiempo;
            }
        }
    }

    $stmtProducto->close();
    $stmtDetalle->close();
    $stmtStock->close();

    $sqlUpdateTotal = 'UPDATE pedidos SET total = ? WHERE id = ?';
    $stmtUpdateTotal = $conn->prepare($sqlUpdateTotal);
    $stmtUpdateTotal->bind_param('di', $total, $idPedido);
    $stmtUpdateTotal->execute();
    $stmtUpdateTotal->close();

    $conn->commit();

    if ($idOrdenPendiente > 0) {
        unset($_SESSION['orden_pendiente_cobro']);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Pedido guardado correctamente.',
        'id_pedido' => $idPedido,
    ]);
} catch (Throwable $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'No se pudo guardar el pedido.']);
}
