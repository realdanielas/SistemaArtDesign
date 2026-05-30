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

try {
    $sql = 'SELECT p.id, p.nombre, p.descripcion, p.precio, p.stock, p.id_categoria, c.nombre AS categoria_nombre
            FROM productos p
            INNER JOIN categorias c ON c.id = p.id_categoria
            ORDER BY p.id DESC';
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $result = $stmt->get_result();

    $productos = [];
    while ($row = $result->fetch_assoc()) {
        $productos[] = [
            'id' => (int) $row['id'],
            'nombre' => (string) $row['nombre'],
            'descripcion' => (string) ($row['descripcion'] ?? ''),
            'precio' => (float) $row['precio'],
            'stock' => (int) $row['stock'],
            'id_categoria' => (int) $row['id_categoria'],
            'categoria_nombre' => (string) $row['categoria_nombre']
        ];
    }
    $stmt->close();

    echo json_encode(['success' => true, 'data' => $productos]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'No se pudieron obtener los productos.']);
}
