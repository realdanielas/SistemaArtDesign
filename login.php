<?php
require_once __DIR__ . '/config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['cancel']) && $_GET['cancel'] === '1') {
        unset($_SESSION['temp_user_id']);
    }

    if (isLoggedIn()) {
        header('Location: dashboard.php');
        exit;
    }
    if (hasPending2fa()) {
        header('Location: verificar_2fa.php');
        exit;
    }
    ?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SistemaArtDesign | Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/login.css" rel="stylesheet">
</head>
<body>
    <main class="login-wrapper">
        <div class="card login-card">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <h1 class="h3 mb-2 fw-bold">Sistema Art Design</h1>
                    <p class="text-muted mb-0">Acceso seguro a tu panel administrativo.</p>
                </div>

                <form id="loginForm" autocomplete="off" novalidate>
                    <div class="mb-3">
                        <label for="correo" class="form-label">Correo</label>
                        <input type="email" class="form-control form-control-lg" id="correo" name="correo" required maxlength="150">
                    </div>
                    <div class="mb-4">
                        <label for="password" class="form-label">Contrasena</label>
                        <input type="password" class="form-control form-control-lg" id="password" name="password" required maxlength="72">
                    </div>
                    <button type="submit" class="btn btn-primary w-100 btn-lg" id="btnLogin">Iniciar sesion</button>
                </form>
                <p class="login-footer-note mb-0">Sistema Art Design - Santa Ana, El Salvador</p>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        const loginForm = document.getElementById('loginForm');
        const btnLogin = document.getElementById('btnLogin');

        loginForm.addEventListener('submit', async (event) => {
            event.preventDefault();

            if (!loginForm.checkValidity()) {
                loginForm.classList.add('was-validated');
                return;
            }

            const formData = new FormData(loginForm);
            btnLogin.disabled = true;
            btnLogin.textContent = 'Validando...';

            try {
                const response = await fetch('login.php', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    const destino = result.redirect || 'dashboard.php';
                    if (destino.includes('verificar_2fa')) {
                        window.location.href = destino;
                        return;
                    }
                    await Swal.fire({
                        icon: 'success',
                        title: 'Acceso concedido',
                        text: result.message,
                        confirmButtonText: 'Continuar'
                    });
                    window.location.href = destino;
                    return;
                }

                Swal.fire({
                    icon: 'error',
                    title: 'No fue posible iniciar sesion',
                    text: result.message,
                    confirmButtonText: 'Reintentar'
                });
            } catch (error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error inesperado',
                    text: 'No se pudo procesar la solicitud. Intenta nuevamente.',
                    confirmButtonText: 'Aceptar'
                });
            } finally {
                btnLogin.disabled = false;
                btnLogin.textContent = 'Iniciar sesion';
            }
        });
    </script>
</body>
</html>
<?php
    exit;
}

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metodo no permitido.']);
    exit;
}

$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

if (!$isAjax) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Solicitud invalida.']);
    exit;
}

$correo = trim((string) ($_POST['correo'] ?? ''));
$password = (string) ($_POST['password'] ?? '');

if ($correo === '' || $password === '') {
    echo json_encode(['success' => false, 'message' => 'Correo y contrasena son obligatorios.']);
    exit;
}

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Formato de correo invalido.']);
    exit;
}

try {
    $sql = 'SELECT id, nombre, correo, password, tipo_usuario, google2fa_enabled, google2fa_secret
            FROM usuarios
            WHERE correo = ?
            LIMIT 1';
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $correo);
    $stmt->execute();
    $usuario = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$usuario || !password_verify($password, (string) $usuario['password'])) {
        echo json_encode(['success' => false, 'message' => 'Credenciales incorrectas.']);
        exit;
    }

    $roleId = (string) $usuario['tipo_usuario'];
    if (!in_array($roleId, ['1', '2'], true)) {
        echo json_encode(['success' => false, 'message' => 'Rol de usuario no valido.']);
        exit;
    }

    $twoFaEnabled = (int) ($usuario['google2fa_enabled'] ?? 0) === 1;
    $hasSecret = trim((string) ($usuario['google2fa_secret'] ?? '')) !== '';

    if ($twoFaEnabled && $hasSecret) {
        setPending2faUser((int) $usuario['id']);
        echo json_encode([
            'success' => true,
            'message' => 'Ingresa el codigo de verificacion en dos pasos.',
            'redirect' => 'verificar_2fa.php',
            'requires_2fa' => true,
        ]);
        exit;
    }

    establishUserSession($usuario);

    echo json_encode([
        'success' => true,
        'message' => 'Bienvenido, ' . $usuario['nombre'] . '.',
        'redirect' => 'dashboard.php',
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno al autenticar.']);
}
