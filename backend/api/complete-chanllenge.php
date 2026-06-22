<?php

require_once "../helpers/cors.php";
require_once "../config/database.php";
require_once "../helpers/Response.php";
require_once "../services/IdentityEngine.php";
require_once "../services/ProgressionEngine.php";
require_once "../services/MotivationEngine.php";

$db = (new Database())->connect();

$data = json_decode(file_get_contents("php://input"), true);

$challengeId = $data["challengeId"] ?? null;

if (!$challengeId) {
    Response::json(["error" => "Missing challenge ID"], 400);
}

// Mark completed
$stmt = $db->prepare("
    UPDATE daily_challenges
    SET completed = 1, completed_at = NOW()
    WHERE id = ?
");
$stmt->execute([$challengeId]);

// Get template_id
$stmt = $db->prepare("SELECT template_id FROM daily_challenges WHERE id = ?");
$stmt->execute([$challengeId]);
$templateId = $stmt->fetchColumn();

// Update systems
$identity = new IdentityEngine();
$identity->awardPoints($templateId);

$progression = new ProgressionEngine();
$progression->updateStreak();

$motivationEngine = new MotivationEngine();
$message = $motivationEngine->getCompletionMessage();

Response::json([
    "success" => true,
    "motivation" => $message
]);