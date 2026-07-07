<?php
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=UTF-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesión no válida.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
    exit;
}

$nombreComercial = trim((string) ($_POST['nombre_comercial'] ?? ''));
$razonSocial = trim((string) ($_POST['razon_social'] ?? ''));
$dui = trim((string) ($_POST['dui'] ?? ''));
$nit = trim((string) ($_POST['nit'] ?? ''));
$nrc = trim((string) ($_POST['nrc'] ?? ''));
$giro = trim((string) ($_POST['giro'] ?? ''));
$correoRaw = trim((string) ($_POST['correo'] ?? ''));
$correo = $correoRaw !== '' ? $correoRaw : null;
$tipoCliente = trim((string) ($_POST['tipo_cliente'] ?? 'consumidor_final'));

if ($nombreComercial === '' && $razonSocial === '') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Indica al menos el nombre comercial o la razón social.']);
    exit;
}

if ($correo !== null && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'El correo electrónico no tiene un formato válido.']);
    exit;
}

if (!in_array($tipoCliente, ['consumidor_final', 'contribuyente'], true)) {
    $tipoCliente = 'consumidor_final';
}

try {
    $sql = 'INSERT INTO clientes (nombre_comercial, razon_social, dui, nit, nrc, giro, correo, tipo_cliente)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)';
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException('Prepare falló: ' . $conn->error);
    }

    $stmt->bind_param('ssssssss', $nombreComercial, $razonSocial, $dui, $nit, $nrc, $giro, $correo, $tipoCliente);
    $stmt->execute();
    $idCliente = (int) $conn->insert_id;
    $stmt->close();

    echo json_encode([
        'success' => true,
        'message' => 'Cliente registrado correctamente.',
        'id_cliente' => $idCliente,
        'data' => [
            'id' => $idCliente,
            'nombre_comercial' => $nombreComercial,
            'razon_social' => $razonSocial,
            'dui' => $dui,
            'nit' => $nit,
            'nrc' => $nrc,
            'giro' => $giro,
            'correo' => $correo ?? '',
            'tipo_cliente' => $tipoCliente,
        ],
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'No se pudo guardar el cliente.',
        'debug_error' => $e->getMessage(),
        'debug_sql' => $conn->error ?? '',
    ]);
}
