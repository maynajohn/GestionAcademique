<?php
declare(strict_types=1);

require_once __DIR__ . "/../../app/bootstrap.php";
require_role("teacher");

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}

function format_hours(?float $hours): string
{
    if ($hours === null || $hours <= 0) {
        return "0 h";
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

function justification_view_url(int $justificationId): ?string
{
    if ($justificationId <= 0) {
        return null;
    }

    return "justification-view.php?id=" . $justificationId;
}

$flash = get_flash();
$teacherLookup = db()->prepare(
    "SELECT t.id, CONCAT(u.prenom, ' ', u.nom) AS teacher_name
     FROM enseignants t
     INNER JOIN utilisateurs u ON u.id = t.utilisateur_id
     WHERE t.utilisateur_id = :user_id
     LIMIT 1"
);
$teacherLookup->execute(["user_id" => (int) (current_user()["id"] ?? 0)]);
$teacherRow = $teacherLookup->fetch() ?: null;
$teacherId = (int) ($teacherRow["id"] ?? 0);
$teacherName = (string) ($teacherRow["teacher_name"] ?? "");

$assignmentStatement = db()->prepare(
    "SELECT
        tm.id,
        tm.module_id,
        tm.classe_id AS class_id,
        m.nom_module AS module_name,
        m.semestre AS semester,
        m.volume_horaire_total AS total_hours,
        c.nom_classe AS class_name,
        COALESCE(SUM(GREATEST(TIME_TO_SEC(COALESCE(cs.heure_fin, cs.heure_debut)) - TIME_TO_SEC(cs.heure_debut), 0)) / 3600, 0) AS covered_hours
     FROM affectations_modules tm
     INNER JOIN modules_pedagogiques m ON m.id = tm.module_id
     INNER JOIN classes_academiques c ON c.id = tm.classe_id
     LEFT JOIN seances_cours cs
       ON cs.module_id = tm.module_id
      AND cs.enseignant_id = tm.enseignant_id
      AND cs.classe_id = tm.classe_id
     WHERE tm.enseignant_id = :teacher_id
     GROUP BY tm.id, tm.module_id, tm.classe_id, m.nom_module, m.semestre, m.volume_horaire_total, c.nom_classe
     ORDER BY m.nom_module, c.nom_classe"
);
$assignmentStatement->execute(["teacher_id" => $teacherId]);
$assignments = $assignmentStatement->fetchAll();

$selectedAssignmentId = (int) ($_POST["affectation_id"] ?? $_GET["affectation_id"] ?? ($assignments[0]["id"] ?? 0));
$selectedAssignment = null;
foreach ($assignments as $assignment) {
    if ((int) $assignment["id"] === $selectedAssignmentId) {
        $selectedAssignment = $assignment;
        break;
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && (string) ($_POST["action"] ?? "") === "review_justification") {
    $justificationId = (int) ($_POST["justification_id"] ?? 0);
    $decision = (string) ($_POST["decision"] ?? "");
    $redirectAssignmentId = (int) ($_POST["affectation_id"] ?? $selectedAssignmentId);

    if ($justificationId <= 0 || !in_array($decision, ["accepted", "rejected"], true)) {
        $flash = ["type" => "error", "message" => "Decision invalide."];
    } else {
        $decisionStatement = db()->prepare(
            "UPDATE justificatifs_absence aj
             INNER JOIN presences p ON p.id = aj.presence_id
             INNER JOIN seances_cours cs ON cs.id = p.seance_id
             SET aj.statut_validation = :decision,
                 aj.utilisateur_validateur_id = :validator_user_id,
                 aj.valide_le = CURRENT_TIMESTAMP
             WHERE aj.id = :justification_id
               AND cs.enseignant_id = :teacher_id"
        );
        $decisionStatement->execute([
            "decision" => $decision,
            "validator_user_id" => (int) (current_user()["id"] ?? 0),
            "justification_id" => $justificationId,
            "teacher_id" => $teacherId,
        ]);

        if ($decisionStatement->rowCount() > 0) {
            set_flash("success", $decision === "accepted" ? "Justificatif accepte avec succes." : "Justificatif refuse avec succes.");
            header("Location: dashboard-enseignant-gestion-abscences.php?affectation_id=" . $redirectAssignmentId);
            exit;
        }

        $flash = ["type" => "error", "message" => "Impossible de traiter ce justificatif."];
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && (string) ($_POST["action"] ?? "") === "enregistrer_absences" && $selectedAssignment) {
    $sessionDate = trim((string) ($_POST["date_seance"] ?? ""));
    $startTime = trim((string) ($_POST["heure_seance"] ?? ""));
    $endTime = trim((string) ($_POST["heure_fin_seance"] ?? ""));
    $presences = $_POST["presences"] ?? [];

    if ($sessionDate === "" || $startTime === "" || $endTime === "" || !is_array($presences)) {
        $flash = ["type" => "error", "message" => "Veuillez choisir la date, l'heure de debut, l'heure de fin et les presences."];
    } elseif ($endTime < $startTime) {
        $flash = ["type" => "error", "message" => "L'heure de fin doit etre superieure ou egale a l'heure de debut."];
    } else {
        try {
            $pdo = db();
            $pdo->beginTransaction();

            $sessionFind = $pdo->prepare(
                "SELECT id
                 FROM seances_cours
                 WHERE module_id = :module_id
                   AND enseignant_id = :teacher_id
                   AND classe_id = :class_id
                   AND date_seance = :session_date
                   AND heure_debut = :start_time
                 LIMIT 1"
            );
            $sessionFind->execute([
                "module_id" => (int) $selectedAssignment["module_id"],
                "teacher_id" => $teacherId,
                "class_id" => (int) $selectedAssignment["class_id"],
                "session_date" => $sessionDate,
                "start_time" => $startTime,
            ]);
            $sessionId = (int) ($sessionFind->fetchColumn() ?: 0);

            if ($sessionId <= 0) {
                $sessionInsert = $pdo->prepare(
                    "INSERT INTO seances_cours (module_id, enseignant_id, classe_id, date_seance, heure_debut, heure_fin)
                     VALUES (:module_id, :teacher_id, :class_id, :session_date, :start_time, :end_time)"
                );
                $sessionInsert->execute([
                    "module_id" => (int) $selectedAssignment["module_id"],
                    "teacher_id" => $teacherId,
                    "class_id" => (int) $selectedAssignment["class_id"],
                    "session_date" => $sessionDate,
                    "start_time" => $startTime,
                    "end_time" => $endTime,
                ]);
                $sessionId = (int) $pdo->lastInsertId();
            } else {
                $sessionUpdate = $pdo->prepare(
                    "UPDATE seances_cours
                     SET heure_fin = :end_time
                     WHERE id = :session_id"
                );
                $sessionUpdate->execute([
                    "end_time" => $endTime,
                    "session_id" => $sessionId,
                ]);
            }

            $attendanceInsert = $pdo->prepare(
                "INSERT INTO presences (seance_id, etudiant_id, statut_presence)
                 VALUES (:session_id, :student_id, :status)
                 ON DUPLICATE KEY UPDATE statut_presence = VALUES(statut_presence)"
            );

            foreach ($presences as $studentId => $status) {
                $attendanceInsert->execute([
                    "session_id" => $sessionId,
                    "student_id" => (int) $studentId,
                    "status" => $status === "absent" ? "absent" : "present",
                ]);
            }

            $pdo->commit();
            set_flash("success", "Absences enregistrees avec succes.");
            header("Location: dashboard-enseignant-gestion-abscences.php?affectation_id=" . $selectedAssignmentId);
            exit;
        } catch (Throwable $exception) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            $flash = ["type" => "error", "message" => "Impossible d'enregistrer les absences."];
        }
    }
}

$roster = [];
$absenceTotals = [];
$justifications = [];
$absenceDetails = [];

if ($selectedAssignment) {
    $rosterStatement = db()->prepare(
        "SELECT s.id, su.prenom AS first_name, su.nom AS last_name
         FROM etudiants s
         INNER JOIN utilisateurs su ON su.id = s.utilisateur_id
         WHERE s.classe_id = :class_id
         ORDER BY su.prenom, su.nom"
    );
    $rosterStatement->execute(["class_id" => (int) $selectedAssignment["class_id"]]);
    $roster = $rosterStatement->fetchAll();

    $totalsStatement = db()->prepare(
        "SELECT
            su.prenom AS first_name,
            su.nom AS last_name,
            COUNT(*) AS total_absences
         FROM presences ar
         INNER JOIN etudiants s ON s.id = ar.etudiant_id
         INNER JOIN utilisateurs su ON su.id = s.utilisateur_id
         INNER JOIN seances_cours cs ON cs.id = ar.seance_id
         WHERE cs.enseignant_id = :teacher_id
           AND cs.module_id = :module_id
           AND cs.classe_id = :class_id
           AND ar.statut_presence = 'absent'
         GROUP BY s.id, su.prenom, su.nom
         ORDER BY su.prenom, su.nom"
    );
    $totalsStatement->execute([
        "teacher_id" => $teacherId,
        "module_id" => (int) $selectedAssignment["module_id"],
        "class_id" => (int) $selectedAssignment["class_id"],
    ]);
    $absenceTotals = $totalsStatement->fetchAll();

    $justificationStatement = db()->prepare(
        "SELECT
            aj.id AS justification_id,
            CONCAT(su.prenom, ' ', su.nom) AS student_name,
            su.prenom AS first_name,
            su.nom AS last_name,
            DATE_FORMAT(cs.date_seance, '%Y-%m-%d') AS session_date,
            TIME_FORMAT(cs.heure_debut, '%H:%i') AS session_start_time,
            TIME_FORMAT(COALESCE(cs.heure_fin, cs.heure_debut), '%H:%i') AS session_end_time,
            COALESCE(aj.description, '') AS description,
            COALESCE(aj.fichier_justificatif, '') AS justification_file,
            aj.statut_validation AS review_status
         FROM justificatifs_absence aj
         INNER JOIN presences ar ON ar.id = aj.presence_id
         INNER JOIN seances_cours cs ON cs.id = ar.seance_id
         INNER JOIN etudiants s ON s.id = ar.etudiant_id
         INNER JOIN utilisateurs su ON su.id = s.utilisateur_id
         WHERE cs.enseignant_id = :teacher_id
           AND cs.module_id = :module_id
           AND cs.classe_id = :class_id
         ORDER BY cs.date_seance DESC, student_name"
    );
    $justificationStatement->execute([
        "teacher_id" => $teacherId,
        "module_id" => (int) $selectedAssignment["module_id"],
        "class_id" => (int) $selectedAssignment["class_id"],
    ]);
    $justifications = $justificationStatement->fetchAll();

    $totalsByStudent = [];
    foreach ($absenceTotals as $row) {
        $key = trim((string) $row["first_name"] . " " . (string) $row["last_name"]);
        $totalsByStudent[$key] = (int) $row["total_absences"];
    }

    foreach ($justifications as $item) {
        $key = trim((string) $item["student_name"]);
        $absenceDetails[] = [
            "first_name" => (string) $item["first_name"],
            "last_name" => (string) $item["last_name"],
            "session_date" => (string) $item["session_date"],
            "session_start_time" => (string) $item["session_start_time"],
            "session_end_time" => (string) $item["session_end_time"],
            "total_absences" => $totalsByStudent[$key] ?? 0,
            "description" => (string) (($item["description"] ?? "") !== "" ? $item["description"] : "Aucun pour le moment"),
            "review_status" => review_status_label((string) ($item["review_status"] ?? "")),
            "state_label" => justification_state_label((string) ($item["review_status"] ?? "")),
            "review_status_code" => (string) ($item["review_status"] ?? ""),
            "justification_file" => (string) (($item["justification_file"] ?? "") !== "" ? $item["justification_file"] : "Aucun pour le moment"),
            "justification_url" => justification_view_url((int) ($item["justification_id"] ?? 0)),
            "justification_id" => (int) ($item["justification_id"] ?? 0),
        ];
    }

    $studentsWithJustification = array_map(
        static fn(array $item): string => trim((string) $item["student_name"]),
        $justifications
    );

    foreach ($absenceTotals as $row) {
        $key = trim((string) $row["first_name"] . " " . (string) $row["last_name"]);
        if (in_array($key, $studentsWithJustification, true)) {
            continue;
        }

        $absenceDetails[] = [
            "first_name" => (string) $row["first_name"],
            "last_name" => (string) $row["last_name"],
            "session_date" => "Aucun pour le moment",
            "session_start_time" => "Aucun pour le moment",
            "session_end_time" => "Aucun pour le moment",
            "total_absences" => (int) $row["total_absences"],
            "description" => "Aucun pour le moment",
            "review_status" => "Aucun pour le moment",
            "state_label" => "Aucun pour le moment",
            "review_status_code" => "",
            "justification_file" => "Aucun pour le moment",
            "justification_url" => null,
            "justification_id" => 0,
        ];
    }
}
?>
<!doctype html>
<html lang="fr">
  <head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1" name="viewport"/>
    <title>Gestion des absences | Enseignant</title>
    <link href="../../public/css/styles.css" rel="stylesheet"/>
    <script defer src="../../public/js/script.js"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet"/>
  </head>
  <body class="teacher-course-attendance-page">
    <header class="top-nav">
      <div class="container top-nav-inner">
        <div class="brand">
          <div aria-hidden="true" class="logo"></div>
          <div class="brand-title">
            <strong>NovaSphere University</strong>
            <span>Presence en cours et suivi semestriel</span>
          </div>
        </div>
        <div class="nav-actions">
          <span class="pill"><i class="fa-solid fa-user-tie"></i> Enseignant</span>
          <a class="btn btn-ghost" href="../logout.php">Deconnexion</a>
        </div>
      </div>
    </header>
    <main class="page">
      <div class="container dashboard-layout">
        <aside class="card sidebar">
          <div class="section-title">Espace Enseignant</div>
          <p class="small">Acces rapide aux classes, modules, absences et saisie des notes.</p>
          <nav aria-label="Menu enseignant" class="nav-list">
            <a class="nav-item" href="dashboard-enseignant.php"><div class="left"><i class="fa-solid fa-house icon yellow"></i><strong>Accueil</strong></div><span class="tag">Vue</span></a>
            <a class="nav-item" href="dashboard-enseignant-liste-etudiants.php"><div class="left"><i class="fa-solid fa-users icon primary"></i><strong>Etudiants</strong></div><span class="tag">Suivi</span></a>
            <a class="nav-item" href="dashboard-enseignant-modules.php"><div class="left"><i class="fa-solid fa-book-open icon green"></i><strong>Modules</strong></div><span class="tag">Cours</span></a>
            <a class="nav-item" href="dashboard-enseignant-gestion-abscences.php"><div class="left"><i class="fa-solid fa-calendar-check icon cyan"></i><strong>Presence</strong></div><span class="tag">Gestion</span></a>
            <a class="nav-item" href="dashboard-enseignant-saisir-notes.php"><div class="left"><i class="fa-solid fa-pen-to-square icon primary"></i><strong>Notes</strong></div><span class="tag">Evaluation</span></a>
            <a class="nav-item" href="dashboard-enseignant-informations.php"><div class="left"><i class="fa-solid fa-id-card icon green"></i><strong>Compte</strong></div><span class="tag">Compte</span></a>
          </nav>
        </aside>
        <section class="card main">
          <div class="workspace-stack">
            <?php if ($flash): ?>
              <div class="toast-note <?= ($flash["type"] ?? "") === "success" ? "toast-note--success" : "toast-note--danger" ?>"><?= e((string) $flash["message"]) ?></div>
            <?php endif; ?>
            <div class="workspace-header">
              <div>
                <h3>Gestion des absences de cours</h3>
                <p>Seuls vos modules affectes sont proposes ici.</p>
              </div>
            </div>
            <div class="summary-grid attendance-summary-grid attendance-summary-grid--six">
              <div class="summary-card"><span>Professeur</span><strong><?= e($teacherName !== "" ? $teacherName : "0") ?></strong></div>
              <div class="summary-card"><span>Module</span><strong><?= e((string) ($selectedAssignment["module_name"] ?? "0")) ?></strong></div>
              <div class="summary-card"><span>Classe</span><strong><?= e((string) ($selectedAssignment["class_name"] ?? "0")) ?></strong></div>
              <div class="summary-card"><span>Semestre</span><strong><?= e((string) ($selectedAssignment["semester"] ?? "0")) ?></strong></div>
              <div class="summary-card"><span>Etudiants</span><strong><?= e((string) count($roster)) ?></strong></div>
              <div class="summary-card"><span>Nombre d'absents</span><strong><?= e((string) array_sum(array_map(static fn(array $row): int => (int) $row["total_absences"], $absenceTotals))) ?></strong></div>
            </div>
            <form class="form-shell" method="get">
              <div class="form-section">
                <div class="field-grid-3">
                  <div class="field">
                    <label for="affectation_id">Cours affecte</label>
                    <select id="affectation_id" name="affectation_id" onchange="this.form.submit()">
                      <?php if (!$assignments): ?>
                        <option value="">Aucun pour le moment</option>
                      <?php else: ?>
                        <?php foreach ($assignments as $assignment): ?>
                          <option value="<?= (int) $assignment["id"] ?>" <?= (int) $assignment["id"] === $selectedAssignmentId ? "selected" : "" ?>>
                            <?= e((string) $assignment["module_name"] . " - " . (string) $assignment["class_name"]) ?>
                          </option>
                        <?php endforeach; ?>
                      <?php endif; ?>
                    </select>
                  </div>
                </div>
              </div>
            </form>
            <form class="form-shell" method="post">
              <input name="action" type="hidden" value="enregistrer_absences"/>
              <input name="affectation_id" type="hidden" value="<?= (int) $selectedAssignmentId ?>"/>
              <div class="form-section">
                <div class="field-grid-3">
                  <div class="field">
                    <label for="date_seance">Date</label>
                    <input id="date_seance" name="date_seance" required type="date" value="<?= e((string) ($_POST["date_seance"] ?? date("Y-m-d"))) ?>"/>
                  </div>
                  <div class="field">
                    <label for="heure_seance">Heure de debut</label>
                    <input id="heure_seance" name="heure_seance" required type="time" value="<?= e((string) ($_POST["heure_seance"] ?? date("H:i"))) ?>"/>
                  </div>
                  <div class="field">
                    <label for="heure_fin_seance">Heure de fin</label>
                    <input id="heure_fin_seance" name="heure_fin_seance" required type="time" value="<?= e((string) ($_POST["heure_fin_seance"] ?? date("H:i", strtotime("+1 hour")))) ?>"/>
                  </div>
                </div>
              </div>
              <article class="info-card attendance-table-card">
                <div class="attendance-hero-top">
                  <div>
                    <p class="section-label">Appel</p>
                    <h4>Liste des etudiants</h4>
                  </div>
                </div>
                <div class="student-table-wrap">
                  <table aria-label="Liste des presences enseignant" class="table">
                    <thead>
                      <tr><th>Prenom</th><th>Nom</th><th>Presence</th></tr>
                    </thead>
                    <tbody>
                      <?php if (!$roster): ?>
                        <tr><td class="small" colspan="3">Aucun etudiant pour le moment.</td></tr>
                      <?php else: ?>
                        <?php foreach ($roster as $student): ?>
                          <tr>
                            <td><?= e((string) $student["first_name"]) ?></td>
                            <td><?= e((string) $student["last_name"]) ?></td>
                            <td>
                              <select name="presences[<?= (int) $student["id"] ?>]">
                                <option value="present">Present</option>
                                <option value="absent">Absent</option>
                              </select>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      <?php endif; ?>
                    </tbody>
                  </table>
                </div>
                <div class="form-actions">
                  <button class="btn btn-primary" type="submit">Enregistrer les absences</button>
                </div>
              </article>
            </form>
            <article class="info-card absence-summary-panel">
              <div class="attendance-hero-top">
                <div>
                  <p class="section-label">Suivi detaille</p>
                  <h4>Absences cumulees et justificatifs</h4>
                </div>
              </div>
              <div class="student-table-wrap">
                <table class="table">
                  <thead>
                    <tr><th>Prenom</th><th>Nom</th><th>Date</th><th>Debut</th><th>Fin</th><th>Total</th><th>Motif</th><th>Statut</th><th>Document</th><th>Decision</th></tr>
                  </thead>
                  <tbody>
                    <?php if (!$absenceDetails): ?>
                      <tr><td class="small" colspan="10">Aucune absence pour le moment.</td></tr>
                    <?php else: ?>
                      <?php foreach ($absenceDetails as $row): ?>
                        <?php $documentTemplateId = "teacher-document-" . (int) ($row["justification_id"] ?? 0) . "-" . md5((string) $row["session_date"] . "|" . (string) $row["first_name"] . "|" . (string) $row["last_name"]); ?>
                        <tr>
                          <td><?= e((string) $row["first_name"]) ?></td>
                          <td><?= e((string) $row["last_name"]) ?></td>
                          <td><?= e((string) $row["session_date"]) ?></td>
                          <td><?= e((string) $row["session_start_time"]) ?></td>
                          <td><?= e((string) $row["session_end_time"]) ?></td>
                          <td><?= e((string) $row["total_absences"]) ?></td>
                          <td><?= e((string) $row["description"]) ?></td>
                          <td><span class="status-badge status-badge--neutral"><?= e((string) $row["state_label"]) ?></span></td>
                          <td>
                            <?php if (!empty($row["justification_url"])): ?>
                              <button class="btn btn-ghost btn-sm" data-document-template="<?= e($documentTemplateId) ?>" data-modal-action="document" data-modal-title="Consultation du justificatif" type="button">Consulter</button>
                            <?php else: ?>
                              <?= e((string) $row["justification_file"]) ?>
                            <?php endif; ?>
                          </td>
                          <td>
                            <?php if ((int) ($row["justification_id"] ?? 0) > 0 && ($row["review_status_code"] ?? "") === "pending"): ?>
                              <div class="table-inline-actions">
                                <form method="post">
                                  <input type="hidden" name="action" value="review_justification"/>
                                  <input type="hidden" name="affectation_id" value="<?= (int) $selectedAssignmentId ?>"/>
                                  <input type="hidden" name="justification_id" value="<?= (int) $row["justification_id"] ?>"/>
                                  <input type="hidden" name="decision" value="accepted"/>
                                  <button class="btn btn-success btn-sm" type="submit">Accepter</button>
                                </form>
                                <form method="post">
                                  <input type="hidden" name="action" value="review_justification"/>
                                  <input type="hidden" name="affectation_id" value="<?= (int) $selectedAssignmentId ?>"/>
                                  <input type="hidden" name="justification_id" value="<?= (int) $row["justification_id"] ?>"/>
                                  <input type="hidden" name="decision" value="rejected"/>
                                  <button class="btn btn-danger btn-sm" type="submit">Rejeter</button>
                                </form>
                              </div>
                            <?php else: ?>
                              <span class="small">Aucune action</span>
                            <?php endif; ?>
                          </td>
                        </tr>
                        <?php if (!empty($row["justification_url"])): ?>
                          <template id="<?= e($documentTemplateId) ?>">
                            <div class="document-modal">
                              <div class="document-meta">
                                <div class="document-meta-card"><span>Etudiant</span><strong><?= e((string) $row["first_name"] . " " . (string) $row["last_name"]) ?></strong></div>
                                <div class="document-meta-card"><span>Date</span><strong><?= e((string) $row["session_date"]) ?></strong></div>
                                <div class="document-meta-card"><span>Debut</span><strong><?= e((string) $row["session_start_time"]) ?></strong></div>
                                <div class="document-meta-card"><span>Fin</span><strong><?= e((string) $row["session_end_time"]) ?></strong></div>
                                <div class="document-meta-card"><span>Decision</span><strong><?= e((string) $row["review_status"]) ?></strong></div>
                              </div>
                              <div class="document-viewer">
                                <iframe src="<?= e((string) $row["justification_url"]) ?>" title="Justificatif de l'etudiant"></iframe>
                              </div>
                              <div class="document-modal__actions">
                                <a class="btn btn-ghost" href="<?= e((string) $row["justification_url"]) ?>" rel="noopener noreferrer" target="_blank">Ouvrir dans un onglet</a>
                              </div>
                            </div>
                          </template>
                        <?php endif; ?>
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
