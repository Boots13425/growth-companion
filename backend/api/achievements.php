<?php

require_once "../helpers/cors.php";
require_once "../config/database.php";
require_once "../helpers/Response.php";

$db = (new Database())->connect();

$stmt = $db->query("
    SELECT a.id, a.title, a.description, a.badge, ua.unlocked_at
    FROM user_achievements ua
    JOIN achievements a ON a.id = ua.achievement_id
    ORDER BY ua.unlocked_at DESC
");

$achievements = array_map(static function (array $achievement): array {
    return [
        "id" => (int)$achievement["id"],
        "title" => $achievement["title"],
        "description" => $achievement["description"],
        "badge" => $achievement["badge"],
        "unlockedAt" => $achievement["unlocked_at"]
    ];
}, $stmt->fetchAll(PDO::FETCH_ASSOC));

Response::json([
    "success" => true,
    "message" => "Achievements loaded successfully",
    "data" => $achievements
]);
