<?php
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=UTF-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesion no valida.']);
    exit;
}

requireAdminJson();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metodo no permitido.']);
    exit;
}

try {
    $sql = 'SELECT o.id, u.nombre AS vendedor, o.estado, o.cobrar_tiempo, o.segundos_acumulados,
                   CASE
                       WHEN o.estado = "activa" THEN o.segundos_acumulados + TIMESTAMPDIFF(SECOND, o.inicio, NOW())
                       ELSE o.segundos_acumulados
                   END AS segundos_reales
            FROM ordenes_en_tiempo_real o
            INNER JOIN usuarios u ON u.id = o.id_vendedor
            WHERE o.estado IN ("activa", "pausada")
            ORDER BY o.id DESC';
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $result = $stmt->get_result();

    $ordenes = [];
    while ($row = $result->fetch_assoc()) {
        $ordenes[] = [
            'id' => (int) $row['id'],
            'vendedor' => (string) $row['vendedor'],
            'estado' => (string) $row['estado'],
            'cobrar_tiempo' => (int) $row['cobrar_tiempo'],
            'segundos_reales' => (int) $row['segundos_reales'],
        ];
    }
    $stmt->close();

    echo json_encode(['success' => true, 'data' => $ordenes]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'No se pudo cargar el monitoreo de ordenes.']);
}
