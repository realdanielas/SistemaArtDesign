<?php
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=UTF-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesion no valida.']);
    exit;
}

requireAdminJson();

echo json_encode([
    'success' => true,
    'data' => [
        ['id' => '1', 'nombre' => 'Vendedor'],
        ['id' => '2', 'nombre' => 'Administrador'],
    ],
]);
