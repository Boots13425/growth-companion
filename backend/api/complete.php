<?php

require_once "../config/database.php";
require_once "../helpers/Response.php";

$generator = new ChallengeGenerator();
$challenges = $generator->generateToday();

Response::json([
    "success" => true,
    "challenges" => $challenges
]);