<?php

require_once "../helpers/cors.php";
require_once "../config/database.php";
require_once "../helpers/Response.php";

$db = (new Database())->connect();

$stmt = $db->query("
    SELECT t.id, t.name, t.description, tp.points
    FROM trait_progress tp
    JOIN identity_traits t ON t.id = tp.trait_id
");

$traits = array_map(static function (array $trait): array {
    $points = (int)$trait["points"];

    return [
        "id" => (int)$trait["id"],
        "name" => $trait["name"],
        "description" => $trait["description"],
        "progress" => $points % 100,
        "level" => max(1, (int)floor($points / 100) + 1)
    ];
}, $stmt->fetchAll(PDO::FETCH_ASSOC));

Response::json([
    "success" => true,
    "message" => "Identity traits loaded successfully",
    "data" => $traits
]);
