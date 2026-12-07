<?php
header("Content-Type: application/json; charset=utf-8");

echo json_encode([
    "success" => true,
    "message" => "API REST de Agenda de Contactos disponible.",
    "endpoints" => [
        "auth" => "/api/auth/",
        "contactos" => "/api/contactos/"
    ]
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
