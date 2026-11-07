<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/config.php';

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
    $ch = curl_init(API_BASE_URL . '/logout');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Accept: application/json',
        'Authorization: Bearer ' . $token,
    ]);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);

    $response = curl_exec($ch);
    $curlFail = curl_errno($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($curlFail || $response === false) {
        $_SESSION["error"] = "No se pudo conectar con el servidor";
        header("Location: " . $returnTo);
        exit;
    }

    // 2xx = revocado, 401 = el token ya no existía. Otro código es un fallo real
    $ok = ($httpCode >= 200 && $httpCode < 300) || $httpCode === 401;
    if (!$ok) {
        $_SESSION["error"] = "No se pudo cerrar la sesión en el servidor (HTTP $httpCode)";
        header("Location: " . $returnTo);
        exit;
    }
}

// Cerrar la sesión local
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

header("Location: ../index.php");
exit;