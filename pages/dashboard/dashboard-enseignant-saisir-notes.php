<?php
declare(strict_types=1);

require_once __DIR__ . "/../../app/bootstrap.php";
require_role("teacher");

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}

function json_attr(mixed $value): string
{
    return htmlspecialchars((string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, "UTF-8");
}

$teacherStatement = db()->prepare("SELECT id FROM enseignants WHERE utilisateur_id = :user_id LIMIT 1");
$teacherStatement->execute(["user_id" => (int) (current_user()["id"] ?? 0)]);
$teacherId = (int) ($teacherStatement->fetchColumn() ?: 0);
$flash = get_flash();

if ($_SERVER["REQUEST_METHOD"] === "POST" && $teacherId > 0) {
    $moduleId = (int) ($_POST["module"] ?? 0);
    $classId = (int) ($_POST["classe"] ?? 0);
    $typeNote = (string) ($_POST["type_note"] ?? "cc");
    $notes = $_POST["notes"] ?? [];

    if ($moduleId > 0 && $classId > 0 && is_array($notes)) {
        $existingStatement = db()->prepare(
            "SELECT etudiant_id AS student_id, note_cc AS cc_grade, note_examen AS exam_grade
             FROM notes
             WHERE module_id = :module_id AND enseignant_id = :teacher_id"
        );
        $existingStatement->execute([
            "module_id" => $moduleId,
            "teacher_id" => $teacherId,
        ]);
        $existingGrades = [];
        foreach ($existingStatement->fetchAll() as $gradeRow) {
            $existingGrades[(int) $gradeRow["student_id"]] = $gradeRow;
        }

        $saveStatement = db()->prepare(
            "INSERT INTO notes (etudiant_id, module_id, enseignant_id, note_cc, note_examen, moyenne)
             VALUES (:student_id, :module_id, :teacher_id, :cc_grade, :exam_grade, :average_grade)
             ON DUPLICATE KEY UPDATE
               note_cc = VALUES(note_cc),
               note_examen = VALUES(note_examen),
               moyenne = VALUES(moyenne),
               enseignant_id = VALUES(enseignant_id)"
        );

        foreach ($notes as $studentId => $value) {
            $studentId = (int) $studentId;
            $rawValue = trim((string) $value);
            if ($studentId <= 0 || $rawValue === "") {
                continue;
            }

            $gradeValue = round((float) str_replace(",", ".", $rawValue), 2);
            $current = $existingGrades[$studentId] ?? ["cc_grade" => null, "exam_grade" => null];
            $ccGrade = $typeNote === "cc" ? $gradeValue : (($current["cc_grade"] ?? null) !== null ? (float) $current["cc_grade"] : null);
            $examGrade = $typeNote === "exam" ? $gradeValue : (($current["exam_grade"] ?? null) !== null ? (float) $current["exam_grade"] : null);
            $averageGrade = null;
            if ($ccGrade !== null && $examGrade !== null) {
                $averageGrade = round(($ccGrade + $examGrade) / 2, 2);
            } elseif ($ccGrade !== null) {
                $averageGrade = $ccGrade;
            } elseif ($examGrade !== null) {
                $averageGrade = $examGrade;
            }

            $saveStatement->execute([
                "student_id" => $studentId,
                "module_id" => $moduleId,
                "teacher_id" => $teacherId,
                "cc_grade" => $ccGrade,
                "exam_grade" => $examGrade,
                "average_grade" => $averageGrade,
            ]);
        }

        set_flash("success", "Notes enregistrees avec succes.");
        header("Location: dashboard-enseignant-saisir-notes.php");
        exit;
    }
}

$assignments = [];
if ($teacherId > 0) {
    $assignmentStatement = db()->prepare(
        "SELECT
            m.id AS module_id,
            m.nom_module AS module_name,
            c.id AS class_id,
            c.nom_classe AS class_name,
            s.id AS student_id,
            su.prenom AS first_name,
            su.nom AS last_name,
            g.note_cc AS cc_grade,
            g.note_examen AS exam_grade
         FROM affectations_modules tm
         INNER JOIN modules_pedagogiques m ON m.id = tm.module_id
         INNER JOIN classes_academiques c ON c.id = tm.classe_id
         LEFT JOIN etudiants s ON s.classe_id = c.id
         LEFT JOIN utilisateurs su ON su.id = s.utilisateur_id
         LEFT JOIN notes g ON g.etudiant_id = s.id AND g.module_id = m.id AND g.enseignant_id = tm.enseignant_id
         WHERE tm.enseignant_id = :teacher_id
         ORDER BY m.nom_module, c.nom_classe, su.prenom, su.nom"
    );
    $assignmentStatement->execute(["teacher_id" => $teacherId]);
    $assignments = $assignmentStatement->fetchAll();
}

$moduleOptions = [];
$classOptions = [];
$rosterMap = [];

foreach ($assignments as $row) {
    $moduleOptions[(int) $row["module_id"]] = $row["module_name"];
    $classOptions[(int) $row["class_id"]] = $row["class_name"];

    if ($row["student_id"] === null) {
        continue;
    }

    $key = $row["module_id"] . "|" . $row["class_id"];
    $rosterMap[$key] ??= [];
    $rosterMap[$key][] = [
        "id" => (int) $row["student_id"],
        "name" => trim($row["first_name"] . " " . $row["last_name"]),
        "cc" => $row["cc_grade"],
        "exam" => $row["exam_grade"],
    ];
}
?>
<!doctype html>
<html lang="fr">
  <head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1" name="viewport"/>
    <title>Saisir les notes | Enseignant</title>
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
            <span>Espace pedagogique enseignant</span>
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
            <div class="workspace-header">
              <div>
                <h3>Saisir les notes</h3>
                <p>Selection du module, de la classe et du type de note.</p>
              </div>
              <div class="workspace-actions">
                <a class="btn nav-ghost" href="dashboard-enseignant-modules.php">Retour</a>
              </div>
            </div>
            <form action="" class="form-shell" data-student-roster="<?= json_attr($rosterMap) ?>" data-roster-mode="notes-only" method="post">
              <?php if ($flash): ?>
                <div class="toast-note <?= ($flash["type"] ?? "") === "success" ? "toast-note--success" : "" ?>"><?= e((string) $flash["message"]) ?></div>
              <?php endif; ?>
              <div class="form-section">
                <p class="section-label">Contexte</p>
                <div class="field-grid-3">
                  <div class="field">
                    <label for="ens-module">Module</label>
                    <select data-roster-module id="ens-module" name="module">
                      <?php if (!$moduleOptions): ?>
                        <option value="">Aucun pour le moment</option>
                      <?php else: ?>
                        <option value="">Choisir un module</option>
                        <?php foreach ($moduleOptions as $moduleId => $moduleName): ?>
                          <option value="<?= e((string) $moduleId) ?>"><?= e($moduleName) ?></option>
                        <?php endforeach; ?>
                      <?php endif; ?>
                    </select>
                  </div>
                  <div class="field">
                    <label for="ens-classe">Classe</label>
                    <select data-roster-class id="ens-classe" name="classe">
                      <?php if (!$classOptions): ?>
                        <option value="">Aucun pour le moment</option>
                      <?php else: ?>
                        <option value="">Choisir une classe</option>
                        <?php foreach ($classOptions as $classId => $className): ?>
                          <option value="<?= e((string) $classId) ?>"><?= e($className) ?></option>
                        <?php endforeach; ?>
                      <?php endif; ?>
                    </select>
                  </div>
                  <div class="field">
                    <label for="ens-type-note">Type de note</label>
                    <select data-roster-type id="ens-type-note" name="type_note">
                      <option value="cc">Controle continu</option>
                      <option value="exam">Examen</option>
                    </select>
                  </div>
                </div>
              </div>
              <div class="roster-panel">
                <div>
                  <h3 data-roster-title>Selectionnez un module et une classe</h3>
                  <p class="small">Seuls les etudiants rattachés a vos affectations sont affiches ici.</p>
                </div>
                <div class="student-table-wrap">
                  <table aria-label="Tableau de saisie des notes enseignant" class="table">
                    <thead>
                      <tr>
                        <th>Etudiant</th>
                        <th>Note /20</th>
                      </tr>
                    </thead>
                    <tbody data-roster-target>
                      <tr><td class="small" colspan="2">Aucun etudiant a afficher pour le moment.</td></tr>
                    </tbody>
                  </table>
                </div>
              </div>
              <div class="form-actions">
                <a class="btn nav-ghost" href="dashboard-enseignant-modules.php">Annuler</a>
                <button class="btn btn-primary" type="submit">Enregistrer</button>
              </div>
            </form>
          </div>
        </section>
      </div>
    </main>
  </body>
</html>
