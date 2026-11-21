<?php

require_once __DIR__ . '/session.php';

function getKioskDataDirectory(): string
{
    $directory = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.kiosk-data';
    if (!is_dir($directory)) {
        if (!mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('No se pudo crear el directorio privado del kiosco.');
        }
    }

    $htaccess = $directory . DIRECTORY_SEPARATOR . '.htaccess';
    if (!is_file($htaccess)) {
        if (file_put_contents($htaccess, "Require all denied\n", LOCK_EX) === false) {
            throw new RuntimeException('No se pudo proteger el directorio privado del kiosco.');
        }
    }

    return $directory;
}

function getPersistedDeviceIdentifier(): string
{
    $file = getKioskDataDirectory() . DIRECTORY_SEPARATOR . 'device_id';
    if (is_file($file)) {
        $identifier = trim((string) file_get_contents($file));
        if ($identifier !== '') {
            return $identifier;
        }
    }

    $identifier = bin2hex(random_bytes(16));
    if (file_put_contents($file, $identifier, LOCK_EX) === false) {
        throw new RuntimeException('No se pudo guardar el identificador de este kiosco.');
    }
    return $identifier;
}

function getKioskStoredAttendanceMetadata(array $session): ?array
{
    $deviceIdentifier = $session['device_identifier'] ?? null;
    if (!is_string($deviceIdentifier) || trim($deviceIdentifier) === '') {
        return null;
    }

    $metadata = ['device_identifier' => $deviceIdentifier];
    $latitude = $session['latitude'] ?? null;
    $longitude = $session['longitude'] ?? null;

    if ($latitude !== null && $longitude !== null) {
        $latitude = (float) $latitude;
        $longitude = (float) $longitude;
        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            return null;
        }
        $metadata['latitude'] = $latitude;
        $metadata['longitude'] = $longitude;
    }

    return $metadata;
}

function saveKioskSession(array $session): void
{
    $file = getKioskDataDirectory() . DIRECTORY_SEPARATOR . 'kiosk_session.json';
    if (file_put_contents($file, json_encode($session, JSON_UNESCAPED_SLASHES), LOCK_EX) === false) {
        throw new RuntimeException('No se pudo guardar la sesión persistente del kiosco.');
    }
}

function clearKioskSession(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $file = getKioskDataDirectory() . DIRECTORY_SEPARATOR . 'kiosk_session.json';
    if (is_file($file)) {
        if (!unlink($file)) {
            throw new RuntimeException('No se pudo borrar el archivo de sesión del kiosco.');
        }
    }

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    if (!session_destroy()) {
        throw new RuntimeException('No se pudo cerrar la sesión PHP del kiosco.');
    }
}
