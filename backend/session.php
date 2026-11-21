<?php

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

$sessionFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.kiosk-data' . DIRECTORY_SEPARATOR . 'kiosk_session.json';
if (empty($_SESSION['token']) && is_file($sessionFile)) {
    $stored = json_decode((string) file_get_contents($sessionFile), true);
    if (is_array($stored) && !empty($stored['token'])) {
        $_SESSION['token'] = $stored['token'];
        foreach (['device_identifier', 'latitude', 'longitude', 'kiosk'] as $key) {
            if (array_key_exists($key, $stored)) {
                $_SESSION[$key] = $stored[$key];
            }
        }
    }
}

header("Content-Security-Policy-Report-Only: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; object-src 'none'; base-uri 'self'");