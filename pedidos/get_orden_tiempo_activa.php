<?php
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=UTF-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesion no valida.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metodo no permitido.']);
    exit;
}

$idVendedor = getUserId();
if ($idVendedor <= 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Vendedor invalido.']);
    exit;
}

try {
    if (isEmployee()) {
        $sql = 'SELECT id, canal, tipo_impresion, cobrar_tiempo, estado,
                       segundos_acumulados,
                       CASE
                           WHEN estado = "activa" THEN segundos_acumulados + TIMESTAMPDIFF(SECOND, inicio, NOW())
                           ELSE segundos_acumulados
                       END AS segundos_reales,
                       minutos_excedidos,
                       monto_cobrado
                FROM ordenes_en_tiempo_real
                WHERE id_vendedor = ? AND estado IN ("activa", "pausada")
                ORDER BY id DESC
                LIMIT 1';
    } else {
        $sql = 'SELECT id, canal, tipo_impresion, cobrar_tiempo, estado,
                       segundos_acumulados,
                       CASE
                           WHEN estado = "activa" THEN segundos_acumulados + TIMESTAMPDIFF(SECOND, inicio, NOW())
                           ELSE segundos_acumulados
                       END AS segundos_reales,
                       minutos_excedidos,
                       monto_cobrado
                FROM ordenes_en_tiempo_real
                WHERE id_vendedor = ? AND estado IN ("activa", "pausada")
                ORDER BY id DESC
                LIMIT 1';
    }

    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $idVendedor);
    $stmt->execute();
    $orden = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    echo json_encode(['success' => true, 'data' => $orden ?: null]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'No se pudo consultar el estado del cronometro.']);
}
