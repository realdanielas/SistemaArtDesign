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

$desde = trim((string) ($_GET['desde'] ?? ''));
$hasta = trim((string) ($_GET['hasta'] ?? ''));
$canal = trim((string) ($_GET['canal'] ?? ''));
$estadoPago = trim((string) ($_GET['estado_pago'] ?? ''));
$estadoEntrega = trim((string) ($_GET['estado_entrega'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = (int) ($_GET['per_page'] ?? 10);
$perPage = max(5, min($perPage, 50));
$offset = ($page - 1) * $perPage;

$where = [];
$types = '';
$params = [];

if (isEmployee()) {
    $where[] = 'p.id_vendedor = ?';
    $types .= 'i';
    $params[] = getUserId();
}

if ($desde !== '') {
    $where[] = 'DATE(p.fecha) >= ?';
    $types .= 's';
    $params[] = $desde;
}
if ($hasta !== '') {
    $where[] = 'DATE(p.fecha) <= ?';
    $types .= 's';
    $params[] = $hasta;
}
if (in_array($canal, ['presencial', 'en_linea'], true)) {
    $where[] = 'p.canal = ?';
    $types .= 's';
    $params[] = $canal;
}
if (in_array($estadoPago, ['pendiente', 'cobrado'], true)) {
    $where[] = 'p.estado_pago = ?';
    $types .= 's';
    $params[] = $estadoPago;
}
if (in_array($estadoEntrega, ['no_entregado', 'entregado'], true)) {
    $where[] = 'p.estado_entrega = ?';
    $types .= 's';
    $params[] = $estadoEntrega;
}

$whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

try {
    $sqlCount = 'SELECT COUNT(*) AS total
                 FROM pedidos p
                 INNER JOIN usuarios u ON u.id = p.id_vendedor' . $whereSql;
    $stmtCount = $conn->prepare($sqlCount);
    if ($types !== '') {
        $stmtCount->bind_param($types, ...$params);
    }
    $stmtCount->execute();
    $total = (int) ($stmtCount->get_result()->fetch_assoc()['total'] ?? 0);
    $stmtCount->close();

    $sql = 'SELECT p.id, p.fecha, p.total, p.canal, p.tipo_comprobante, p.estado_pago, p.estado_entrega, u.nombre AS vendedor
            FROM pedidos p
            INNER JOIN usuarios u ON u.id = p.id_vendedor' . $whereSql . '
            ORDER BY p.id DESC
            LIMIT ? OFFSET ?';

    $typesList = $types . 'ii';
    $paramsList = [...$params, $perPage, $offset];

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($typesList, ...$paramsList);
    $stmt->execute();
    $result = $stmt->get_result();

    $pedidos = [];
    while ($row = $result->fetch_assoc()) {
        $pedidos[] = [
            'id' => (int) $row['id'],
            'fecha' => (string) $row['fecha'],
            'total' => (float) $row['total'],
            'canal' => (string) $row['canal'],
            'tipo_comprobante' => (string) ($row['tipo_comprobante'] ?? 'ticket'),
            'estado_pago' => (string) $row['estado_pago'],
            'estado_entrega' => (string) $row['estado_entrega'],
            'vendedor' => (string) $row['vendedor'],
        ];
    }
    $stmt->close();

    $totalPages = $total > 0 ? (int) ceil($total / $perPage) : 1;

    echo json_encode([
        'success' => true,
        'data' => $pedidos,
        'pagination' => [
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => $totalPages,
            'has_prev' => $page > 1,
            'has_next' => $page < $totalPages,
        ],
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'No se pudieron obtener los pedidos.']);
}
