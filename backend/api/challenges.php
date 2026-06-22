<?php

require_once "../helpers/cors.php";
require_once "../config/database.php";
require_once "../helpers/Response.php";
require_once "../helpers/ChallengeFormatter.php";
require_once "../services/ChallengeGenerator.php";

$db = (new Database())->connect();

$today = date("Y-m-d");
(new ChallengeGenerator($db))->generateToday();

$stmt = $db->prepare("
    SELECT dc.id, ct.title, ct.description, ct.category, ct.difficulty,
           ct.target_unit, dc.target_value, dc.completed, dc.completed_at
    FROM daily_challenges dc
    JOIN challenge_templates ct ON ct.id = dc.template_id
    WHERE dc.challenge_date = ?
    ORDER BY dc.id
");
$stmt->execute([$today]);

$challenges = array_map(static function (array $challenge): array {
    return [
        "id" => (int)$challenge["id"],
        "title" => $challenge["title"],
        "description" => ChallengeFormatter::description($challenge),
        "category" => $challenge["category"],
        "difficulty" => $challenge["difficulty"],
        "targetValue" => (int)$challenge["target_value"],
        "targetUnit" => $challenge["target_unit"],
        "completed" => (bool)$challenge["completed"],
        "completedAt" => $challenge["completed_at"]
    ];
}, $stmt->fetchAll(PDO::FETCH_ASSOC));

Response::json([
    "success" => true,
    "message" => "Challenges loaded successfully",
    "data" => $challenges,
    "meta" => [
        "date" => $today,
        "nextRefreshAt" => (new DateTimeImmutable("tomorrow 00:00:00"))
            ->format(DateTimeInterface::ATOM)
    ]
]);
