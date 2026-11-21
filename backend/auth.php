<?php
    require_once __DIR__ . '/session.php';
    require_once __DIR__ . '/kiosk_storage.php';

    if (
        !is_string($_SESSION['token'] ?? null)
        || !str_starts_with($_SESSION['token'], 'kiosk_')
        || !is_string($_SESSION['device_identifier'] ?? null)
        || $_SESSION['device_identifier'] === ''
    ) {
        clearKioskSession();
        header('Location: ../index.php');
        exit;
    }

?>