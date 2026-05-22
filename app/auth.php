<?php

declare(strict_types=1);

require_once __DIR__ . "/database.php";

function find_user_by_username(string $username): ?array
{
    $statement = db()->prepare(
        "SELECT id, identifiant AS username, mot_de_passe_hash AS password_hash, role, prenom AS first_name, nom AS last_name, email, statut AS status, mot_de_passe_visible
         FROM utilisateurs
         WHERE identifiant = :username
         LIMIT 1"
    );
    $statement->execute(["username" => $username]);
    $user = $statement->fetch();

    return $user ?: null;
}

function attempt_login(string $username, string $password): ?array
{
    $user = find_user_by_username($username);

    if (!$user) {
        return null;
    }

    $hashMatches = password_verify($password, $user["password_hash"]);
    $visibleMatches = $password !== "" && ($user["mot_de_passe_visible"] ?? "") !== "" && hash_equals((string) $user["mot_de_passe_visible"], $password);

    if (!$hashMatches && !$visibleMatches) {
        return null;
    }

    if (!$hashMatches && $visibleMatches) {
        $statement = db()->prepare("UPDATE utilisateurs SET mot_de_passe_hash = :password_hash WHERE id = :id");
        $statement->execute([
            "password_hash" => password_hash($password, PASSWORD_DEFAULT),
            "id" => (int) $user["id"],
        ]);
    }

    if (($user["status"] ?? "inactive") !== "active") {
        return null;
    }

    $_SESSION["user"] = [
        "id" => (int) $user["id"],
        "username" => $user["username"],
        "role" => $user["role"],
        "first_name" => $user["first_name"],
        "last_name" => $user["last_name"],
        "email" => $user["email"],
    ];

    return $_SESSION["user"];
}

function current_user(): ?array
{
    return $_SESSION["user"] ?? null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function logout_user(): void
{
    $_SESSION = [];

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), "", time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
    }

    session_destroy();
}

function redirect_by_role(string $role): void
{
    $targets = [
        "admin" => "dashboard/dashboard-admin.php",
        "teacher" => "dashboard/dashboard-enseignant.php",
        "student" => "dashboard/dashboard-etudiant.php",
    ];

    $target = $targets[$role] ?? "login.php";
    header("Location: " . ltrim($target, "/"));
    exit;
}

function require_role(string $role): void
{
    $user = current_user();

    if (!$user || ($user["role"] ?? "") !== $role) {
        header("Location: ../login.php");
        exit;
    }
}
