<?php
require_once __DIR__ . '/backend/session.php';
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
        <p class="auth-subtitle">Ingresa el PIN de acceso generado en el panel</p>
        <?php if ($error): ?>
            <div class="auth-error" role="alert">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <div class="auth-field">
            <label for="pin">PIN de acceso</label>
            <input id="pin" name="pin" type="text" placeholder="00000000" inputmode="numeric"
                pattern="[0-9]{8}" maxlength="8" autocomplete="one-time-code" required>
        </div>

        <input type="hidden" name="device_identifier" id="device_identifier">
        <input type="hidden" name="latitude" id="latitude">
        <input type="hidden" name="longitude" id="longitude">

        <input type="submit" value="Entrar">
    </form>
    <script src="/scripts/kiosk-login.js?v=<?= filemtime(__DIR__ . '/scripts/kiosk-login.js') ?>"></script>
    <script src="/scripts/pwa/register.js"></script>
</body>

</html>