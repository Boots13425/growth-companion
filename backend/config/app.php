<?php

if (!defined("APP_TIMEZONE")) {
    define("APP_TIMEZONE", "Africa/Douala");
}

if (!defined("APP_DEBUG")) {
    define("APP_DEBUG", false);
}

date_default_timezone_set(APP_TIMEZONE);
