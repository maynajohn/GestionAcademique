<?php

declare(strict_types=1);

function execute_sql_script(PDO $pdo, string $path): void
{
    $sql = file_get_contents($path);
    if ($sql === false) {
        throw new RuntimeException("Impossible de lire le schema SQL.");
    }

    $statements = preg_split("/;\\s*(?:\\r?\\n|$)/", $sql) ?: [];

    foreach ($statements as $statement) {
        $trimmed = trim($statement);
        if ($trimmed === "") {
            continue;
        }

        $pdo->exec($trimmed);
    }
}

function initialize_database_if_needed(string $host, string $port, string $name, string $user, string $pass): void
{
    static $initialized = false;

    if ($initialized) {
        return;
    }

    $serverDsn = sprintf("mysql:host=%s;port=%s;charset=utf8mb4", $host, $port);
    $serverPdo = new PDO(
        $serverDsn,
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );

    $checkStatement = $serverPdo->prepare("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = :schema_name");
    $checkStatement->execute(["schema_name" => $name]);
    $schemaExists = (string) ($checkStatement->fetchColumn() ?: "") !== "";

    if (!$schemaExists) {
        execute_sql_script($serverPdo, dirname(__DIR__) . "/database/schema.sql");
        $initialized = true;
        return;
    }

    $dbDsn = sprintf("mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4", $host, $port, $name);
    $dbPdo = new PDO(
        $dbDsn,
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );

    $tableCheck = $dbPdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM);
    if ($tableCheck === []){
        execute_sql_script($serverPdo, dirname(__DIR__) . "/database/schema.sql");
    }

    $initialized = true;
}

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = $_ENV["DB_HOST"] ?? "127.0.0.1";
    $port = $_ENV["DB_PORT"] ?? "3306";
    $name = $_ENV["DB_NAME"] ?? "gestion_academique";
    $user = $_ENV["DB_USER"] ?? "root";
    $pass = $_ENV["DB_PASS"] ?? "";

    initialize_database_if_needed($host, $port, $name, $user, $pass);

    $dsn = sprintf("mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4", $host, $port, $name);

    $pdo = new PDO(
        $dsn,
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );

    return $pdo;
}
