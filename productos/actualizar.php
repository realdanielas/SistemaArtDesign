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
$descripcion = trim((string) ($_POST['descripcion'] ?? ''));
$precio = (float) ($_POST['precio'] ?? -1);
$stock = (int) ($_POST['stock'] ?? -1);
$idCategoria = (int) ($_POST['id_categoria'] ?? 0);

if ($id <= 0 || $nombre === '' || $precio < 0 || $stock < 0 || $idCategoria <= 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Datos invalidos para actualizar.']);
    exit;
}

try {
    $sqlCategoria = 'SELECT id FROM categorias WHERE id = ? LIMIT 1';
    $stmtCategoria = $conn->prepare($sqlCategoria);
    $stmtCategoria->bind_param('i', $idCategoria);
    $stmtCategoria->execute();
    $categoriaResult = $stmtCategoria->get_result();
    if (!$categoriaResult->fetch_assoc()) {
        $stmtCategoria->close();
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'La categoria seleccionada no existe.']);
        exit;
    }
    $stmtCategoria->close();

    $sql = 'UPDATE productos
            SET nombre = ?, descripcion = ?, precio = ?, stock = ?, id_categoria = ?
            WHERE id = ?';
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ssdiii', $nombre, $descripcion, $precio, $stock, $idCategoria, $id);
    $stmt->execute();
    $stmt->close();

    echo json_encode(['success' => true, 'message' => 'Producto actualizado correctamente.']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'No se pudo actualizar el producto.']);
}
