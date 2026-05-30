<?php
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=UTF-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesion no valida.']);
    exit;
}

denyEmployeeMutation();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metodo no permitido.']);
    exit;
}

requireAdminJson();

$id = (int) ($_POST['id'] ?? 0);
$nombre = trim((string) ($_POST['nombre'] ?? ''));

if ($id <= 0 || $nombre === '') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Datos invalidos.']);
    exit;
}

try {
    $sqlExist = 'SELECT id FROM categorias WHERE nombre = ? AND id <> ? LIMIT 1';
    $stmtExist = $conn->prepare($sqlExist);
    $stmtExist->bind_param('si', $nombre, $id);
    $stmtExist->execute();
    $resultExist = $stmtExist->get_result();

    if ($resultExist->fetch_assoc()) {
        $stmtExist->close();
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'La categoria ya existe.']);
        exit;
    }
    $stmtExist->close();

    $sql = 'UPDATE categorias SET nombre = ? WHERE id = ?';
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('si', $nombre, $id);
    $stmt->execute();
    $stmt->close();

    echo json_encode(['success' => true, 'message' => 'Categoria actualizada correctamente.']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'No se pudo actualizar la categoria.']);
}
