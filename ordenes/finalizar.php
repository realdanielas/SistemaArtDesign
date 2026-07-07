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

$idOrden = (int) ($_POST['id_orden'] ?? $_POST['id'] ?? 0);
$segundosAcumulados = (int) ($_POST['segundos_acumulados'] ?? 0);
$idVendedor = getUserId();
$idOrdenPendienteSesion = (int) ($_SESSION['orden_pendiente_cobro'] ?? 0);

if ($idOrden <= 0 || $segundosAcumulados < 0 || $idVendedor <= 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Datos invalidos para finalizar orden.']);
    exit;
}

if ($idOrdenPendienteSesion > 0 && $idOrdenPendienteSesion !== $idOrden) {
    $sqlPendiente = 'SELECT monto_cobrado, estado
                     FROM ordenes_en_tiempo_real
                     WHERE id = ? AND id_vendedor = ?
                     LIMIT 1';
    $stmtPendiente = $conn->prepare($sqlPendiente);
    $stmtPendiente->bind_param('ii', $idOrdenPendienteSesion, $idVendedor);
    $stmtPendiente->execute();
    $pendienteRow = $stmtPendiente->get_result()->fetch_assoc();
    $stmtPendiente->close();

    $montoPendiente = (float) ($pendienteRow['monto_cobrado'] ?? 0);
    $pendienteFinalizada = $pendienteRow && (string) $pendienteRow['estado'] === 'finalizada';

    if ($pendienteFinalizada && $montoPendiente <= 0) {
        unset($_SESSION['orden_pendiente_cobro']);
    } elseif ($pendienteFinalizada && $montoPendiente > 0) {
        http_response_code(422);
        echo json_encode([
            'success' => false,
            'message' => 'Debe guardar el pedido con el cargo pendiente antes de finalizar otra orden.',
        ]);
        exit;
    } else {
        unset($_SESSION['orden_pendiente_cobro']);
    }
}

try {
    if (isEmployee()) {
        $sqlValidar = 'SELECT id, estado, id_vendedor, cobrar_tiempo
                       FROM ordenes_en_tiempo_real
                       WHERE id = ? AND id_vendedor = ? AND estado IN ("activa", "pausada")
                       LIMIT 1';
        $stmtValidar = $conn->prepare($sqlValidar);
        $stmtValidar->bind_param('ii', $idOrden, $idVendedor);
    } else {
        $sqlValidar = 'SELECT id, estado, id_vendedor, cobrar_tiempo
                       FROM ordenes_en_tiempo_real
                       WHERE id = ?
                       LIMIT 1';
        $stmtValidar = $conn->prepare($sqlValidar);
        $stmtValidar->bind_param('i', $idOrden);
    }

    $stmtValidar->execute();
    $orden = $stmtValidar->get_result()->fetch_assoc();
    $stmtValidar->close();

    if (!$orden) {
        throw new RuntimeException('No se encontro la orden.');
    }
    if (isEmployee() && (int) $orden['id_vendedor'] !== $idVendedor) {
        throw new RuntimeException('No autorizado para finalizar esta orden.');
    }
    if ((string) $orden['estado'] === 'finalizada') {
        throw new RuntimeException('La orden ya esta finalizada.');
    }

    $cobrarTiempo = (int) ($orden['cobrar_tiempo'] ?? 1) === 1;
    [$minutosExcedidos, $montoCobrado] = calcularMontosTiempo($segundosAcumulados, $cobrarTiempo);

    if (isEmployee()) {
        $sqlFinalizar = 'UPDATE ordenes_en_tiempo_real
                         SET estado = "finalizada",
                             fin = NOW(),
                             segundos_acumulados = ?,
                             minutos_excedidos = ?,
                             monto_cobrado = ?
                         WHERE id = ? AND id_vendedor = ?';
        $stmtFinalizar = $conn->prepare($sqlFinalizar);
        $stmtFinalizar->bind_param('iidii', $segundosAcumulados, $minutosExcedidos, $montoCobrado, $idOrden, $idVendedor);
    } else {
        $sqlFinalizar = 'UPDATE ordenes_en_tiempo_real
                         SET estado = "finalizada",
                             fin = NOW(),
                             segundos_acumulados = ?,
                             minutos_excedidos = ?,
                             monto_cobrado = ?
                         WHERE id = ?';
        $stmtFinalizar = $conn->prepare($sqlFinalizar);
        $stmtFinalizar->bind_param('iidi', $segundosAcumulados, $minutosExcedidos, $montoCobrado, $idOrden);
    }

    $stmtFinalizar->execute();
    $stmtFinalizar->close();

    $_SESSION['orden_pendiente_cobro'] = $idOrden;

    echo json_encode([
        'success' => true,
        'message' => 'Orden finalizada correctamente.',
        'data' => [
            'id_orden' => $idOrden,
            'minutos_excedidos' => $minutosExcedidos,
            'monto_cobrado' => $montoCobrado,
        ],
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'No se pudo finalizar la orden.']);
}
