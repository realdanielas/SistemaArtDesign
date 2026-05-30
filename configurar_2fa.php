<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/tfa_helper.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$userId = getUserId();
$error = '';
$success = '';
$secret = '';
$otpauthUrl = '';
$qrImageUrl = '';
$correo = '';
$yaActivo = false;

try {
    $sql = 'SELECT correo, google2fa_secret, google2fa_enabled FROM usuarios WHERE id = ? LIMIT 1';
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        http_response_code(404);
        exit('Usuario no encontrado.');
    }

    $correo = (string) $row['correo'];
    $yaActivo = (int) ($row['google2fa_enabled'] ?? 0) === 1;
    $secret = trim((string) ($row['google2fa_secret'] ?? ''));

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$yaActivo) {
        $codigo = trim((string) ($_POST['codigo'] ?? ''));

        if ($secret === '') {
            $error = 'No hay secreto 2FA generado. Recarga la pagina.';
        } elseif ($codigo === '') {
            $error = 'Ingresa el codigo de 6 digitos de tu aplicacion.';
        } elseif (!verifyTotpCode($secret, $codigo)) {
            $error = 'Codigo incorrecto. Verifica la hora de tu dispositivo e intenta de nuevo.';
        } else {
            $sqlActivar = 'UPDATE usuarios SET google2fa_secret = ?, google2fa_enabled = 1 WHERE id = ?';
            $stmtActivar = $conn->prepare($sqlActivar);
            $stmtActivar->bind_param('si', $secret, $userId);
            $stmtActivar->execute();
            $stmtActivar->close();

            $yaActivo = true;
            $success = 'Autenticacion en dos pasos activada correctamente.';
        }
    }

    if (!$yaActivo) {
        if ($secret === '') {
            $secret = generateTfaSecret(16);
            $sqlGuardar = 'UPDATE usuarios SET google2fa_secret = ?, google2fa_enabled = 0 WHERE id = ?';
            $stmtGuardar = $conn->prepare($sqlGuardar);
            $stmtGuardar->bind_param('si', $secret, $userId);
            $stmtGuardar->execute();
            $stmtGuardar->close();
        }

        $otpauthUrl = buildGoogleAuthenticatorOtpauthUrl($correo, $secret, 'ArtDesign');
        $qrImageUrl = buildQrCodeImageUrl($otpauthUrl, 200);
    }
} catch (Throwable $e) {
    $error = 'No se pudo procesar la configuracion 2FA.';
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SistemaArtDesign | Configurar 2FA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/login.css" rel="stylesheet">
</head>
<body>
    <main class="login-wrapper">
        <div class="card login-card" style="max-width: 480px;">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <h1 class="h4 mb-2 fw-bold">Configurar 2FA</h1>
                    <p class="text-muted mb-0">Protege tu cuenta con Google Authenticator.</p>
                </div>

                <?php if ($error !== ''): ?>
                <div class="alert alert-danger py-2"><?= e($error); ?></div>
                <?php endif; ?>

                <?php if ($success !== ''): ?>
                <div class="alert alert-success py-2"><?= e($success); ?></div>
                <?php endif; ?>

                <?php if ($yaActivo): ?>
                <div class="alert alert-success">
                    La autenticacion en dos pasos ya esta <strong>activa</strong> en tu cuenta.
                </div>
                <a href="dashboard.php" class="btn btn-primary w-100">Volver al dashboard</a>
                <?php else: ?>
                <p class="small text-muted">1. Escanea el codigo QR con Google Authenticator.</p>
                <p class="small text-muted">2. Ingresa el codigo de 6 digitos para confirmar.</p>

                <div class="text-center my-3">
                    <img
                        src="<?= e($qrImageUrl); ?>"
                        alt="Codigo QR 2FA"
                        width="200"
                        height="200"
                        class="border rounded"
                    >
                </div>

                <p class="small text-center text-muted mb-3">
                    Clave manual: <code><?= e($secret); ?></code>
                </p>

                <form method="post" action="configurar_2fa.php" autocomplete="off">
                    <div class="mb-3">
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
                        >
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Activar 2FA</button>
                </form>
                <?php endif; ?>

                <p class="text-center mt-3 mb-0">
                    <a href="dashboard.php" class="small text-muted">Volver al dashboard</a>
                </p>
            </div>
        </div>
    </main>
</body>
</html>
