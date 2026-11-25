<?php require __DIR__ . "/../backend/auth.php"; ?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, maximum-scale=1">
    <title>Control de Asistencia</title>
    <meta name="theme-color" content="#0a0f1f">
    <meta name="description" content="Sistema de control de asistencia con reconocimiento facial">
    <link rel="manifest" href="../manifest.json">
    <link rel="icon" href="../public/icon-192.png">
    <link rel="apple-touch-icon" href="../public/icon-192.png">
    <link rel="stylesheet" href="./../styles/global.css">
    <link rel="stylesheet" href="./../styles/layout.css">
    <link rel="stylesheet" href="./../styles/clock.css">
    <link rel="stylesheet" href="./../styles/panel.css">
    <link rel="stylesheet" href="./../styles/camera.css?v=<?= filemtime(__DIR__ . '/../styles/camera.css') ?>">
    <link rel="stylesheet" href="./../styles/response.css">
    <link rel="stylesheet" href="./../styles/modal.css">
    <link rel="stylesheet" href="./../styles/button.css">
    <link rel="icon" href="../public/favicon.svg">
</head>

<body>

    <main class="stage">
        <section class="panel" aria-label="Captura facial">
            <div class="panel-view cam-view" id="camView">
                <div class="cam-placeholder" id="camPlaceholder" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="#8992b8" stroke-width="1.4">
                        <path d="M4 8a2 2 0 0 1 2-2h1.2l.9-1.4A1.6 1.6 0 0 1 9.5 4h5a1.6 1.6 0 0 1 1.4.6l.9 1.4H18a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8Z" />
                        <circle cx="12" cy="13" r="3.4" />
                    </svg>
                </div>
                <video id="video" playsinline autoplay muted></video>
                <canvas class="overlay" id="overlay"></canvas>
                <span class="cam-status" id="camStatus"><span class="dot" id="camDot"></span><span id="camStatusText">Buscando rostro…</span></span>
                <div class="cam-flash" id="flash"></div>

                <div class="result-card" id="resultCard" role="status" aria-live="polite">
                    <img id="resultPhoto" alt="Foto capturada">
                    <strong id="resultTitle">Asistencia registrada</strong>
                    <p id="resultTime"></p>
                </div>
            </div>
            <div class="employee-code-result" id="employeeCodeResult" role="status" aria-live="polite">
                <small>Código del empleado</small>
                <output id="employeeCodeValue"></output>
            </div>
            <button class="start-btn" id="startBtn" type="button">Presiona para iniciar</button>
        </section>

        <section class="clock-panel" aria-label="Fecha y hora actual">
            <?php include 'components/response.php'; ?>
            <div class="clock-time" id="clockTime" aria-live="off">--:-- --</div>
            <div class="clock-date" id="clockDate"></div>
        </section>

    </main>

    <div id="liveRegion" class="sr-only" role="status" aria-live="polite"></div>

    <?php $active = 'cam';
    include 'components/buttons.php'; ?>

    <script src="./../scripts/face.js?v=<?= filemtime(__DIR__ . '/../scripts/face.js') ?>"></script>
    <script src="./../scripts/clock.js"></script>
    <script src="./../scripts/response.js"></script>
    <script src="../scripts/pwa/register.js"></script>
    <script src="../scripts/kiosk-session.js"></script>
</body>

</html>