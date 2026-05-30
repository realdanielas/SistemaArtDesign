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
    $sql = 'SELECT id, nombre, correo, tipo_usuario FROM usuarios ORDER BY id DESC';
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $result = $stmt->get_result();

    $usuarios = [];
    while ($row = $result->fetch_assoc()) {
        $tipo = (string) $row['tipo_usuario'];
        $usuarios[] = [
            'id' => (int) $row['id'],
            'nombre' => (string) $row['nombre'],
            'correo' => (string) $row['correo'],
            'tipo_usuario' => $tipo,
            'tipo_usuario_label' => roleDisplayName($tipo),
        ];
    }
    $stmt->close();

    echo json_encode(['success' => true, 'data' => $usuarios]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'No se pudieron obtener los usuarios.']);
}
