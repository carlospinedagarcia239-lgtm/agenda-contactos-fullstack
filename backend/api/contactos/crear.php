
<?php

require_once __DIR__ . "/../config/cors.php";

header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/auth.php";

// ==========================================
// RESPUESTA JSON
// ==========================================

function responderCrear($codigo, $datos)
{
    http_response_code($codigo);

    echo json_encode(
        $datos,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    exit;
}

// ==========================================
// VALIDAR MÉTODO HTTP
// ==========================================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    responderCrear(405, [
        "success" => false,
        "message" => "Método no permitido."
    ]);
}

$rutaArchivo = null;

try {

    // ==========================================
    // AUTENTICACIÓN
    // ==========================================

    $usuario = obtenerUsuarioAutenticado($pdo);

    $usuarioId = (int) $usuario["id"];

    // ==========================================
    // RECIBIR DATOS
    // ==========================================

    $nombre = $_POST["nombre"] ?? "";
    $apellido = $_POST["apellido"] ?? "";
    $telefono = $_POST["telefono"] ?? "";
    $email = $_POST["email"] ?? "";
    $direccion = $_POST["direccion"] ?? "";
    $notas = $_POST["notas"] ?? "";

    $campos = [
        "nombre" => $nombre,
        "apellido" => $apellido,
        "telefono" => $telefono,
        "email" => $email,
        "direccion" => $direccion,
        "notas" => $notas
    ];

    foreach ($campos as $campo => $valor) {
        if (!is_string($valor)) {
            responderCrear(400, [
                "success" => false,
                "message" => "El campo $campo no tiene un formato válido."
            ]);
        }
    }

    // Limpiar entradas de texto
    $nombre = trim(strip_tags($nombre));
    $apellido = trim(strip_tags($apellido));
    $telefono = trim($telefono);
    $email = trim($email);
    $direccion = trim(strip_tags($direccion));
    $notas = trim(strip_tags($notas));

    // ==========================================
    // VALIDAR CAMPOS OBLIGATORIOS
    // ==========================================

    if ($nombre === "" || $telefono === "") {
        responderCrear(400, [
            "success" => false,
            "message" => "El nombre y el teléfono son obligatorios."
        ]);
    }

    if (mb_strlen($nombre, "UTF-8") > 100) {
        responderCrear(400, [
            "success" => false,
            "message" => "El nombre no puede superar 100 caracteres."
        ]);
    }

    if (mb_strlen($apellido, "UTF-8") > 100) {
        responderCrear(400, [
            "success" => false,
            "message" => "El apellido no puede superar 100 caracteres."
        ]);
    }

    if (
        mb_strlen($telefono, "UTF-8") > 20 ||
        !preg_match('/^[0-9+\-\s().]{7,20}$/', $telefono)
    ) {
        responderCrear(400, [
            "success" => false,
            "message" => "El número telefónico no es válido."
        ]);
    }

    if (
        $email !== "" &&
        (
            mb_strlen($email, "UTF-8") > 120 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        )
    ) {
        responderCrear(400, [
            "success" => false,
            "message" => "El correo electrónico no es válido."
        ]);
    }

    if (mb_strlen($direccion, "UTF-8") > 255) {
        responderCrear(400, [
            "success" => false,
            "message" => "La dirección supera los 255 caracteres."
        ]);
    }

    // ==========================================
    // VALIDAR FOTOGRAFÍA OBLIGATORIA
    // ==========================================

    if (!isset($_FILES["foto"])) {
        responderCrear(400, [
            "success" => false,
            "message" => "La fotografía es obligatoria."
        ]);
    }

    $archivo = $_FILES["foto"];

    if ($archivo["error"] !== UPLOAD_ERR_OK) {
        responderCrear(400, [
            "success" => false,
            "message" => "No fue posible recibir la fotografía."
        ]);
    }

    if ($archivo["size"] > 5 * 1024 * 1024) {
        responderCrear(400, [
            "success" => false,
            "message" => "La fotografía supera el límite de 5 MB."
        ]);
    }

    // Comprobar tipo MIME real
    $finfo = new finfo(FILEINFO_MIME_TYPE);

    $mime = $finfo->file($archivo["tmp_name"]);

    $formatos = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/webp" => "webp"
    ];

    if (
        !isset($formatos[$mime]) ||
        getimagesize($archivo["tmp_name"]) === false
    ) {
        responderCrear(400, [
            "success" => false,
            "message" => "Formato de imagen no permitido."
        ]);
    }

    // ==========================================
    // GUARDAR FOTOGRAFÍA
    // ==========================================

    $directorio = __DIR__ . "/../uploads/contactos/";

    if (!is_dir($directorio) || !is_writable($directorio)) {
        responderCrear(500, [
            "success" => false,
            "message" => "El directorio de fotografías no está disponible."
        ]);
    }

    // Validar host para construir URL pública
    $host = $_SERVER["HTTP_HOST"] ?? "";

    if (!preg_match('/^[a-z0-9.-]+(?::[0-9]+)?$/i', $host)) {
        responderCrear(500, [
            "success" => false,
            "message" => "No fue posible generar la URL de la fotografía."
        ]);
    }

    $protocolo = (
        !empty($_SERVER["HTTPS"]) &&
        $_SERVER["HTTPS"] !== "off"
    ) ? "https" : "http";

    // Nombre aleatorio y seguro
    $nombreArchivo = bin2hex(random_bytes(16))
        . "." . $formatos[$mime];

    $rutaArchivo = $directorio . $nombreArchivo;

    if (!move_uploaded_file(
        $archivo["tmp_name"],
        $rutaArchivo
    )) {
        $rutaArchivo = null;

        responderCrear(500, [
            "success" => false,
            "message" => "No fue posible guardar la fotografía."
        ]);
    }

    $rutaApi = rtrim(
        dirname(dirname($_SERVER["SCRIPT_NAME"])),
        "/"
    );

    $fotoUrl = $protocolo . "://"
        . $host
        . $rutaApi
        . "/uploads/contactos/"
        . rawurlencode($nombreArchivo);

    // ==========================================
    // INSERTAR CONTACTO EN MYSQL
    // ==========================================

    $consulta = $pdo->prepare("
        INSERT INTO contactos (
            usuario_id,
            nombre,
            apellido,
            telefono,
            email,
            direccion,
            notas,
            foto
        ) VALUES (
            :usuario_id,
            :nombre,
            :apellido,
            :telefono,
            :email,
            :direccion,
            :notas,
            :foto
        )
    ");

    $consulta->execute([
        ":usuario_id" => $usuarioId,
        ":nombre" => $nombre,
        ":apellido" => $apellido !== "" ? $apellido : null,
        ":telefono" => $telefono,
        ":email" => $email !== "" ? $email : null,
        ":direccion" => $direccion !== "" ? $direccion : null,
        ":notas" => $notas !== "" ? $notas : null,
        ":foto" => $fotoUrl
    ]);

    $idContacto = (int) $pdo->lastInsertId();

    $rutaArchivo = null;

    // ==========================================
    // RESPUESTA EXITOSA
    // ==========================================

    responderCrear(201, [
        "success" => true,
        "message" => "Contacto creado correctamente.",
        "data" => [
            "id" => $idContacto,
            "foto" => $fotoUrl
        ]
    ]);

} catch (Throwable $e) {

    // Eliminar archivo si falló la operación
    if ($rutaArchivo !== null && is_file($rutaArchivo)) {
        unlink($rutaArchivo);
    }

    error_log("Error al crear contacto: " . $e->getMessage());

    responderCrear(500, [
        "success" => false,
        "message" => "No fue posible crear el contacto."
    ]);
}
