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

$roleId = getRoleId();
$idVendedorSesion = getUserId();

$id = (int) ($_POST['id'] ?? 0);
$segundosAcumulados = (int) ($_POST['segundos_acumulados'] ?? 0);
$montoCobrado = (float) ($_POST['monto_cobrado'] ?? 0);
$minutosExcedidos = (int) ($_POST['minutos_excedidos'] ?? 0);

if ($id <= 0 || $segundosAcumulados < 0 || $idVendedorSesion <= 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Datos invalidos para pausar cronometro.']);
    exit;
}

try {
    $sqlOrden = 'SELECT id_vendedor, cobrar_tiempo, estado
                 FROM ordenes_en_tiempo_real
                 WHERE id = ?
                 LIMIT 1';
    $stmtOrden = $conn->prepare($sqlOrden);
    $stmtOrden->bind_param('i', $id);
    $stmtOrden->execute();
    $ordenRow = $stmtOrden->get_result()->fetch_assoc();
    $stmtOrden->close();

    if (!$ordenRow || (int) $ordenRow['id_vendedor'] !== $idVendedorSesion) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'No autorizado para pausar esta orden.']);
        exit;
    }

    $cobrarTiempo = (int) ($ordenRow['cobrar_tiempo'] ?? 1) === 1;

    if (isAdmin()) {
        if ($montoCobrado < 0 || $minutosExcedidos < 0) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Datos invalidos para pausar cronometro.']);
            exit;
        }
        if (!$cobrarTiempo) {
            $montoCobrado = 0.0;
        }
    } else {
        [$minutosExcedidos, $montoCobrado] = calcularMontosTiempo($segundosAcumulados, $cobrarTiempo);
    }

    $sql = 'UPDATE ordenes_en_tiempo_real
            SET estado = "pausada", fin = NOW(), segundos_acumulados = ?, minutos_excedidos = ?, monto_cobrado = ?
            WHERE id = ?';
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('iidi', $segundosAcumulados, $minutosExcedidos, $montoCobrado, $id);
    $stmt->execute();
    $stmt->close();

    echo json_encode(['success' => true, 'message' => 'Cronometro pausado correctamente.']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'No se pudo pausar el cronometro.']);
}
