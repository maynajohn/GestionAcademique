<?php
declare(strict_types=1);

$requestPath = parse_url($_SERVER["REQUEST_URI"] ?? "/", PHP_URL_PATH);
$requestPath = $requestPath === false || $requestPath === null ? "/" : $requestPath;

if (str_starts_with($requestPath, "/pages/") && str_ends_with($requestPath, ".html")) {
    $phpPath = preg_replace('/\.html$/', '.php', $requestPath);
    $phpFullPath = $phpPath ? realpath(__DIR__ . $phpPath) : false;
    $rootPath = realpath(__DIR__);

    if ($phpFullPath && $rootPath && str_starts_with($phpFullPath, $rootPath) && is_file($phpFullPath)) {
        header("Location: " . $phpPath, true, 302);
        exit;
    }
}

$fullPath = realpath(__DIR__ . $requestPath);
$rootPath = realpath(__DIR__);

if ($fullPath && $rootPath && str_starts_with($fullPath, $rootPath) && is_file($fullPath)) {
    $extension = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));

    return false;
}

return false;
