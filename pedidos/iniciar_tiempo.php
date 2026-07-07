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
    $sqlPausada = 'SELECT id, segundos_acumulados, cobrar_tiempo
                   FROM ordenes_en_tiempo_real
                   WHERE id_vendedor = ? AND estado = "pausada"
                   ORDER BY id DESC
                   LIMIT 1';
    $stmtPausada = $conn->prepare($sqlPausada);
    $stmtPausada->bind_param('i', $idVendedor);
    $stmtPausada->execute();
    $ordenPausada = $stmtPausada->get_result()->fetch_assoc();
    $stmtPausada->close();

    if ($ordenPausada) {
        $idOrdenTiempo = (int) $ordenPausada['id'];
        $segundosAcumulados = (int) ($ordenPausada['segundos_acumulados'] ?? 0);
        $cobrarTiempoOrden = (int) ($ordenPausada['cobrar_tiempo'] ?? 1);

        $sqlReanudar = 'UPDATE ordenes_en_tiempo_real
                        SET estado = "activa", inicio = NOW(), fin = NULL
                        WHERE id = ? AND id_vendedor = ? AND estado = "pausada"';
        $stmtReanudar = $conn->prepare($sqlReanudar);
        $stmtReanudar->bind_param('ii', $idOrdenTiempo, $idVendedor);
        $stmtReanudar->execute();
        $stmtReanudar->close();

        echo json_encode([
            'success' => true,
            'message' => 'Cronometro reanudado correctamente.',
            'data' => [
                'id' => $idOrdenTiempo,
                'segundos_acumulados' => $segundosAcumulados,
                'monto_cobrado' => 0,
                'cobrar_tiempo' => $cobrarTiempoOrden,
            ],
        ]);
        exit;
    }

    $sqlActiva = 'SELECT id, cobrar_tiempo,
                         segundos_acumulados + TIMESTAMPDIFF(SECOND, inicio, NOW()) AS segundos_reales
                  FROM ordenes_en_tiempo_real
                  WHERE id_vendedor = ? AND estado = "activa"
                  LIMIT 1';
    $stmtActiva = $conn->prepare($sqlActiva);
    $stmtActiva->bind_param('i', $idVendedor);
    $stmtActiva->execute();
    $ordenActiva = $stmtActiva->get_result()->fetch_assoc();
    $stmtActiva->close();

    if ($ordenActiva) {
        $segundosReales = (int) ($ordenActiva['segundos_reales'] ?? 0);
        $cobrarTiempoActiva = (int) ($ordenActiva['cobrar_tiempo'] ?? 1) === 1;
        [$minutosExcedidos, $montoCobrado] = calcularMontosTiempo($segundosReales, $cobrarTiempoActiva);

        $sqlPausarActiva = 'UPDATE ordenes_en_tiempo_real
                            SET estado = "pausada",
                                fin = NOW(),
                                segundos_acumulados = ?,
                                minutos_excedidos = ?,
                                monto_cobrado = ?
                            WHERE id = ? AND id_vendedor = ? AND estado = "activa"';
        $stmtPausarActiva = $conn->prepare($sqlPausarActiva);
        $idOrdenActiva = (int) $ordenActiva['id'];
        $stmtPausarActiva->bind_param('iidii', $segundosReales, $minutosExcedidos, $montoCobrado, $idOrdenActiva, $idVendedor);
        $stmtPausarActiva->execute();
        $stmtPausarActiva->close();
    }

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
            'cobrar_tiempo' => $cobrarTiempo,
        ],
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'No se pudo iniciar el cronometro.']);
}
