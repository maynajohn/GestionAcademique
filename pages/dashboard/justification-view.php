<?php
declare(strict_types=1);

require_once __DIR__ . "/../../app/bootstrap.php";

$user = current_user();
$justificationId = (int) ($_GET["id"] ?? 0);

if (!$user || $justificationId <= 0) {
    http_response_code(403);
    exit("Acces refuse.");
}

$query = match ((string) ($user["role"] ?? "")) {
    "student" => "SELECT aj.fichier_justificatif
                  FROM justificatifs_absence aj
                  INNER JOIN presences p ON p.id = aj.presence_id
                  INNER JOIN etudiants s ON s.id = p.etudiant_id
                  WHERE aj.id = :justification_id
                    AND s.utilisateur_id = :user_id
                  LIMIT 1",
    "teacher" => "SELECT aj.fichier_justificatif
                  FROM justificatifs_absence aj
                  INNER JOIN presences p ON p.id = aj.presence_id
                  INNER JOIN seances_cours sc ON sc.id = p.seance_id
                  INNER JOIN enseignants t ON t.id = sc.enseignant_id
                  WHERE aj.id = :justification_id
                    AND t.utilisateur_id = :user_id
                  LIMIT 1",
    "admin" => "SELECT fichier_justificatif
                FROM justificatifs_absence
                WHERE id = :justification_id
                LIMIT 1",
    default => "",
};

if ($query === "") {
    http_response_code(403);
    exit("Acces refuse.");
}

$statement = db()->prepare($query);
$params = ["justification_id" => $justificationId];
if (($user["role"] ?? "") !== "admin") {
    $params["user_id"] = (int) ($user["id"] ?? 0);
}
$statement->execute($params);
$fileName = trim((string) ($statement->fetchColumn() ?: ""));

if ($fileName === "") {
    http_response_code(404);
    exit("Document introuvable.");
}

$filePath = dirname(__DIR__, 2) . "/storage/justificatifs/" . basename($fileName);
if (!is_file($filePath)) {
    http_response_code(404);
    exit("Document introuvable.");
}

$extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
$mimeType = match ($extension) {
    "pdf" => "application/pdf",
    "jpg", "jpeg" => "image/jpeg",
    "png" => "image/png",
    "gif" => "image/gif",
    "webp" => "image/webp",
    default => (new finfo(FILEINFO_MIME_TYPE))->file($filePath) ?: "application/octet-stream",
};

header("Content-Type: " . $mimeType);
header("Content-Length: " . (string) filesize($filePath));
header("Content-Disposition: inline; filename=\"" . rawurlencode(basename($fileName)) . "\"");
header("X-Content-Type-Options: nosniff");

readfile($filePath);
exit;
