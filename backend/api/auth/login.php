
<?php

// Configuración de CORS
require_once __DIR__ . "/../config/cors.php";

header("Content-Type: application/json; charset=utf-8");

// Conexión a MySQL mediante PDO
require_once __DIR__ . "/../config/database.php";

// ==========================================
// RESPUESTA JSON
// ==========================================

function respuestaLogin($codigo, $datos)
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
    respuestaLogin(405, [
        "success" => false,
        "message" => "Método no permitido."
    ]);
}

// ==========================================
// RECIBIR DATOS JSON
// ==========================================

$datos = json_decode(file_get_contents("php://input"), true);

if (!is_array($datos)) {
    respuestaLogin(400, [
        "success" => false,
        "message" => "Formato JSON inválido."
    ]);
}

// ==========================================
// VALIDAR USUARIO Y CONTRASEÑA
// ==========================================

$nombreUsuario = $datos["nombre_de_usuario"] ?? "";
$password = $datos["password"] ?? "";

if (!is_string($nombreUsuario) || !is_string($password)) {
    respuestaLogin(400, [
        "success" => false,
        "message" => "Los datos enviados no son válidos."
    ]);
}

$nombreUsuario = trim($nombreUsuario);

if ($nombreUsuario === "" || $password === "") {
    respuestaLogin(400, [
        "success" => false,
        "message" => "Usuario y contraseña son obligatorios."
    ]);
}

if (mb_strlen($nombreUsuario, "UTF-8") > 50) {
    respuestaLogin(400, [
        "success" => false,
        "message" => "El nombre de usuario no puede superar 50 caracteres."
    ]);
}

// ==========================================
// BUSCAR USUARIO Y VERIFICAR CONTRASEÑA
// ==========================================

try {

    $consulta = $pdo->prepare("
        SELECT id, nombre_de_usuario, password, foto
        FROM usuarios
        WHERE nombre_de_usuario = :usuario
        LIMIT 1
    ");

    $consulta->execute([
        ":usuario" => $nombreUsuario
    ]);

    $usuario = $consulta->fetch(PDO::FETCH_ASSOC);

    // Comprobar credenciales
    if (
        !$usuario ||
        !password_verify($password, $usuario["password"])
    ) {
        respuestaLogin(401, [
            "success" => false,
            "message" => "Usuario o clave incorrectos."
        ]);
    }

    // ==========================================
    // GENERAR TOKEN PROPIETARIO
    // ==========================================

    $token = bin2hex(random_bytes(32));

    // ==========================================
    // GUARDAR TOKEN Y FECHA DE EXPIRACIÓN
    // ==========================================

    $actualizar = $pdo->prepare("
        UPDATE usuarios
        SET token = :token,
            token_expiracion = DATE_ADD(NOW(), INTERVAL 8 HOUR)
        WHERE id = :id
    ");

    $actualizar->execute([
        ":token" => $token,
        ":id" => $usuario["id"]
    ]);

    // ==========================================
    // RESPUESTA DE INICIO DE SESIÓN EXITOSO
    // ==========================================

    respuestaLogin(200, [
        "success" => true,
        "message" => "Inicio de sesión exitoso",
        "token" => $token,
        "usuario" => [
            "id" => (int) $usuario["id"],
            "nombre_de_usuario" => $usuario["nombre_de_usuario"],
            "foto" => $usuario["foto"] ?? ""
        ]
    ]);

} catch (Throwable $e) {

    // Registrar error internamente sin mostrar detalles SQL
    error_log("Error en login: " . $e->getMessage());

    respuestaLogin(500, [
        "success" => false,
        "message" => "Error interno al iniciar sesión."
    ]);
}
