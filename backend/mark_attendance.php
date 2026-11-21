<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/api.php';
require_once __DIR__ . '/kiosk_storage.php';

// Configurar cabeceras para aceptar y devolver JSON
header("Content-Type: application/json; charset=UTF-8");

// Validar que el método sea POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["success" => false, "message" => "Método no permitido"]);
    exit;
}

// Verificar que el token exista en la sesión
if (!isset($_SESSION["token"]) || empty($_SESSION["token"])) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "No autorizado. Token no encontrado en sesión."]);
    exit;
}

$token = $_SESSION["token"];
session_write_close();

// Obtener el cuerpo de la petición enviada por JavaScript
$inputJSON = file_get_contents('php://input');
$input = json_decode($inputJSON, true);

if (json_last_error() !== JSON_ERROR_NONE || !is_array($input)) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "JSON inválido"]);
    exit;
}

$employee_code = $input['employee_code'] ?? null;
$type = $input['type'] ?? null;
$request_id = $input['request_id'] ?? null;
$attendance_metadata = getKioskStoredAttendanceMetadata($_SESSION);

// Validar parámetros requeridos
if (!is_string($employee_code) || trim($employee_code) === '' ||
    !is_string($request_id) || trim($request_id) === '' ||
    ($type !== null && (!is_string($type) || trim($type) === '')) ||
    $attendance_metadata === null) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Parámetros incompletos"]);
    exit;
}

// Preparar los datos a enviar a la API
$data = [
    "employee_code" => $employee_code,
    "type" => $type,
    "request_id" => $request_id,
] + $attendance_metadata;

$result = callKioskApi('POST', '/attendance/mark', $data, $token);

// Manejar errores de conexión cURL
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

// Retornar el código de estado y la respuesta obtenida de la API al cliente JavaScript
http_response_code($result['http_code']);
if ($result['http_code'] === 401) {
    $apiResponse['session_revoked'] = true;
}
echo json_encode($apiResponse);