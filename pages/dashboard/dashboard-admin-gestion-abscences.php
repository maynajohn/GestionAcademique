<?php
declare(strict_types=1);

require_once __DIR__ . "/../../app/bootstrap.php";
require_role("admin");

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}

function json_attr(mixed $value): string
{
    return htmlspecialchars((string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, "UTF-8");
}

function format_hours(?float $hours): string
{
    if ($hours === null || $hours <= 0) {
        return "Aucun pour le moment";
    }

    $rounded = rtrim(rtrim(number_format($hours, 2, ".", ""), "0"), ".");
    return $rounded . " h";
}

function review_status_label(?string $status): string
{
    return match ($status) {
        "pending" => "En attente",
        "accepted" => "Accepte",
        "rejected" => "Refuse",
        default => "Aucun pour le moment",
    };
}

function justification_state_label(?string $status): string
{
    return match ($status) {
        "pending" => "En attente",
        "accepted", "rejected" => "Traite",
        default => "Aucun pour le moment",
    };
}

function justification_file_url(?string $fileName): ?string
{
    $cleanName = trim((string) $fileName);
    if ($cleanName === "") {
        return null;
    }

    return "../../storage/justificatifs/" . rawurlencode(basename($cleanName));
}

$flash = get_flash();

if ($_SERVER["REQUEST_METHOD"] === "POST" && (string) ($_POST["action"] ?? "") === "review_justification") {
    $justificationId = (int) ($_POST["justification_id"] ?? 0);
    $decision = (string) ($_POST["decision"] ?? "");

    if ($justificationId <= 0 || !in_array($decision, ["accepted", "rejected"], true)) {
        $flash = ["type" => "error", "message" => "Decision invalide."];
    } else {
        $decisionStatement = db()->prepare(
            "UPDATE justificatifs_absence
             SET statut_validation = :decision,
                 utilisateur_validateur_id = :validator_user_id,
                 valide_le = CURRENT_TIMESTAMP
             WHERE id = :justification_id"
        );
        $decisionStatement->execute([
            "decision" => $decision,
            "validator_user_id" => (int) (current_user()["id"] ?? 0),
            "justification_id" => $justificationId,
        ]);

        if ($decisionStatement->rowCount() > 0) {
            set_flash("success", $decision === "accepted" ? "Justificatif accepte avec succes." : "Justificatif refuse avec succes.");
            header("Location: dashboard-admin-gestion-abscences.php");
            exit;
        }

        $flash = ["type" => "error", "message" => "Impossible de traiter ce justificatif."];
    }
}
$assignmentRows = db()->query(
    "SELECT
        tm.id,
        m.id AS module_id,
        m.module_name,
        m.semester,
        m.total_hours,
        c.id AS class_id,
        c.name AS class_name,
        CONCAT(u.first_name, ' ', u.last_name) AS teacher_name,
        COALESCE(SUM(GREATEST(TIME_TO_SEC(COALESCE(cs.end_time, cs.start_time)) - TIME_TO_SEC(cs.start_time), 0)) / 3600, 0) AS covered_hours
     FROM teacher_modules tm
     INNER JOIN modules m ON m.id = tm.module_id
     INNER JOIN classes c ON c.id = tm.class_id
     INNER JOIN teachers t ON t.id = tm.teacher_id
     INNER JOIN users u ON u.id = t.user_id
     LEFT JOIN course_sessions cs
       ON cs.module_id = tm.module_id
      AND cs.teacher_id = tm.teacher_id
      AND cs.class_id = tm.class_id
     GROUP BY tm.id, m.id, m.module_name, m.semester, m.total_hours, c.id, c.name, u.first_name, u.last_name
     ORDER BY teacher_name, m.module_name, c.name"
)->fetchAll();

$rosterRows = db()->query(
    "SELECT
        CONCAT(tu.first_name, ' ', tu.last_name) AS teacher_name,
        m.module_name,
        su.first_name,
        su.last_name
     FROM teacher_modules tm
     INNER JOIN modules m ON m.id = tm.module_id
     INNER JOIN teachers t ON t.id = tm.teacher_id
     INNER JOIN users tu ON tu.id = t.user_id
     INNER JOIN students s ON s.class_id = tm.class_id
     INNER JOIN users su ON su.id = s.user_id
     ORDER BY teacher_name, m.module_name, su.first_name, su.last_name"
)->fetchAll();

$totalRows = db()->query(
    "SELECT
        CONCAT(tu.first_name, ' ', tu.last_name) AS teacher_name,
        m.module_name,
        su.first_name,
        su.last_name,
        COUNT(*) AS total_absences
     FROM attendance_records ar
     INNER JOIN course_sessions cs ON cs.id = ar.session_id
     INNER JOIN modules m ON m.id = cs.module_id
     INNER JOIN teachers t ON t.id = cs.teacher_id
     INNER JOIN users tu ON tu.id = t.user_id
     INNER JOIN students s ON s.id = ar.student_id
     INNER JOIN users su ON su.id = s.user_id
     WHERE ar.status = 'absent'
     GROUP BY teacher_name, m.module_name, s.id, su.first_name, su.last_name
     ORDER BY teacher_name, m.module_name, su.first_name, su.last_name"
)->fetchAll();

$justificationRows = db()->query(
    "SELECT
        aj.id,
        CONCAT(tu.first_name, ' ', tu.last_name) AS teacher_name,
        m.module_name,
        CONCAT(su.first_name, ' ', su.last_name) AS student_name,
        DATE_FORMAT(cs.session_date, '%Y-%m-%d') AS session_date,
        COALESCE(aj.description, '') AS description,
        COALESCE(aj.justification_file, '') AS justification_file,
        aj.review_status
     FROM absence_justifications aj
     INNER JOIN attendance_records ar ON ar.id = aj.attendance_record_id
     INNER JOIN course_sessions cs ON cs.id = ar.session_id
     INNER JOIN modules m ON m.id = cs.module_id
     INNER JOIN teachers t ON t.id = cs.teacher_id
     INNER JOIN users tu ON tu.id = t.user_id
     INNER JOIN students s ON s.id = ar.student_id
     INNER JOIN users su ON su.id = s.user_id
     ORDER BY teacher_name, m.module_name, cs.session_date DESC, student_name"
)->fetchAll();

$sessionRows = db()->query(
    "SELECT
        cs.id AS session_id,
        CONCAT(u.first_name, ' ', u.last_name) AS teacher_name,
        m.module_name,
        c.name AS class_name,
        m.semester,
        DATE_FORMAT(cs.session_date, '%Y-%m-%d') AS session_date,
        TIME_FORMAT(cs.start_time, '%H:%i') AS start_time,
        TIME_FORMAT(COALESCE(cs.end_time, cs.start_time), '%H:%i') AS end_time
     FROM course_sessions cs
     INNER JOIN modules m ON m.id = cs.module_id
     INNER JOIN classes c ON c.id = cs.class_id
     INNER JOIN teachers t ON t.id = cs.teacher_id
     INNER JOIN users u ON u.id = t.user_id
     ORDER BY cs.session_date DESC, cs.start_time DESC, teacher_name, m.module_name"
)->fetchAll();

$sessionAttendanceRows = db()->query(
    "SELECT
        cs.id AS session_id,
        aj.id AS justification_id,
        su.first_name,
        su.last_name,
        ar.status,
        COALESCE(aj.description, '') AS description,
        COALESCE(aj.justification_file, '') AS justification_file,
        COALESCE(aj.review_status, '') AS review_status
     FROM course_sessions cs
     LEFT JOIN attendance_records ar ON ar.session_id = cs.id
     LEFT JOIN students s ON s.id = ar.student_id
     LEFT JOIN users su ON su.id = s.user_id
     LEFT JOIN absence_justifications aj ON aj.attendance_record_id = ar.id
     ORDER BY cs.session_date DESC, su.first_name, su.last_name"
)->fetchAll();

$responsables = [];
$moduleNames = [];
$rosterMap = [];
$totalMap = [];
$metaMap = [];
$justificationMap = [];

foreach ($assignmentRows as $row) {
    $responsables[$row["teacher_name"]] = true;
    $moduleNames[$row["module_name"]] = true;
    $key = $row["teacher_name"] . "|" . $row["module_name"];

    $coveredHours = (float) $row["covered_hours"];
    $totalHours = (float) $row["total_hours"];
    $remainingHours = max($totalHours - $coveredHours, 0);

    $metaMap[$key] = [
        "classe" => $row["class_name"] !== "" ? $row["class_name"] : "Aucun pour le moment",
        "semestre" => $row["semester"] !== "" ? $row["semester"] : "Aucun pour le moment",
        "totalHours" => format_hours($totalHours),
        "remainingHours" => format_hours($remainingHours),
    ];
}

foreach ($rosterRows as $row) {
    $key = $row["teacher_name"] . "|" . $row["module_name"];
    $rosterMap[$key] ??= [];
    $rosterMap[$key][] = [
        "prenom" => $row["first_name"],
        "nom" => $row["last_name"],
        "module" => $row["module_name"],
    ];
}

foreach ($totalRows as $row) {
    $key = $row["teacher_name"] . "|" . $row["module_name"];
    $totalMap[$key] ??= [];
    $totalMap[$key][] = [
        "prenom" => $row["first_name"],
        "nom" => $row["last_name"],
        "total" => (string) $row["total_absences"],
    ];
}

foreach ($justificationRows as $row) {
    $key = $row["teacher_name"] . "|" . $row["module_name"];
    $justificationMap[$key] ??= [];
    $justificationMap[$key][] = [
        "justification_id" => (int) ($row["id"] ?? 0),
        "etudiant" => $row["student_name"],
        "date" => $row["session_date"],
        "motif" => $row["description"] !== "" ? $row["description"] : "Aucun pour le moment",
        "statut" => review_status_label((string) ($row["review_status"] ?? "")),
        "document" => $row["justification_file"] !== "" ? $row["justification_file"] : "Aucun pour le moment",
        "document_url" => justification_file_url((string) ($row["justification_file"] ?? "")),
    ];
}

$responsableList = array_keys($responsables);
$moduleList = array_keys($moduleNames);
$firstAssignment = $assignmentRows[0] ?? null;
$sessionOptions = [];
$sessionRosterMap = [];
$sessionSummaryMap = [];

foreach ($sessionRows as $row) {
    $sessionId = (int) $row["session_id"];
    $sessionOptions[] = [
        "id" => $sessionId,
        "label" => $row["teacher_name"] . " - " . $row["module_name"] . " - " . $row["class_name"] . " - " . $row["session_date"] . " - " . $row["start_time"],
    ];
    $sessionSummaryMap[$sessionId] = [
        "responsable" => $row["teacher_name"],
        "module" => $row["module_name"],
        "classe" => $row["class_name"],
        "semestre" => $row["semester"] !== "" ? $row["semester"] : "Aucun pour le moment",
        "date" => $row["session_date"],
        "heure" => $row["start_time"] . " - " . $row["end_time"],
        "students" => 0,
        "present" => 0,
        "absent" => 0,
        "justifications" => 0,
    ];
}

foreach ($sessionAttendanceRows as $row) {
    $sessionId = (int) $row["session_id"];
    if (!isset($sessionSummaryMap[$sessionId]) || trim((string) $row["first_name"]) === "") {
        continue;
    }

    $status = (string) $row["status"];
    $sessionRosterMap[$sessionId] ??= [];
    $sessionRosterMap[$sessionId][] = [
        "prenom" => $row["first_name"],
        "nom" => $row["last_name"],
        "presence" => $status === "absent" ? "Absent" : "Present",
        "motif" => $row["description"] !== "" ? $row["description"] : "Aucun pour le moment",
        "document" => $row["justification_file"] !== "" ? $row["justification_file"] : "Aucun pour le moment",
        "document_url" => justification_file_url((string) ($row["justification_file"] ?? "")),
        "decision" => review_status_label((string) ($row["review_status"] ?? "")),
    ];

    $sessionSummaryMap[$sessionId]["students"]++;
    if ($status === "absent") {
        $sessionSummaryMap[$sessionId]["absent"]++;
    } else {
        $sessionSummaryMap[$sessionId]["present"]++;
    }
    if ($row["justification_file"] !== "" || $row["description"] !== "") {
        $sessionSummaryMap[$sessionId]["justifications"]++;
    }
}

$firstSession = $sessionRows[0] ?? null;
?>
<!doctype html>
<html lang="fr">
  <head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1" name="viewport"/>
    <title>Gestion des absences | Admin</title>
    <link href="../../public/css/styles.css" rel="stylesheet"/>
    <script defer src="../../public/js/script.js"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet"/>
  </head>
  <body class="admin-course-attendance-page">
    <header class="top-nav">
      <div class="container top-nav-inner">
        <div class="brand">
          <div aria-hidden="true" class="logo"></div>
          <div class="brand-title">
            <strong>NovaSphere University</strong>
            <span>Pilotage administratif des absences de cours</span>
          </div>
        </div>
        <div class="nav-actions">
          <span class="pill"><i class="fa-solid fa-user-shield"></i> Admin</span>
          <a class="btn btn-ghost" href="../logout.php">Deconnexion</a>
        </div>
      </div>
    </header>
    <main class="page">
      <div class="container dashboard-layout">
        <aside class="card sidebar">
          <div class="section-title">Espace Admin</div>
          <p class="small">Gestion globale des utilisateurs, modules et operations academiques.</p>
          <nav aria-label="Menu administrateur" class="nav-list">
            <a class="nav-item" href="dashboard-admin.php"><div class="left"><i class="fa-solid fa-house icon yellow"></i><strong>Accueil</strong></div><span class="tag">Vue</span></a>
            <a class="nav-item" href="dashboard-admin-liste-etudiants.php"><div class="left"><i class="fa-solid fa-users icon primary"></i><strong>Etudiants</strong></div><span class="tag">Gestion</span></a>
            <a class="nav-item" href="dashboard-admin-liste-enseignants.php"><div class="left"><i class="fa-solid fa-chalkboard-user icon cyan"></i><strong>Enseignants</strong></div><span class="tag">Gestion</span></a>
            <a class="nav-item" href="dashboard-admin-liste-modules.php"><div class="left"><i class="fa-solid fa-book-open icon green"></i><strong>Modules</strong></div><span class="tag">Cours</span></a>
            <a class="nav-item" href="dashboard-admin-gestion-abscences.php"><div class="left"><i class="fa-solid fa-calendar-check icon cyan"></i><strong>Absences</strong></div><span class="tag">Suivi</span></a>
            <a class="nav-item" href="dashboard-admin-saisir-notes.php"><div class="left"><i class="fa-solid fa-pen-to-square icon primary"></i><strong>Notes</strong></div><span class="tag">Suivi</span></a>
          </nav>
        </aside>
        <section class="card main">
          <div
            class="workspace-stack"
            data-session-view
            data-session-roster='<?= json_attr($sessionRosterMap) ?>'
            data-session-summary='<?= json_attr($sessionSummaryMap) ?>'
          >
            <?php if ($flash): ?>
              <div class="toast-note <?= ($flash["type"] ?? "") === "success" ? "toast-note--success" : "toast-note--danger" ?>"><?= e((string) $flash["message"]) ?></div>
            <?php endif; ?>
            <div class="workspace-header">
              <div>
                <h3>Gestion des absences de cours</h3>
                <p>Les tableaux et les cartes deviennent dynamiques et restent vides tant qu'aucune saisie n'existe.</p>
              </div>
              <div class="workspace-actions">
                <button class="btn btn-ghost" data-absence-toggle type="button">Voir les absences</button>
                <button class="btn btn-primary" type="button">Exporter le rapport</button>
              </div>
            </div>
            <div class="summary-grid attendance-summary-grid attendance-summary-grid--six">
              <div class="summary-card"><span>Professeur</span><strong data-session-meta="responsable"><?= e((string) ($firstSession["teacher_name"] ?? "Aucun pour le moment")) ?></strong></div>
              <div class="summary-card"><span>Module</span><strong data-session-meta="module"><?= e((string) ($firstSession["module_name"] ?? "Aucun pour le moment")) ?></strong></div>
              <div class="summary-card"><span>Classe</span><strong data-session-meta="classe"><?= e((string) ($firstSession["class_name"] ?? "Aucun pour le moment")) ?></strong></div>
              <div class="summary-card"><span>Semestre</span><strong data-session-meta="semestre"><?= e((string) ($firstSession["semester"] ?? "Aucun pour le moment")) ?></strong></div>
              <div class="summary-card"><span>Presents</span><strong data-session-meta="present"><?= isset($firstSession["session_id"], $sessionSummaryMap[(int) $firstSession["session_id"]]) ? e((string) $sessionSummaryMap[(int) $firstSession["session_id"]]["present"]) : "0" ?></strong></div>
              <div class="summary-card"><span>Absents</span><strong data-session-meta="absent"><?= isset($firstSession["session_id"], $sessionSummaryMap[(int) $firstSession["session_id"]]) ? e((string) $sessionSummaryMap[(int) $firstSession["session_id"]]["absent"]) : "0" ?></strong></div>
            </div>
            <article class="form-shell absence-manager-shell">
              <div class="attendance-section-head">
                <div>
                  <p class="section-label">Informations de la seance</p>
                  <h4>Selectionnez une seance deja enregistree</h4>
                  <p class="small">L'administration consulte la seance, les presents, les absents et les justificatifs, sans ressaisir la presence.</p>
                </div>
              </div>
              <div class="form-section">
                <div class="absence-control-row">
                  <div class="field">
                    <label for="absence-admin-session">Seance</label>
                    <select id="absence-admin-session" data-session-select>
                      <?php if (!$sessionOptions): ?>
                        <option value="">Aucun pour le moment</option>
                      <?php else: ?>
                        <?php foreach ($sessionOptions as $sessionOption): ?>
                          <option value="<?= e((string) $sessionOption["id"]) ?>"><?= e((string) $sessionOption["label"]) ?></option>
                        <?php endforeach; ?>
                      <?php endif; ?>
                    </select>
                  </div>
                  <div class="absence-action-slot">
                    <button class="btn btn-primary" type="button">Voir la seance</button>
                  </div>
                </div>
              </div>
            </article>
            <article class="info-card attendance-table-card">
              <div class="attendance-hero-top">
                <div>
                  <p class="section-label">Seance du <span data-session-meta="date"><?= e((string) ($firstSession["session_date"] ?? "Aucun pour le moment")) ?></span></p>
                  <h4>Liste des etudiants a <span data-session-meta="heure"><?= e(isset($firstSession["start_time"], $firstSession["end_time"]) ? ((string) $firstSession["start_time"] . " - " . (string) $firstSession["end_time"]) : "Aucun pour le moment") ?></span></h4>
                  <p>Le suivi affiche les etudiants presents ou absents pour la seance selectionnee.</p>
                </div>
                <div class="attendance-inline-metrics">
                  <span class="record-chip attendance-soft-chip">Etudiants: <strong data-session-meta="students"><?= isset($firstSession["session_id"], $sessionSummaryMap[(int) $firstSession["session_id"]]) ? e((string) $sessionSummaryMap[(int) $firstSession["session_id"]]["students"]) : "0" ?></strong></span>
                  <span class="record-chip attendance-neutral-chip">Justificatifs: <strong data-session-meta="justifications"><?= isset($firstSession["session_id"], $sessionSummaryMap[(int) $firstSession["session_id"]]) ? e((string) $sessionSummaryMap[(int) $firstSession["session_id"]]["justifications"]) : "0" ?></strong></span>
                </div>
              </div>
              <div class="student-table-wrap">
                <table aria-label="Liste des presences admin" class="table">
                  <thead>
                    <tr><th>Prenom</th><th>Nom</th><th>Presence</th><th>Motif</th><th>Document</th><th>Decision</th></tr>
                  </thead>
                  <tbody data-session-roster-target>
                    <tr><td class="small" colspan="6">Aucun etudiant pour le moment.</td></tr>
                  </tbody>
                </table>
              </div>
            </article>
            <article class="info-card consultation-card">
              <div class="attendance-hero-top">
                <div>
                  <p class="section-label">Justificatifs recus</p>
                  <h4>Documents envoyes par les etudiants</h4>
                  <p>L'etudiant depose le document et la description. La verification et la decision se font ici cote admin.</p>
                </div>
              </div>
              <div class="student-table-wrap">
                <table class="table" aria-label="Justificatifs des absences admin">
                  <thead>
                    <tr><th>Etudiant</th><th>Date</th><th>Motif</th><th>Statut</th><th>Document</th><th>Decision</th></tr>
                  </thead>
                  <tbody>
                    <?php if (!$justificationRows): ?>
                      <tr><td class="small" colspan="6">Aucun justificatif pour le moment.</td></tr>
                    <?php else: ?>
                      <?php foreach ($justificationRows as $row): ?>
                        <tr>
                          <td><?= e((string) $row["student_name"]) ?></td>
                          <td><?= e((string) $row["session_date"]) ?></td>
                          <td><?= e((string) (($row["description"] ?? "") !== "" ? $row["description"] : "Aucun pour le moment")) ?></td>
                          <td><span class="status-badge status-badge--neutral"><?= e(justification_state_label((string) ($row["review_status"] ?? ""))) ?></span></td>
                          <td>
                            <?php $documentUrl = justification_file_url((string) ($row["justification_file"] ?? "")); ?>
                            <?php if ($documentUrl): ?>
                              <a class="btn btn-ghost btn-sm" href="<?= e($documentUrl) ?>" target="_blank" rel="noopener noreferrer">Voir le document</a>
                            <?php else: ?>
                              <span class="small">Aucun pour le moment</span>
                            <?php endif; ?>
                          </td>
                          <td>
                            <?php if (($row["review_status"] ?? "") === "pending"): ?>
                              <div class="table-inline-actions">
                                <form method="post">
                                  <input type="hidden" name="action" value="review_justification"/>
                                  <input type="hidden" name="justification_id" value="<?= (int) $row["id"] ?>"/>
                                  <input type="hidden" name="decision" value="accepted"/>
                                  <button class="btn btn-success btn-sm" type="submit">Accepter</button>
                                </form>
                                <form method="post">
                                  <input type="hidden" name="action" value="review_justification"/>
                                  <input type="hidden" name="justification_id" value="<?= (int) $row["id"] ?>"/>
                                  <input type="hidden" name="decision" value="rejected"/>
                                  <button class="btn btn-danger btn-sm" type="submit">Rejeter</button>
                                </form>
                              </div>
                            <?php else: ?>
                              <span class="status-badge <?= ($row["review_status"] ?? "") === "accepted" ? "status-badge--success" : "status-badge--danger" ?>"><?= e(review_status_label((string) ($row["review_status"] ?? ""))) ?></span>
                            <?php endif; ?>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </article>
          </div>
        </section>
      </div>
    </main>
  </body>
</html>
