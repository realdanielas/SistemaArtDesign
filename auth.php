<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_name('SADSESSID');
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Strict',
        'cookie_secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
}

function loginRedirectUrl(): string
{
    $dir = dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/'));
    $dir = trim(str_replace('\\', '/', $dir), '/');
    if ($dir === '') {
        return 'login.php';
    }

    return str_repeat('../', count(explode('/', $dir))) . 'login.php';
}

function checkAccess(array $allowedRoles): void
{
    if (!isset($_SESSION['user_id'], $_SESSION['role_id'])) {
        header('Location: ' . loginRedirectUrl());
        exit;
    }

    $roleId = (string) $_SESSION['role_id'];
    $normalized = array_map('strval', $allowedRoles);
    if (!in_array($roleId, $normalized, true)) {
        header('HTTP/1.1 403 Forbidden');
        exit;
    }
}

function getRoleId(): string
{
    return (string) ($_SESSION['role_id'] ?? '');
}

function getUserId(): int
{
    return (int) ($_SESSION['user_id'] ?? 0);
}

function isAdmin(): bool
{
    return getRoleId() === '2';
}

function isEmployee(): bool
{
    return getRoleId() === '1';
}

function roleDisplayName(string $roleId = ''): string
{
    return ($roleId !== '' ? $roleId : getRoleId()) === '2' ? 'Administrador' : 'Vendedor';
}

function denyEmployeeMutation(bool $jsonResponse = true): void
{
    if (!isEmployee()) {
        return;
    }

    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if (!in_array($method, ['POST', 'PUT', 'DELETE'], true)) {
        return;
    }

    header('HTTP/1.1 403 Forbidden');
    http_response_code(403);

    if ($jsonResponse) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'success' => false,
            'message' => 'Acceso denegado. Los vendedores solo pueden consultar informacion.',
        ]);
    }

    exit;
}

function requireAdminJson(): void
{
    if (!isAdmin()) {
        header('HTTP/1.1 403 Forbidden');
        http_response_code(403);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['success' => false, 'message' => 'Acceso denegado.']);
        exit;
    }
}

function calcularMontosTiempo(int $segundosAcumulados, bool $cobrarTiempo): array
{
    $minutosTotales = intdiv($segundosAcumulados, 60);
    $minutosExcedidos = max($minutosTotales - 30, 0);
    $costoPorMinuto = 0.15;
    $montoCobrado = $cobrarTiempo ? round($minutosExcedidos * $costoPorMinuto, 2) : 0.0;

    return [$minutosExcedidos, $montoCobrado];
}

function establishUserSession(array $usuario): void
{
    session_regenerate_id(true);

    $userId = (int) $usuario['id'];
    $roleId = (string) $usuario['tipo_usuario'];
    $userName = (string) $usuario['nombre'];

    if (!in_array($roleId, ['1', '2'], true)) {
        throw RuntimeException('Rol de usuario no valido.');
    }

    unset($_SESSION['temp_user_id']);

    $_SESSION['user_id'] = $userId;
    $_SESSION['role_id'] = $roleId;
    $_SESSION['user_name'] = $userName;
    $_SESSION['user'] = [
        'id' => $userId,
        'nombre' => $userName,
        'correo' => (string) $usuario['correo'],
        'tipo_usuario' => roleDisplayName($roleId),
    ];
}

function setPending2faUser(int $userId): void
{
    session_regenerate_id(true);

    unset(
        $_SESSION['user_id'],
        $_SESSION['role_id'],
        $_SESSION['user_name'],
        $_SESSION['user']
    );

    $_SESSION['temp_user_id'] = $userId;
}

function hasPending2fa(): bool
{
    return isset($_SESSION['temp_user_id']) && (int) $_SESSION['temp_user_id'] > 0
        && !isset($_SESSION['user_id']);
}

function getPending2faUserId(): int
{
    return (int) ($_SESSION['temp_user_id'] ?? 0);
}
