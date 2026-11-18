<?php require __DIR__ . "/../backend/auth.php"; ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Marcación por QR</title>
    <link rel="stylesheet" href="./../styles/global.css">
    <link rel="stylesheet" href="./../styles/layout.css">
    <link rel="stylesheet" href="./../styles/clock.css">
    <link rel="stylesheet" href="./../styles/panel.css">
    <link rel="stylesheet" href="./../styles/qr.css">
    <link rel="stylesheet" href="./../styles/response.css">
    <link rel="stylesheet" href="./../styles/modal.css">
    <link rel="stylesheet" href="./../styles/button.css">
    <link rel="icon" href="../public/favicon.svg">
</head>
<body>

    <main class="stage">
        <?php include 'components/exit-button.php'; ?>
        <section class="panel qr-panel" aria-label="Lector de código QR">
            <div class="panel-view qr-view">
                <div class="qr-placeholder" id="placeholder" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="#8992b8" stroke-width="1.4" stroke-linejoin="round">
                        <path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3z"/>
                        <path d="M14 14h3v3h-3zM20 14v3M14 20h3M20 20h1"/>
                    </svg>
                </div>
                <video id="video" playsinline muted></video>
                <div class="qr-frame" id="frame"></div>
                <span class="qr-status" id="status" hidden>Apunta al código QR…</span>
            </div>

            <button class="start-btn qr-btn" id="toggleBtn" type="button">Iniciar escáner</button>

            <div class="qr-result" id="result" role="status" aria-live="polite">
                <small>Código del empleado</small>
                <output id="resultText"></output>
            </div>
        </section>

        <section class="clock-panel" aria-label="Fecha y hora actual">
            <?php include 'components/response.php'; ?>
            <div class="clock-time" id="clockTime" aria-live="off">--:-- --</div>
            <div class="clock-date" id="clockDate">&nbsp;</div>
        </section>

    </main>

    <canvas id="canvas"></canvas>

    <?php $active = 'qr'; include 'components/buttons.php'; ?>

    <script src="./../scripts/vendor/jsQR.js"></script>
    <script src="./../scripts/attendance-metadata.js?v=<?= filemtime(__DIR__ . '/../scripts/attendance-metadata.js') ?>"></script>
    <script src="./../scripts/qr.js"></script>
    <script src="./../scripts/clock.js"></script>
    <script src="./../scripts/response.js"></script>
    <script src="../scripts/pwa/register.js"></script>
</body>
</html>