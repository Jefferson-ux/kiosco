<?php

require_once __DIR__ . '/config.php';

function callKioskApi(string $method, string $path, array $body = [], ?string $token = null): array
{
    $url = API_BASE_URL . $path;
    $ch = curl_init($url);

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array_filter([
        'Accept: application/json',
        'Content-Type: application/json',
        $token !== null ? 'Authorization: Bearer ' . $token : null,
    ]));

    if ($method !== 'GET') {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }

    $response = curl_exec($ch);
    $curlError = curl_errno($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($curlError || $response === false) {
        return ['connected' => false, 'http_code' => null, 'body' => null, 'raw_body' => null];
    }

    $decoded = json_decode($response, true);
    if (!is_array($decoded)) {
        return ['connected' => true, 'http_code' => $httpCode, 'body' => null, 'raw_body' => $response];
    }

    return ['connected' => true, 'http_code' => $httpCode, 'body' => $decoded, 'raw_body' => $response];
}
