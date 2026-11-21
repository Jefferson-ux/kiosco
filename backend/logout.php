<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/api.php';
require_once __DIR__ . '/kiosk_storage.php';

$returnTo = '../index.php';
$referer = $_SERVER['HTTP_REFERER'] ?? '';
$refererParts = parse_url($referer);
$hostParts = parse_url('//' . ($_SERVER['HTTP_HOST'] ?? ''));

if (
    is_array($refererParts)
    && is_array($hostParts)
    && isset($refererParts['host'], $refererParts['path'], $hostParts['host'])
    && strcasecmp($refererParts['host'], $hostParts['host']) === 0
    && ($refererParts['port'] ?? null) === ($hostParts['port'] ?? null)
    && str_starts_with($refererParts['path'], '/')
    && !str_starts_with($refererParts['path'], '//')
    && !preg_match('/[\r\n]/', $referer)
) {
    $returnTo = $refererParts['path'];
    if (isset($refererParts['query'])) {
        $returnTo .= '?' . $refererParts['query'];
    }
} else {
    $returnToCandidate = $_POST['return_to'] ?? '';
    $returnToParts = is_string($returnToCandidate) ? parse_url($returnToCandidate) : false;
    if (
        is_array($returnToParts)
        && isset($returnToParts['path'])
        && str_starts_with($returnToParts['path'], '/')
        && !str_starts_with($returnToParts['path'], '//')
        && !isset($returnToParts['scheme'], $returnToParts['host'], $returnToParts['user'], $returnToParts['pass'])
        && !preg_match('/[\r\n]/', $returnToCandidate)
    ) {
        $returnTo = $returnToParts['path'];
        if (isset($returnToParts['query'])) {
            $returnTo .= '?' . $returnToParts['query'];
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: " . $returnTo);
    exit;
}

$token = $_SESSION["token"] ?? null;

if ($token) {
    $result = callKioskApi('POST', '/kiosk/disconnect', [], $token);

    if (!$result['connected']) {
        $_SESSION["error"] = "No se pudo conectar con el servidor";
        header("Location: " . $returnTo);
        exit;
    }
    $httpCode = $result['http_code'];
    $ok = ($httpCode >= 200 && $httpCode < 300) || $httpCode === 401;
    if (!$ok) {
        $_SESSION["error"] = "No se pudo cerrar la sesión en el servidor (HTTP $httpCode)";
        header("Location: " . $returnTo);
        exit;
    }
}

clearKioskSession();

header("Location: ../index.php");
exit;