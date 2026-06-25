<?php

set_exception_handler(static function (Throwable $error): void {
    if (!headers_sent()) {
        http_response_code(500);
        header("Content-Type: application/json");
    }

    echo json_encode([
        "success" => false,
        "message" => (defined("APP_DEBUG") && APP_DEBUG)
            ? $error->getMessage()
            : "Server error. Please check the backend configuration and logs."
    ]);
    exit;
});

register_shutdown_function(static function (): void {
    $error = error_get_last();
    if ($error === null) {
        return;
    }

    $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR];
    if (!in_array($error["type"], $fatalTypes, true)) {
        return;
    }

    if (!headers_sent()) {
        http_response_code(500);
        header("Content-Type: application/json");
    }

    echo json_encode([
        "success" => false,
        "message" => (defined("APP_DEBUG") && APP_DEBUG)
            ? $error["message"]
            : "Server error. Please check the backend configuration and logs."
    ]);
});
