<?php

require_once "config/database.php";
require_once "helpers/Response.php";

require_once "services/ChallengeGenerator.php";
require_once "services/ProgressionEngine.php";
require_once "services/IdentityEngine.php";
require_once "services/MotivationEngine.php";

$path = $_GET['path'] ?? '';

switch ($path) {

    case "dashboard":
        require "api/dashboard.php";
        break;

    case "challenges":
        require "api/challenges.php";
        break;

    case "complete":
        require "api/complete-challenge.php";
        break;

    case "generate":
        require "api/generate.php";
        break;

    default:
        Response::json(["error" => "Invalid route"], 404);
}