<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    $sessionDirectory = dirname(__DIR__) . "/storage/sessions";

    if (!is_dir($sessionDirectory)) {
        mkdir($sessionDirectory, 0777, true);
    }

    session_save_path($sessionDirectory);
    session_start();
}

require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/support.php";
