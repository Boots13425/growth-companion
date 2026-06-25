<?php

require_once __DIR__ . "/error-handler.php";

// 1. Define which domains are allowed to access this API
$allowed_origins = [
    "http://localhost:3000",
    "http://localhost:5173",
    "https://growth-companion-gilt.vercel.app"
];

$origin = rtrim($_SERVER['HTTP_ORIGIN'] ?? '', "/");

if (in_array($origin, $allowed_origins)) {
    header("Access-Control-Allow-Origin: " . $origin);
}

// 4. Set the rest of the required CORS headers
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Credentials: true");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}
