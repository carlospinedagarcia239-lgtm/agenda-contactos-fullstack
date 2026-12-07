
<?php

require_once __DIR__ . "/../config/cors.php";

header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . "/../config/database.php";

// Responder siempre en formato JSON
function responder($codigo, $respuesta)
{
    http_response_code($codigo);

    echo json_encode(
        $respuesta,
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

// Solo se permite POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    responder(405, [
        "success" => false,
        "message" => "Método no permitido."
    ]);
}

// Recibir información del formulario
$nombreUsuario = trim($_POST["nombre_de_usuario"] ?? "");
$password = $_POST["password"] ?? "";

// Validar campos obligatorios
if ($nombreUsuario === "" || $password === "") {
    responder(400, [
        "success" => false,
        "message" => "El usuario y la contraseña son obligatorios."
    ]);
}

// Validar longitud del nombre de usuario
if (mb_strlen($nombreUsuario, "UTF-8") > 50) {
    responder(400, [
        "success" => false,
        "message" => "El nombre de usuario no puede superar 50 caracteres."
    ]);
}

// Comprobar si el usuario ya existe
$consulta = $pdo->prepare(
    "SELECT id FROM usuarios WHERE nombre_de_usuario = :usuario LIMIT 1"
);

$consulta->execute([
    ":usuario" => $nombreUsuario
]);

if ($consulta->fetch()) {
    responder(409, [
        "success" => false,
        "message" => "El nombre de usuario ya está registrado."
    ]);
}

// Proteger contraseña
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

// Fotografía opcional
$fotoUrl = null;
$rutaArchivo = null;

if (isset($_FILES["foto"]) &&
    $_FILES["foto"]["error"] !== UPLOAD_ERR_NO_FILE) {

    $archivo = $_FILES["foto"];

    if ($archivo["error"] !== UPLOAD_ERR_OK) {
        responder(400, [
            "success" => false,
            "message" => "Error al recibir la fotografía."
        ]);
    }

    if ($archivo["size"] > 5 * 1024 * 1024) {
        responder(400, [
            "success" => false,
            "message" => "La fotografía supera el límite de 5 MB."
        ]);
    }

    // Validar el tipo MIME real
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($archivo["tmp_name"]);

    $formatos = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/webp" => "webp"
    ];

    if (!isset($formatos[$mime]) ||
        getimagesize($archivo["tmp_name"]) === false) {

        responder(400, [
            "success" => false,
            "message" => "Formato de imagen no permitido."
        ]);
    }

    // Generar nombre único
    $nombreArchivo = bin2hex(random_bytes(16))
        . "." . $formatos[$mime];

    $directorio = __DIR__ . "/../uploads/usuarios/";

    if (!is_dir($directorio) || !is_writable($directorio)) {
        responder(500, [
            "success" => false,
            "message" => "No está disponible el directorio de imágenes."
        ]);
    }

    $rutaArchivo = $directorio . $nombreArchivo;

    if (!move_uploaded_file(
        $archivo["tmp_name"],
        $rutaArchivo
    )) {
        responder(500, [
            "success" => false,
            "message" => "No fue posible guardar la fotografía."
        ]);
    }

    // Construir URL pública completa
    $protocolo = (
        !empty($_SERVER["HTTPS"]) &&
        $_SERVER["HTTPS"] !== "off"
    ) ? "https" : "http";

    $host = $_SERVER["HTTP_HOST"] ?? "";

    if (!preg_match('/^[a-z0-9.-]+(?::[0-9]+)?$/i', $host)) {
        unlink($rutaArchivo);

        responder(500, [
            "success" => false,
            "message" => "No fue posible generar la URL de la fotografía."
        ]);
    }

    $rutaApi = str_replace(
        "\\",
        "/",
        dirname(dirname($_SERVER["SCRIPT_NAME"]))
    );

    $fotoUrl = $protocolo . "://" . $host
        . rtrim($rutaApi, "/")
        . "/uploads/usuarios/"
        . rawurlencode($nombreArchivo);
}

try {

    $insertar = $pdo->prepare("
        INSERT INTO usuarios
        (nombre_de_usuario, password, foto)
        VALUES (:usuario, :password, :foto)
    ");

    $insertar->execute([
        ":usuario" => $nombreUsuario,
        ":password" => $passwordHash,
        ":foto" => $fotoUrl
    ]);

    responder(201, [
        "success" => true,
        "message" => "Usuario registrado correctamente."
    ]);

} catch (PDOException $e) {

    if ($rutaArchivo && file_exists($rutaArchivo)) {
        unlink($rutaArchivo);
    }

    error_log("Error al registrar usuario: " . $e->getMessage());

    if ($e->getCode() === "23000") {
        responder(409, [
            "success" => false,
            "message" => "El nombre de usuario ya está registrado."
        ]);
    }

    responder(500, [
        "success" => false,
        "message" => "No fue posible registrar el usuario."
    ]);
}
