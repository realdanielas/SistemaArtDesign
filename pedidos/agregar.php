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
$tipoComprobante = strtolower(trim((string) ($_POST['tipo_comprobante'] ?? 'ticket')));
$idCliente = (int) ($_POST['id_cliente'] ?? 0);
$itemsRaw = (string) ($_POST['items'] ?? '[]');
$items = json_decode($itemsRaw, true);
$idOrdenPendiente = (int) ($_SESSION['orden_pendiente_cobro'] ?? 0);
$puedePedidoSoloTiempo = false;

if ($idOrdenPendiente > 0) {
    $sqlValidarCargo = 'SELECT monto_cobrado, id_vendedor, estado
                        FROM ordenes_en_tiempo_real
                        WHERE id = ?
                        LIMIT 1';
    $stmtValidarCargo = $conn->prepare($sqlValidarCargo);
    $stmtValidarCargo->bind_param('i', $idOrdenPendiente);
    $stmtValidarCargo->execute();
    $ordenCargo = $stmtValidarCargo->get_result()->fetch_assoc();
    $stmtValidarCargo->close();

    if (
        $ordenCargo
        && (int) $ordenCargo['id_vendedor'] === $idVendedor
        && (string) $ordenCargo['estado'] === 'finalizada'
        && (float) ($ordenCargo['monto_cobrado'] ?? 0) > 0
    ) {
        $puedePedidoSoloTiempo = true;
    } elseif (!$ordenCargo || (int) ($ordenCargo['id_vendedor'] ?? 0) !== $idVendedor) {
        unset($_SESSION['orden_pendiente_cobro']);
        $idOrdenPendiente = 0;
    }
}

if ($idVendedor <= 0 || !in_array($canal, ['presencial', 'en_linea'], true) || !is_array($items)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Datos invalidos para guardar el pedido.']);
    exit;
}

if (!in_array($tipoComprobante, ['ticket', 'fcf', 'ccf'], true)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Selecciona un tipo de comprobante valido.']);
    exit;
}

if (in_array($tipoComprobante, ['fcf', 'ccf'], true) && $idCliente <= 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'FCF y CCF requieren seleccionar un cliente del directorio.']);
    exit;
}

if ($idCliente > 0) {
    $sqlCliente = 'SELECT id FROM clientes WHERE id = ? LIMIT 1';
    $stmtCliente = $conn->prepare($sqlCliente);
    $stmtCliente->bind_param('i', $idCliente);
    $stmtCliente->execute();
    $clienteExiste = $stmtCliente->get_result()->fetch_assoc();
    $stmtCliente->close();
    if (!$clienteExiste) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'El cliente seleccionado no existe.']);
        exit;
    }
} else {
    $idCliente = null;
}

if ($items === [] && !$puedePedidoSoloTiempo) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Agrega al menos un producto o finaliza una orden con cargo de tiempo.']);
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

/**
 * Garantiza que un producto de catalogo exista antes de insertar detalle_pedido.
 * Se usa para cargos automaticos y para "Tiempo de diseño" agregado manualmente desde el cronometro.
 */
function asegurarProductoSistema(mysqli $conn, string $nombre, string $descripcion, float $precio, int $stock): int
{
    $sqlBuscar = 'SELECT id FROM productos WHERE nombre = ? LIMIT 1';
    $stmtBuscar = $conn->prepare($sqlBuscar);
    $stmtBuscar->bind_param('s', $nombre);
    $stmtBuscar->execute();
    $existente = $stmtBuscar->get_result()->fetch_assoc();
    $stmtBuscar->close();

    if ($existente) {
        return (int) $existente['id'];
    }

    $sqlCategoria = 'SELECT id FROM categorias ORDER BY id ASC LIMIT 1';
    $stmtCategoria = $conn->prepare($sqlCategoria);
    $stmtCategoria->execute();
    $categoria = $stmtCategoria->get_result()->fetch_assoc();
    $stmtCategoria->close();
    $idCategoria = (int) ($categoria['id'] ?? 0);

    if ($idCategoria <= 0) {
        throw new RuntimeException('No existe categoria para crear productos de sistema.');
    }

    $sqlCrear = 'INSERT INTO productos (nombre, descripcion, precio, stock, id_categoria, fecha_registro)
                 VALUES (?, ?, ?, ?, ?, NOW())';
    $stmtCrear = $conn->prepare($sqlCrear);
    $stmtCrear->bind_param('ssdii', $nombre, $descripcion, $precio, $stock, $idCategoria);
    $stmtCrear->execute();
    $idNuevo = (int) $conn->insert_id;
    $stmtCrear->close();

    return $idNuevo;
}

try {
    $conn->begin_transaction();

    $idProductoServicioTiempo = asegurarProductoSistema(
        $conn,
        'Servicio de Tiempo Excedente',
        'Cargo automatico por tiempo excedente en ordenes.',
        0.0,
        9999
    );

    asegurarProductoSistema(
        $conn,
        'Tiempo de diseño',
        'Cargo manual por minutos de diseno registrados en el cronometro.',
        0.15,
        999999
    );

    $sqlPedido = $idCliente !== null
        ? 'INSERT INTO pedidos (fecha, id_vendedor, id_cliente, total, canal, tipo_comprobante, estado_pago, estado_entrega)
           VALUES (NOW(), ?, ?, 0, ?, ?, "pendiente", "no_entregado")'
        : 'INSERT INTO pedidos (fecha, id_vendedor, total, canal, tipo_comprobante, estado_pago, estado_entrega)
           VALUES (NOW(), ?, 0, ?, ?, "pendiente", "no_entregado")';
    $stmtPedido = $conn->prepare($sqlPedido);
    if ($idCliente !== null) {
        $stmtPedido->bind_param('iiss', $idVendedor, $idCliente, $canal, $tipoComprobante);
    } else {
        $stmtPedido->bind_param('iss', $idVendedor, $canal, $tipoComprobante);
    }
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
    $cargoTiempoAplicado = false;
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
                $cargoTiempoAplicado = true;
            } else {
                $cargoTiempoAplicado = true;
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

    if ($idOrdenPendiente > 0 && $cargoTiempoAplicado) {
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
