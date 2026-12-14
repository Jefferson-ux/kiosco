<?php
    require_once __DIR__ . '/session.php';
    require_once __DIR__ . '/config.php';
    require_once __DIR__ . '/api.php';
    require_once __DIR__ . '/kiosk_storage.php';

    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        header("Location: ../index.php");
        exit;
    }

    $pin = trim($_POST["pin"] ?? "");
    $latitude = $_POST["latitude"] ?? null;
    $longitude = $_POST["longitude"] ?? null;

    if (!preg_match('/^\d{8}$/', $pin)) {
        $_SESSION["error"] = "Ingresa el PIN de 8 dígitos generado en el panel";
        header("Location: ../index.php");
        exit;
    }

    $latitude = $latitude !== null && $latitude !== '' ? (float) $latitude : null;
    $longitude = $longitude !== null && $longitude !== '' ? (float) $longitude : null;
    $deviceIdentifier = normalizeDeviceIdentifier($_POST["device_identifier"] ?? null)
        ?? bin2hex(random_bytes(16));

    // El PIN se canjea por un token; el token nunca se muestra en el panel.
    $result = callKioskApi('POST', '/kiosk/pair', [
        'pin' => $pin,
        'device_identifier' => $deviceIdentifier,
        'latitude' => $latitude,
        'longitude' => $longitude,
    ]);

    if (!$result['connected']) {
        $_SESSION["error"] = "No se pudo conectar con el servidor";
        header("Location: ../index.php");
        exit;
    }

    $httpCode = $result['http_code'];
    if ($httpCode >= 200 && $httpCode < 300) {
        $token = $result['body']['data']['token'] ?? null;
        $kiosk = $result['body']['data']['device'] ?? null;

        if (!is_string($token) || $token === '') {
            $_SESSION["error"] = "El servidor no devolvió un token válido";
            header("Location: ../index.php");
            exit;
        }

        session_regenerate_id(true);
        $_SESSION["token"] = $token;
        $_SESSION["device_identifier"] = $deviceIdentifier;
        $_SESSION["latitude"] = $latitude;
        $_SESSION["longitude"] = $longitude;
        $_SESSION["kiosk"] = $kiosk;

        header("Location: ../kiosco/kiosco.php");
        exit;
    }
    if ($httpCode === 422) {
        $_SESSION["error"] = "PIN inválido o expirado. Pide uno nuevo al administrador";
    } elseif ($httpCode === 409) {
        $_SESSION["error"] = "Este kiosco ya está conectado con otro equipo; pide al administrador que reinicie el acceso";
    } elseif ($httpCode === 429) {
        $_SESSION["error"] = "Demasiados intentos. Espera un minuto e inténtalo de nuevo";
    } else {
        $_SESSION["error"] = "No se pudo iniciar sesión";
    }
    header("Location: ../index.php");
    exit;
