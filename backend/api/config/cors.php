
<?php

// Orígenes autorizados para desarrollo y producción.
$origenesPermitidos = [
    "http://localhost:5173",
    "http://127.0.0.1:5173",
    "https://agenda-contactos-app.rf.gd",
    "http://agenda-contactos-app.rf.gd"
];

$origen = $_SERVER["HTTP_ORIGIN"] ?? "";

if (in_array($origen, $origenesPermitidos, true)) {
    header("Access-Control-Allow-Origin: " . $origen);
    header("Vary: Origin");
}

header("Access-Control-Allow-Headers: Authorization, Content-Type");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");

// Responder las solicitudes de comprobación CORS.
if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}
