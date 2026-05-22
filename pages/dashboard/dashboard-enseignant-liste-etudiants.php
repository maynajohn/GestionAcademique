<?php
declare(strict_types=1);
require_once __DIR__ . "/../../app/bootstrap.php";
require_role("teacher");
/** @var array<string,string>|null $flash */
$flash = get_flash();

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}

$teacherId = 0;
$stmt = db()->prepare("SELECT id FROM enseignants WHERE utilisateur_id = :user_id LIMIT 1");
$stmt->execute(["user_id" => (int) (current_user()["id"] ?? 0)]);
$teacherId = (int) ($stmt->fetchColumn() ?: 0);

$teacherAssignments = [];
$students = [];
if ($teacherId > 0) {
    $assignmentStmt = db()->prepare(
        "SELECT
            am.id,
            am.module_id,
            m.nom_module AS module_name,
            am.classe_id AS class_id,
            c.nom_classe AS class_name
         FROM affectations_modules am
         INNER JOIN modules_pedagogiques m ON m.id = am.module_id
         INNER JOIN classes_academiques c ON c.id = am.classe_id
         WHERE am.enseignant_id = :teacher_id
         ORDER BY m.nom_module, c.nom_classe"
    );
    $assignmentStmt->execute(["teacher_id" => $teacherId]);
    $teacherAssignments = $assignmentStmt->fetchAll();

    $stmt = db()->prepare(
        "SELECT
            s.id,
            s.numero_etudiant AS student_code,
            COALESCE(u.email, '') AS email,
            u.prenom AS first_name,
            u.nom AS last_name,
            m.id AS module_id,
            COALESCE(m.nom_module, '') AS module_name,
            COALESCE(c.nom_classe, '') AS class_name,
            COALESCE(n.note_cc, 0) AS cc_grade,
            COALESCE(n.note_examen, 0) AS exam_grade,
            COALESCE(n.moyenne, 0) AS average_grade,
            COALESCE(SUM(CASE WHEN p.statut_presence = 'absent' THEN 1 ELSE 0 END), 0) AS absences
         FROM affectations_modules am
         INNER JOIN modules_pedagogiques m ON m.id = am.module_id
         INNER JOIN classes_academiques c ON c.id = am.classe_id
         INNER JOIN etudiants s ON s.classe_id = c.id
         INNER JOIN utilisateurs u ON u.id = s.utilisateur_id
         LEFT JOIN notes n ON n.etudiant_id = s.id AND n.module_id = m.id AND n.enseignant_id = am.enseignant_id
         LEFT JOIN seances_cours sc
           ON sc.module_id = m.id
          AND sc.enseignant_id = am.enseignant_id
          AND sc.classe_id = am.classe_id
         LEFT JOIN presences p
           ON p.seance_id = sc.id
          AND p.etudiant_id = s.id
         WHERE am.enseignant_id = :teacher_id
         GROUP BY s.id, s.numero_etudiant, u.email, u.prenom, u.nom, m.id, m.nom_module, c.nom_classe, n.note_cc, n.note_examen, n.moyenne
         ORDER BY m.nom_module, c.nom_classe, u.prenom, u.nom"
    );
    $stmt->execute(["teacher_id" => $teacherId]);
    $students = $stmt->fetchAll();
}

$studentCount = count($students);
$averageValues = [];
$absenceCount = 0;
$moduleSet = [];

foreach ($students as $student) {
    if (($student["module_name"] ?? "") !== "") {
        $moduleSet[$student["module_name"]] = true;
    }

    if ((float) $student["average_grade"] > 0) {
        $averageValues[] = (float) $student["average_grade"];
    }

    if ((int) $student["absences"] > 0) {
        $absenceCount += (int) $student["absences"];
    }
}

$globalAverage = $averageValues ? number_format(array_sum($averageValues) / count($averageValues), 2) . " / 20" : "0 / 20";
$moduleCount = count($moduleSet);
$moduleFilters = [];
foreach ($teacherAssignments as $assignment) {
    $moduleName = (string) ($assignment["module_name"] ?? "");
    if ($moduleName !== "") {
        $moduleFilters[$moduleName] = true;
    }
}
$moduleFilters = array_keys($moduleFilters);
?>
<!doctype html>
<html lang="fr">
  <head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1" name="viewport"/>
    <title>Liste etudiants | Enseignant</title>
    <link href="../../public/css/styles.css" rel="stylesheet"/>
    <script defer src="../../public/js/script.js"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet"/>
  </head>
  <body>
    <header class="top-nav">
      <div class="container top-nav-inner">
        <div class="brand">
          <div aria-hidden="true" class="logo"></div>
          <div class="brand-title">
            <strong>NovaSphere University</strong>
            <span>Suivi des etudiants</span>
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
          </nav>
        </aside>
        <section class="card main">
          <div class="workspace-stack">
            <?php if ($flash): ?>
              <div class="toast-note <?= ($flash["type"] ?? "") === "success" ? "toast-note--success" : ((in_array(($flash["type"] ?? ""), ["danger", "delete", "error"], true)) ? "toast-note--danger" : "") ?>"><?= e($flash["message"]) ?></div>
            <?php endif; ?>
            <div class="student-hero">
              <div class="student-hero-top">
                <div>
                  <h3>Mes etudiants</h3>
                  <p>Etudiants lies a vos modules et a vos classes.</p>
                </div>
              </div>
              <div class="student-kpis">
                <article class="student-kpi">
                  <strong><?= e((string) $studentCount) ?></strong>
                  <span>Etudiants rattaches</span>
                </article>
                <article class="student-kpi">
                  <strong><?= e((string) $moduleCount) ?></strong>
                  <span>Modules concernes</span>
                </article>
                <article class="student-kpi">
                  <strong><?= e($globalAverage) ?></strong>
                  <span>Moyenne generale</span>
                </article>
              </div>
            </div>
            <section class="panel">
              <div class="workspace-header">
                <div>
                  <h3>Mes etudiants</h3>
                  <p>Liste par module et par classe.</p>
                </div>
                <div class="workspace-actions">
                  <a class="btn btn-ghost btn-add" href="dashboard-enseignant-ajouter-etudiant.php"><i class="fa-solid fa-user-plus"></i> Ajouter</a>
                </div>
              </div>
              <div class="list-toolbar">
                <div class="list-toolbar-actions">
                  <button class="btn nav-ghost" type="button"><i class="fa-solid fa-magnifying-glass"></i> Rechercher</button>
                </div>
              </div>
              <?php if ($moduleFilters): ?>
                <div class="module-switcher" data-segment-filter="module_name">
                  <button class="btn module-trigger is-active" data-segment-value="" type="button">Tous les modules</button>
                  <?php foreach ($moduleFilters as $moduleFilter): ?>
                    <button class="btn module-trigger" data-segment-value="<?= e($moduleFilter) ?>" type="button"><?= e($moduleFilter) ?></button>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
              <div class="student-table-wrap">
                <table aria-label="Liste enseignant etudiants" class="table">
                  <thead>
                    <tr>
                      <th>Etudiant</th>
                      <th>Module</th>
                      <th>CC</th>
                      <th>Examen</th>
                      <th>Moyenne</th>
                      <th>Absences</th>
                      <th style="text-align:right;">Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (!$students): ?>
                      <tr><td class="small" colspan="7">Aucun pour le moment.</td></tr>
                    <?php else: ?>
                      <?php foreach ($students as $student): ?>
                        <?php
                        $fullName = trim($student["first_name"] . " " . $student["last_name"]);
                        $editFields = [
                          ["key" => "first_name", "label" => "Prenom", "value" => $student["first_name"]],
                          ["key" => "last_name", "label" => "Nom", "value" => $student["last_name"]],
                          ["key" => "email", "label" => "Email", "inputType" => "email", "value" => $student["email"]],
                          ["key" => "module_name", "label" => "Module", "value" => $student["module_name"], "inputType" => "text", "readonly" => true],
                          ["key" => "cc_grade", "label" => "CC", "value" => (float) $student["cc_grade"] > 0 ? (string) $student["cc_grade"] : "Neant"],
                          ["key" => "exam_grade", "label" => "Examen", "value" => (float) $student["exam_grade"] > 0 ? (string) $student["exam_grade"] : "Neant"],
                        ];
                        $templateId = "student-teacher-" . (int) $student["id"];
                        ?>
                        <tr data-record data-segment="module_name:<?= e($student["module_name"] !== "" ? $student["module_name"] : "Aucun pour le moment") ?>">
                          <td data-field="student_name"><?= e($fullName) ?></td>
                          <td data-field="module_name"><?= e($student["module_name"] !== "" ? $student["module_name"] : "Aucun pour le moment") ?></td>
                          <td data-field="cc_grade"><?= (float) $student["cc_grade"] > 0 ? e((string) $student["cc_grade"]) : "Neant" ?></td>
                          <td data-field="exam_grade"><?= (float) $student["exam_grade"] > 0 ? e((string) $student["exam_grade"]) : "Neant" ?></td>
                          <td data-field="average_grade"><?= (float) $student["average_grade"] > 0 ? e((string) $student["average_grade"]) : "Neant" ?></td>
                          <td data-field="absences"><?= (int) $student["absences"] ?></td>
                          <td>
                            <div class="student-row-actions">
                              <button class="btn btn-info btn-sm" data-modal-action="profile" data-modal-title="Profil etudiant" data-profile-template="<?= e($templateId) ?>" type="button"><i class="fa-solid fa-eye"></i></button>
                              <button class="btn btn-secondary btn-sm" data-edit-fields="<?= htmlspecialchars((string) json_encode($editFields, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, "UTF-8") ?>" data-modal-action="edit" data-modal-title="Modifier l'etudiant" data-save-url="dashboard-actions.php" data-save-action="update_student_teacher" data-extra='<?= htmlspecialchars((string) json_encode(["student_id" => (int) $student["id"], "module_id" => (int) $student["module_id"]], JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, "UTF-8") ?>' type="button"><i class="fa-solid fa-pen-to-square"></i></button>
                              <button class="btn btn-danger btn-sm" data-delete-label="<?= e($fullName !== "" ? $fullName : "cet etudiant") ?>" data-modal-action="delete" data-save-url="dashboard-actions.php" data-delete-action="delete_student_teacher" data-extra='<?= htmlspecialchars((string) json_encode(["student_id" => (int) $student["id"]], JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, "UTF-8") ?>' type="button"><i class="fa-solid fa-trash"></i></button>
                            </div>
                          </td>
                        </tr>
                        <template id="<?= e($templateId) ?>">
                          <article class="record-card">
                            <div class="record-head">
                              <div class="record-identity">
                                <div class="record-avatar"><i class="fa-solid fa-user-graduate"></i></div>
                                <div>
                                  <h4><?= e($fullName !== "" ? $fullName : "Aucun pour le moment") ?></h4>
                                  <small><?= e($student["email"] !== "" ? $student["email"] : "Aucun pour le moment") ?></small>
                                </div>
                              </div>
                              <span class="record-chip"><?= e($student["module_name"] !== "" ? $student["module_name"] : "Aucun pour le moment") ?></span>
                            </div>
                            <div class="record-metrics">
                              <div class="metric-card"><span>Code etudiant</span><strong><?= e($student["student_code"] !== "" ? $student["student_code"] : "Aucun pour le moment") ?></strong></div>
                              <div class="metric-card"><span>Module</span><strong><?= e($student["module_name"] !== "" ? $student["module_name"] : "Aucun pour le moment") ?></strong></div>
                              <div class="metric-card"><span>CC</span><strong><?= (float) $student["cc_grade"] > 0 ? e((string) $student["cc_grade"]) : "Neant" ?></strong></div>
                              <div class="metric-card"><span>Examen</span><strong><?= (float) $student["exam_grade"] > 0 ? e((string) $student["exam_grade"]) : "Neant" ?></strong></div>
                              <div class="metric-card"><span>Moyenne</span><strong><?= (float) $student["average_grade"] > 0 ? e((string) $student["average_grade"]) : "Neant" ?></strong></div>
                              <div class="metric-card"><span>Absences</span><strong><?= e((string) ((int) $student["absences"])) ?></strong></div>
                            </div>
                          </article>
                        </template>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </section>
          </div>
        </section>
      </div>
    </main>
  </body>
</html>
