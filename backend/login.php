<?php
    require_once __DIR__ . '/session.php';
    require_once __DIR__ . '/config.php';
    require_once __DIR__ . '/api.php';
    require_once __DIR__ . '/kiosk_storage.php';

    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        header("Location: ../index.php");
        exit;
    }

    $token = trim($_POST["token"] ?? "");
    $latitude = $_POST["latitude"] ?? null;
    $longitude = $_POST["longitude"] ?? null;

    if ($token === "") {
        $_SESSION["error"] = "Ingresa el token del kiosco";
        header("Location: ../index.php");
        exit;
    }

    $latitude = $latitude !== null && $latitude !== '' ? (float) $latitude : null;
    $longitude = $longitude !== null && $longitude !== '' ? (float) $longitude : null;
    $deviceIdentifier = getPersistedDeviceIdentifier();

    $result = callKioskApi('POST', '/kiosk/connect', [
        'device_identifier' => $deviceIdentifier,
        'latitude' => $latitude,
        'longitude' => $longitude,
    ], $token);

    if (!$result['connected']) {
        $_SESSION["error"] = "No se pudo conectar con el servidor";
        header("Location: ../index.php");
        exit;
    }

    $httpCode = $result['http_code'];
    if ($httpCode >= 200 && $httpCode < 300) {
        session_regenerate_id(true);
        $kiosk = $result['body']['data'] ?? null;
        $_SESSION["token"] = $token;
        $_SESSION["device_identifier"] = $deviceIdentifier;
        $_SESSION["latitude"] = $latitude;
        $_SESSION["longitude"] = $longitude;
        $_SESSION["kiosk"] = $kiosk;

        saveKioskSession([
            'token' => $token,
            'device_identifier' => $deviceIdentifier,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'kiosk' => $kiosk,
        ]);
        header("Location: ../kiosco/kiosco.php");
        exit;
    }
    if ($httpCode === 401) {
        $_SESSION["error"] = "Token inválido o revocado";
    } elseif ($httpCode === 409) {
        $_SESSION["error"] = "Este token ya está en uso en otro equipo; pide al administrador que desconecte el kiosco o regenere el token";
    } elseif ($httpCode === 422) {
        $_SESSION["error"] = "Datos de conexión inválidos";
    } elseif ($httpCode === 403) {
        $_SESSION["error"] = "El token no pertenece a un kiosco";
    } else {
        $_SESSION["error"] = "No se pudo iniciar sesión";
    }
    header("Location: ../index.php");
    exit;