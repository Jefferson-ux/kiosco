<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/attendance_metadata.php';

session_start();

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
$attendance_metadata = getKioskAttendanceMetadata($input);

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

$external_api_url = API_BASE_URL . '/attendance/mark-by-face';

$data = [
    "face_descriptor" => $descriptor,
    "request_id"      => $request_id,
] + $attendance_metadata;

$ch = curl_init($external_api_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "Accept: application/json",
    "Authorization: Bearer " . $token,
]);

$response   = curl_exec($ch);
$http_code  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curl_error = curl_errno($ch);
curl_close($ch);

if ($curl_error || $response === false) {
    http_response_code(502);
    echo json_encode(["success" => false, "message" => "Error de conexión con el servidor de la API"]);
    exit;
}

$apiResponse = json_decode($response);
if (json_last_error() !== JSON_ERROR_NONE || !is_object($apiResponse)) {
    http_response_code(502);
    echo json_encode(["success" => false, "message" => "Respuesta inválida del servidor de la API"]);
    exit;
}

http_response_code($http_code);
echo $response;