<?php

require_once "../helpers/cors.php";
require_once "../config/database.php";
require_once "../helpers/Response.php";

$db = (new Database())->connect();

$stmt = $db->query("SELECT * FROM streaks LIMIT 1");

Response::json($stmt->fetch(PDO::FETCH_ASSOC));
