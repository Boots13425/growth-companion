<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../services/ChallengeGenerator.php";

$db = (new Database())->connect();
$date = date("Y-m-d");
$generated = (new ChallengeGenerator($db))->generateForDate($date);

echo sprintf(
    "[%s] Daily challenge generation complete: %d challenge(s) created.\n",
    date(DateTimeInterface::ATOM),
    count($generated)
);
