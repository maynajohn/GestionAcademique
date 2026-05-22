<?php
declare(strict_types=1);

require_once __DIR__ . "/../../app/bootstrap.php";

header("Content-Type: application/json; charset=UTF-8");

$user = current_user();
if (!$user) {
    http_response_code(401);
    echo json_encode([
        "ok" => false,
        "message" => "Utilisateur non connecte.",
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode([
    "ok" => true,
    "feed" => build_dashboard_notifications(db(), $user),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
