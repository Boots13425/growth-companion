<?php

require_once "../helpers/cors.php";
require_once "../config/database.php";
require_once "../helpers/Response.php";
require_once "../services/IdentityEngine.php";
require_once "../services/ProgressionEngine.php";
require_once "../services/MotivationEngine.php";

$db = (new Database())->connect();
$data = json_decode(file_get_contents("php://input"), true);
$challengeId = isset($data["challengeId"]) ? (int)$data["challengeId"] : 0;

if ($challengeId <= 0) {
    Response::json([
        "success" => false,
        "message" => "Missing challenge ID"
    ], 400);
}

$stmt = $db->prepare("
    SELECT template_id, completed
    FROM daily_challenges
    WHERE id = ?
");
$stmt->execute([$challengeId]);
$challenge = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$challenge) {
    Response::json([
        "success" => false,
        "message" => "Challenge not found"
    ], 404);
}

if (!(bool)$challenge["completed"]) {
    $stmt = $db->prepare("
        UPDATE daily_challenges
        SET completed = 1, completed_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$challengeId]);

    (new IdentityEngine($db))->awardPoints((int)$challenge["template_id"]);
}

$streak = (new ProgressionEngine($db))->updateStreak();
$message = (new MotivationEngine())->getCompletionMessage();

Response::json([
    "success" => true,
    "message" => $message,
    "data" => [
        "challengeId" => $challengeId,
        "streak" => $streak
    ]
]);
