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
$canal = trim((string) ($_POST['canal'] ?? 'presencial'));
$tipoImpresion = trim((string) ($_POST['tipo_impresion'] ?? 'General'));
$cobrarTiempo = (int) ($_POST['cobrar_tiempo'] ?? 1) === 1 ? 1 : 0;

if ($idVendedor <= 0 || $canal === '' || $tipoImpresion === '') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Datos invalidos para iniciar cronometro.']);
    exit;
}

try {
    $sqlCerrar = 'UPDATE ordenes_en_tiempo_real
                  SET estado = "pausada", fin = NOW()
                  WHERE id_vendedor = ? AND estado = "activa"';
    $stmtCerrar = $conn->prepare($sqlCerrar);
    $stmtCerrar->bind_param('i', $idVendedor);
    $stmtCerrar->execute();
    $stmtCerrar->close();

    $sql = 'INSERT INTO ordenes_en_tiempo_real
            (id_vendedor, canal, tipo_impresion, cobrar_tiempo, inicio, estado, minutos_excedidos, monto_cobrado, segundos_acumulados)
            VALUES (?, ?, ?, ?, NOW(), "activa", 0, 0, 0)';
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('issi', $idVendedor, $canal, $tipoImpresion, $cobrarTiempo);
    $stmt->execute();
    $idOrdenTiempo = (int) $conn->insert_id;
    $stmt->close();

    echo json_encode([
        'success' => true,
        'message' => 'Cronometro iniciado correctamente.',
        'data' => [
            'id' => $idOrdenTiempo,
            'segundos_acumulados' => 0,
            'monto_cobrado' => 0,
            'cobrar_tiempo' => $cobrarTiempo
        ]
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'No se pudo iniciar el cronometro.']);
}
