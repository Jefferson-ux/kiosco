<?php

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/api.php';
require_once __DIR__ . '/kiosk_storage.php';

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

if (empty($_SESSION['token'])) {
    clearKioskSession();
    http_response_code(401);
    echo json_encode(['success' => false, 'session_revoked' => true]);
    exit;
}

$result = callKioskApi('GET', '/kiosk/info', [], $_SESSION['token']);

if (!$result['connected']) {
    http_response_code(502);
    echo json_encode(['success' => false, 'session_revoked' => false]);
    exit;
}

if ($result['http_code'] === 401 || $result['http_code'] === 409) {
    clearKioskSession();
    session_start();
    $_SESSION['error'] = 'Este kiosco fue desconectado. Ingresa un token nuevo';
    http_response_code($result['http_code']);
    echo json_encode(['success' => false, 'session_revoked' => true]);
    exit;
}

if ($result['http_code'] === 200) {
    $kiosk = $result['body']['data'] ?? null;
    $_SESSION['kiosk'] = $kiosk;
    saveKioskSession([
        'token' => $_SESSION['token'],
        'device_identifier' => $_SESSION['device_identifier'] ?? null,
        'latitude' => $_SESSION['latitude'] ?? null,
        'longitude' => $_SESSION['longitude'] ?? null,
        'kiosk' => $kiosk,
    ]);
    echo json_encode(['success' => true, 'session_revoked' => false, 'data' => $kiosk]);
    exit;
}

http_response_code($result['http_code']);
echo json_encode(['success' => false, 'session_revoked' => false]);
