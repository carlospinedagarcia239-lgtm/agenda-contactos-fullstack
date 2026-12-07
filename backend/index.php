<?php
header("Content-Type: application/json; charset=utf-8");

echo json_encode([
    "success" => true,
    "message" => "Backend de Agenda de Contactos en funcionamiento.",
    "api" => "/api",
    "technology" => "PHP 8.3 y MySQL"
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
