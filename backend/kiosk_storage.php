<?php

require_once __DIR__ . '/session.php';

function normalizeDeviceIdentifier(?string $identifier): ?string
{
    $identifier = trim((string) $identifier);
    if ($identifier === '' || !preg_match('/^[A-Za-z0-9_-]{8,128}$/', $identifier)) {
        return null;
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

function clearKioskSession(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
