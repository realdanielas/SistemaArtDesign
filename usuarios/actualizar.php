<?php
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=UTF-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesion no valida.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metodo no permitido.']);
    exit;
}

$id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
$nombre = trim((string) ($_POST['nombre'] ?? ''));
$correo = trim((string) ($_POST['correo'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$tipoUsuario = (string) ($_POST['tipo_usuario'] ?? $_POST['id_tipo_usuario'] ?? '');

if (isEmployee()) {
    $id = getUserId();
    $tipoUsuario = '1';
}

if ($id <= 0 || $nombre === '' || $correo === '') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Datos incompletos o invalidos.']);
    exit;
}

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Correo invalido.']);
    exit;
}

if ($password !== '' && mb_strlen($password) < 8) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'La contrasena debe tener al menos 8 caracteres.']);
    exit;
}

try {
    if (isAdmin()) {
        if (!in_array($tipoUsuario, ['1', '2'], true)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Tipo de usuario invalido.']);
            exit;
        }
    }

    $sqlExist = 'SELECT id FROM usuarios WHERE correo = ? AND id <> ? LIMIT 1';
    $stmtExist = $conn->prepare($sqlExist);
    $stmtExist->bind_param('si', $correo, $id);
    $stmtExist->execute();
    if ($stmtExist->get_result()->fetch_assoc()) {
        $stmtExist->close();
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'El correo ya esta en uso.']);
        exit;
    }
    $stmtExist->close();

    if (isAdmin()) {
        if ($password === '') {
            $sqlUpdate = 'UPDATE usuarios SET nombre = ?, correo = ?, tipo_usuario = ? WHERE id = ?';
            $stmtUpdate = $conn->prepare($sqlUpdate);
            $stmtUpdate->bind_param('sssi', $nombre, $correo, $tipoUsuario, $id);
        } else {
            $passwordHash = password_hash($password, PASSWORD_BCRYPT);
            if ($passwordHash === false) {
                throw new RuntimeException('No se pudo generar hash de contrasena.');
            }
            $sqlUpdate = 'UPDATE usuarios SET nombre = ?, correo = ?, password = ?, tipo_usuario = ? WHERE id = ?';
            $stmtUpdate = $conn->prepare($sqlUpdate);
            $stmtUpdate->bind_param('ssssi', $nombre, $correo, $passwordHash, $tipoUsuario, $id);
        }
    } elseif ($password === '') {
        $sqlUpdate = 'UPDATE usuarios SET nombre = ?, correo = ? WHERE id = ?';
        $stmtUpdate = $conn->prepare($sqlUpdate);
        $stmtUpdate->bind_param('ssi', $nombre, $correo, $id);
    } else {
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);
        if ($passwordHash === false) {
            throw new RuntimeException('No se pudo generar hash de contrasena.');
        }
        $sqlUpdate = 'UPDATE usuarios SET nombre = ?, correo = ?, password = ? WHERE id = ?';
        $stmtUpdate = $conn->prepare($sqlUpdate);
        $stmtUpdate->bind_param('sssi', $nombre, $correo, $passwordHash, $id);
    }

    $stmtUpdate->execute();
    if ($stmtUpdate->affected_rows === 0) {
        $sqlVerificar = 'SELECT id FROM usuarios WHERE id = ? LIMIT 1';
        $stmtVerificar = $conn->prepare($sqlVerificar);
        $stmtVerificar->bind_param('i', $id);
        $stmtVerificar->execute();
        $usuarioExiste = $stmtVerificar->get_result()->fetch_assoc();
        $stmtVerificar->close();

        if (!$usuarioExiste) {
            $stmtUpdate->close();
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Usuario no encontrado.']);
            exit;
        }
    }
    $stmtUpdate->close();

    if ($id === getUserId()) {
        $_SESSION['user_name'] = $nombre;
        if (isset($_SESSION['user']) && is_array($_SESSION['user'])) {
            $_SESSION['user']['nombre'] = $nombre;
            $_SESSION['user']['correo'] = $correo;
        }
    }

    echo json_encode(['success' => true, 'message' => 'Usuario actualizado correctamente.']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'No se pudo actualizar el usuario.']);
}
