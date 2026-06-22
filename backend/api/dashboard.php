<?php

// Include CORS configuration and system dependencies
require_once "../helpers/cors.php";
require_once "../config/database.php";
require_once "../helpers/Response.php";
require_once "../helpers/ChallengeFormatter.php";
require_once "../services/MotivationEngine.php";
require_once "../services/ChallengeGenerator.php";
require_once "../services/ProgressionEngine.php";

// Initialize database connection
$db = (new Database())->connect();

$today = date("Y-m-d");
(new ChallengeGenerator($db))->generateToday();

// 1. Fetch Today's Challenges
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

$streak = (new ProgressionEngine($db))->updateStreak();
$completedToday = count(array_filter(
    $challenges,
    static fn(array $challenge): bool => $challenge["completed"]
));
$totalToday = count($challenges);
$journeyStartedOn = $db
    ->query("SELECT journey_started_on FROM companion_profile WHERE id = 1")
    ->fetchColumn();
$journeyDay = max(
    1,
    (int)(new DateTimeImmutable((string)$journeyStartedOn))
        ->diff(new DateTimeImmutable($today))
        ->days + 1
);
$nextRefreshAt = (new DateTimeImmutable("tomorrow 00:00:00"))
    ->format(DateTimeInterface::ATOM);

// 3. Fetch Identity Traits with Progress Points
$stmt = $db->query("
    SELECT t.id, t.name, t.description, tp.points
    FROM trait_progress tp
    JOIN identity_traits t ON t.id = tp.trait_id
");
$rawTraits = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Format traits array to map perfectly with the layout requirements of your React view
$formattedTraits = [];
foreach ($rawTraits as $index => $t) {
    $points = isset($t['points']) ? (int)$t['points'] : 0;
    
    // Calculate a structured level and progress fill percentage using your points data
    $level = max(1, floor($points / 100));
    $progress = $points % 100;

    $formattedTraits[] = [
        "id"          => $t['id'] ?? ($index + 1),
        "name"        => $t['name'],
        "description" => $t["description"],
        "progress"    => $progress,
        "level"       => $level
    ];
}

// 4. Generate Dynamic Motivation Text
$motivationEngine = new MotivationEngine();
$motivation = $motivationEngine->getCompletionMessage();

// 5. Generate UI Greeting Text
$greeting = "Welcome back!";

// 6. Deliver Payload via Response Helper
Response::json([
    "success" => true,
    "message" => "Dashboard data loaded successfully",
    "data"    => [
        "greeting"            => $greeting,
        "streak"              => $streak["current"],
        "longestStreak"       => $streak["longest"],
        "streakCompletedToday" => $streak["completedToday"],
        "todayCompleted"      => $completedToday,
        "todayTotal"          => $totalToday,
        "journeyDay"          => $journeyDay,
        "currentDate"         => $today,
        "nextRefreshAt"       => $nextRefreshAt,
        "motivationalMessage" => $motivation,
        "traits"              => $formattedTraits,
        "challenges"          => $challenges
    ]
]);
exit();
