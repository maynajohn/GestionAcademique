<?php
declare(strict_types=1);

require_once __DIR__ . "/../app/bootstrap.php";

if (is_logged_in()) {
    redirect_by_role((string) current_user()["role"]);
}

header("Location: login.php");
exit;
