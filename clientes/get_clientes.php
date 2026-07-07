<?php
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=UTF-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesión no válida.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
    exit;
}

/**
 * Etiqueta legible para listados y TomSelect en Nueva Orden.
 */
function etiquetaCliente(array $row): string
{
    $comercial = trim((string) ($row['nombre_comercial'] ?? ''));
    $razon = trim((string) ($row['razon_social'] ?? ''));

    if ($comercial !== '' && $razon !== '' && $comercial !== $razon) {
        return $comercial . ' / ' . $razon;
    }

    return $comercial !== '' ? $comercial : $razon;
}

try {
    $sql = 'SELECT id, nombre_comercial, razon_social, dui, nit, nrc, giro, correo, tipo_cliente
            FROM clientes
            ORDER BY nombre_comercial ASC, razon_social ASC';
    $result = $conn->query($sql);

    $clientes = [];
    while ($row = $result->fetch_assoc()) {
        $clientes[] = [
            'id' => (int) $row['id'],
            'nombre_comercial' => (string) ($row['nombre_comercial'] ?? ''),
            'razon_social' => (string) ($row['razon_social'] ?? ''),
            'nombre' => etiquetaCliente($row),
            'dui' => (string) ($row['dui'] ?? ''),
            'nit' => (string) ($row['nit'] ?? ''),
            'nrc' => (string) ($row['nrc'] ?? ''),
            'giro' => (string) ($row['giro'] ?? ''),
            'correo' => (string) ($row['correo'] ?? ''),
            'tipo_cliente' => (string) ($row['tipo_cliente'] ?? ''),
        ];
    }

    echo json_encode(['success' => true, 'data' => $clientes]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'No se pudieron obtener los clientes.']);
}
