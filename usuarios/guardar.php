<?php
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=UTF-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesion no valida.']);
    exit;
}

requireAdminJson();
denyEmployeeMutation();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metodo no permitido.']);
    exit;
}

$nombre = trim((string) ($_POST['nombre'] ?? ''));
$correo = trim((string) ($_POST['correo'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$tipoUsuario = (string) ($_POST['tipo_usuario'] ?? $_POST['id_tipo_usuario'] ?? '');

if ($nombre === '' || $correo === '' || $password === '' || !in_array($tipoUsuario, ['1', '2'], true)) {
    echo json_encode(['success' => false, 'message' => 'Todos los campos son obligatorios.']);
    exit;
}

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Correo electronico invalido.']);
    exit;
}

if (mb_strlen($password) < 8) {
    echo json_encode(['success' => false, 'message' => 'La contrasena debe tener minimo 8 caracteres.']);
    exit;
}

try {
    $sqlExist = 'SELECT id FROM usuarios WHERE correo = ? LIMIT 1';
    $stmtExist = $conn->prepare($sqlExist);
    $stmtExist->bind_param('s', $correo);
    $stmtExist->execute();
    if ($stmtExist->get_result()->fetch_assoc()) {
        $stmtExist->close();
        echo json_encode(['success' => false, 'message' => 'El correo ya se encuentra registrado.']);
        exit;
    }
    $stmtExist->close();

    $passwordHash = password_hash($password, PASSWORD_BCRYPT);
    if ($passwordHash === false) {
        throw new RuntimeException('No se pudo generar hash seguro.');
    }

    $sqlInsert = 'INSERT INTO usuarios (nombre, correo, password, tipo_usuario) VALUES (?, ?, ?, ?)';
    $stmtInsert = $conn->prepare($sqlInsert);
    $stmtInsert->bind_param('ssss', $nombre, $correo, $passwordHash, $tipoUsuario);
    $stmtInsert->execute();
    $stmtInsert->close();

    echo json_encode(['success' => true, 'message' => 'Usuario registrado correctamente.']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'No se pudo registrar el usuario.']);
}
