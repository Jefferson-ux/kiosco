<?php
    require_once __DIR__ . '/session.php';
    require_once __DIR__ . '/config.php';

    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        header("Location: ../index.php");
        exit;
    }

    $email    = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {
        $_SESSION["error"] = "Completa todos los campos";
        header("Location: ../index.php");
        exit;
    }

    // 1. Inicializar cURL
    $url = API_BASE_URL . '/login';

    $ch = curl_init($url);

    $body = json_encode([
        "email"    => $email,
        "password" => $password
    ]);

    // 2. Configurar opciones
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Accept: application/json'
    ]);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);

    // 3. Ejecutar la petición y obtener la respuesta
    $response = curl_exec($ch);
    $curlFail = curl_errno($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($curlFail || $response === false) {
        $_SESSION["error"] = "No se pudo conectar con el servidor";
        header("Location: ../index.php");
        exit;
    }

    // 4. Convertir JSON a objeto de PHP
    $data = json_decode($response);

    if (json_last_error() !== JSON_ERROR_NONE || !is_object($data)) {
        $_SESSION["error"] = "Respuesta inválida del servidor";
        header("Location: ../index.php");
        exit;
    }

    if ($httpCode >= 200 && $httpCode < 300 && !empty($data->success) && !empty($data->token)) {
        session_regenerate_id(true);
        $_SESSION["token"] = $data->token;
        $_SESSION["user"]  = $data->user;
        header("Location: ../kiosco/kiosco.php");
        exit;
    }

    if ($httpCode === 401 || $httpCode === 422) {
        $_SESSION["error"] = "Correo o contraseña incorrectos";
    } else {
        $_SESSION["error"] = "No se pudo iniciar sesión. Inténtalo de nuevo";
    }
    header("Location: ../index.php");
    exit;