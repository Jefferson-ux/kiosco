<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/api.php';
require_once __DIR__ . '/kiosk_storage.php';

header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["success" => false, "message" => "Método no permitido"]);
    exit;
}

if (empty($_SESSION["token"])) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "No autorizado. Token no encontrado en sesión."]);
    exit;
}

$token = $_SESSION["token"];
session_write_close();

$input = json_decode(file_get_contents('php://input'), true);

if (json_last_error() !== JSON_ERROR_NONE || !is_array($input)) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "JSON inválido"]);
    exit;
}

$descriptor = $input['face_descriptor'] ?? null;
$request_id = $input['request_id'] ?? null;
$attendance_metadata = getKioskStoredAttendanceMetadata($_SESSION);

if (!is_string($request_id) || trim($request_id) === '' ||
    !is_array($descriptor) || count($descriptor) !== 128 ||
    $attendance_metadata === null) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Parámetros incompletos o descriptor inválido"]);
    exit;
}

foreach ($descriptor as $value) {
    if (!is_numeric($value) || !is_finite((float) $value)) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Parámetros incompletos o descriptor inválido"]);
        exit;
    }
}

$data = [
    "face_descriptor" => $descriptor,
    "request_id"      => $request_id,
] + $attendance_metadata;

$result = callKioskApi('POST', '/attendance/mark-by-face', $data, $token);
if (!$result['connected']) {
    http_response_code(502);
    echo json_encode(["success" => false, "message" => "Error de conexión con el servidor de la API"]);
    exit;
}

if ($result['http_code'] === 401) {
    clearKioskSession();
    session_start();
    $_SESSION['error'] = 'Este kiosco fue desconectado. Ingresa un token nuevo';
}

$apiResponse = $result['body'];
if (!is_array($apiResponse)) {
    http_response_code(502);
    echo json_encode(["success" => false, "message" => "Respuesta inválida del servidor de la API"]);
    exit;
}

http_response_code($result['http_code']);
if ($result['http_code'] === 401) {
    $apiResponse['session_revoked'] = true;
}
echo json_encode($apiResponse);