<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/tfa_helper.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

if (!hasPending2fa()) {
    header('Location: login.php');
    exit;
}

$error = '';
$tempUserId = getPending2faUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $codigo = trim((string) ($_POST['codigo'] ?? ''));

    if ($codigo === '') {
        $error = 'Ingresa el codigo de 6 digitos.';
    } else {
        try {
            $sql = 'SELECT id, nombre, correo, tipo_usuario, google2fa_secret, google2fa_enabled
                    FROM usuarios
                    WHERE id = ? AND google2fa_enabled = 1
                    LIMIT 1';
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('i', $tempUserId);
            $stmt->execute();
            $usuario = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            $secret = trim((string) ($usuario['google2fa_secret'] ?? ''));
            if (!$usuario || $secret === '') {
                $error = 'No se encontro configuracion 2FA para este usuario.';
            } elseif (!verifyTotpCode($secret, $codigo)) {
                $error = 'Codigo incorrecto o expirado. Intenta nuevamente.';
            } else {
                establishUserSession($usuario);
                header('Location: dashboard.php');
                exit;
            }
        } catch (Throwable $e) {
            $error = 'No se pudo validar el codigo. Intenta nuevamente.';
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SistemaArtDesign | Verificacion 2FA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/login.css" rel="stylesheet">
</head>
<body>
    <main class="login-wrapper">
        <div class="card login-card">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <h1 class="h4 mb-2 fw-bold">Verificacion en dos pasos</h1>
                    <p class="text-muted mb-0">Abre Google Authenticator e ingresa el codigo de 6 digitos.</p>
                </div>

                <?php if ($error !== ''): ?>
                <div class="alert alert-danger py-2" role="alert"><?= e($error); ?></div>
                <?php endif; ?>

                <form method="post" action="verificar_2fa.php" autocomplete="off">
                    <div class="mb-4">
                        <label for="codigo" class="form-label">Codigo de verificacion</label>
                        <input
                            type="text"
                            class="form-control form-control-lg text-center"
                            id="codigo"
                            name="codigo"
                            inputmode="numeric"
                            pattern="[0-9]{6}"
                            maxlength="6"
                            minlength="6"
                            placeholder="000000"
                            required
                            autofocus
                        >
                    </div>
                    <button type="submit" class="btn btn-primary w-100 btn-lg">Verificar y continuar</button>
                </form>

                <p class="text-center mt-3 mb-0">
                    <a href="login.php?cancel=1" class="small text-muted">Volver al inicio de sesion</a>
                </p>
            </div>
        </div>
    </main>
</body>
</html>
