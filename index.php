<?php
require_once __DIR__ . '/backend/session.php';
if (
    is_string($_SESSION['token'] ?? null)
    && str_starts_with($_SESSION['token'], 'kiosk_')
    && is_string($_SESSION['device_identifier'] ?? null)
    && $_SESSION['device_identifier'] !== ''
) {
    header('Location: kiosco/kiosco.php');
    exit;
}
$error = $_SESSION["error"] ?? null;
unset($_SESSION["error"]); // se borra para que salga solo una vez
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión</title>
    <link rel="stylesheet" href="styles/global.css">
    <link rel="stylesheet" href="styles/auth.css">
    <link rel="stylesheet" href="styles/kiosk-location.css">
    <link rel="icon" href="./public/favicon.svg">
    <link rel="manifest" href="/manifest.json">
</head>

<body class="auth-page">
    <form class="auth-form" action="backend/login.php" method="POST">
        <h1>Conectar kiosco</h1>
        <p class="auth-subtitle">Ingresa el token generado en el panel</p>
        <?php if ($error): ?>
            <div class="auth-error" role="alert">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <div class="auth-field">
            <label for="token">Token del kiosco</label>
            <input id="token" name="token" type="password" placeholder="token" autocomplete="off" required>
        </div>

        <input type="hidden" name="latitude" id="latitude">
        <input type="hidden" name="longitude" id="longitude">

        <input type="submit" value="Entrar">
    </form>
    <script src="/scripts/kiosk-login.js?v=<?= filemtime(__DIR__ . '/scripts/kiosk-login.js') ?>"></script>
    <script src="/scripts/pwa/register.js"></script>
</body>

</html>