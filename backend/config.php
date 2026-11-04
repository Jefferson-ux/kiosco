<?php

$env = parse_ini_file(__DIR__ . '/../.env', false, INI_SCANNER_RAW) ?: [];

$apiBaseUrl = trim($env['API_BASE_URL'] ?? '');
if ($apiBaseUrl === '') {
    $apiBaseUrl = 'http://127.0.0.1:8000/api/v1';
}

define('API_BASE_URL', rtrim($apiBaseUrl, '/'));