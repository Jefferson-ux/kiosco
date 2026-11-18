<?php require __DIR__ . "/../backend/auth.php"; ?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Marcación de Asistencia</title>
    <link rel="stylesheet" href="./../styles/global.css">
    <link rel="stylesheet" href="./../styles/layout.css">
    <link rel="stylesheet" href="./../styles/clock.css">
    <link rel="stylesheet" href="./../styles/panel.css">
    <link rel="stylesheet" href="./../styles/form.css">
    <link rel="stylesheet" href="./../styles/response.css">
    <link rel="stylesheet" href="./../styles/modal.css">
    <link rel="stylesheet" href="./../styles/button.css">
    <link rel="icon" href="../public/favicon.svg">
</head>

<body>

    <main class="stage">
        <?php include 'components/exit-button.php'; ?>
        <form id="formulario" class="panel" autocomplete="off">
            <div class="panel-view form-view">
                <div class="form-head">
                    <h2>Ingresa tu código</h2>
                    <p>Escribe tu código de empleado para registrar tu asistencia.</p>
                </div>
                <div class="field">
                    <label for="employee_code_input">Código de empleado</label>
                    <input id="employee_code_input" type="text" placeholder="EMP-00000"
                        inputmode="text" autofocus required>
                </div>
            </div>
            <button type="button" id="submitBtn" class="start-btn">Registrar</button>
        </form>

        <section class="clock-panel" aria-label="Fecha y hora actual">
            <?php include 'components/response.php'; ?>
            <div class="clock-time" id="clockTime">--:--</div>
            <div class="clock-date" id="clockDate">&nbsp;</div>
        </section>

    </main>

    <dialog id="confirm-modal" class="modal">
        <form method="dialog">
            <h2>¿Está seguro de marcar?</h2>
            <p>Aún no ha terminado su tiempo. Si marca, la salida quedará como incompleta.</p>
            <div class="modal_actions">
                <button value="no" class="modal_btn modal_btn--no">No</button>
                <button value="yes" class="modal_btn modal_btn--yes">Sí, marcar</button>
            </div>
        </form>
    </dialog>

    <?php $active = 'form';
    include 'components/buttons.php'; ?>

    <script src="./../scripts/attendance-metadata.js?v=<?= filemtime(__DIR__ . '/../scripts/attendance-metadata.js') ?>"></script>
    <script src="./../scripts/mark.js"></script>
    <script src="./../scripts/clock.js"></script>
    <script src="./../scripts/response.js"></script>
    <script src="../scripts/pwa/register.js"></script>
</body>

</html>