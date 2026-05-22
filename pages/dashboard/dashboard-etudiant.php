<?php
declare(strict_types=1);

require_once __DIR__ . "/../../app/bootstrap.php";
require_role("student");

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}

$studentStatement = db()->prepare(
    "SELECT s.id, s.classe_id AS class_id, COALESCE(c.nom_classe, '') AS class_name
     FROM etudiants s
     LEFT JOIN classes_academiques c ON c.id = s.classe_id
     WHERE s.utilisateur_id = :user_id
     LIMIT 1"
);
$studentStatement->execute(["user_id" => (int) current_user()["id"]]);
$student = $studentStatement->fetch() ?: ["id" => 0, "class_id" => 0, "class_name" => ""];

$studentId = (int) ($student["id"] ?? 0);
$classId = (int) ($student["class_id"] ?? 0);
$notificationFeed = build_dashboard_notifications(db(), current_user() ?? []);

$modules = [];
$grades = [];
$absences = [];
$scheduleRows = [];
$scheduleDays = ["Lundi", "Mardi", "Mercredi", "Jeudi", "Vendredi", "Samedi"];
$scheduleSlots = ["08:45 - 12:00", "12:00 - 13:30", "13:30 - 16:45"];
$scheduleMatrix = [];
$averageLabel = "0 / 20";
$validatedCount = 0;
$absenceCount = 0;
$pendingJustifications = 0;
$availableGradeCount = 0;

if ($classId > 0) {
    $moduleStatement = db()->prepare(
        "SELECT DISTINCT
            m.nom_module AS module_name,
            COALESCE(m.horaire_principal, '') AS horaire_principal,
            COALESCE(m.jours_de_cours, '') AS jours_de_cours
         FROM affectations_modules tm
         INNER JOIN modules_pedagogiques m ON m.id = tm.module_id
         WHERE tm.classe_id = :class_id
         ORDER BY m.nom_module"
    );
    $moduleStatement->execute(["class_id" => $classId]);
    $modules = $moduleStatement->fetchAll();

    $scheduleRows = $modules;
}

foreach ($scheduleRows as $module) {
    $timeRange = trim((string) ($module["horaire_principal"] ?? ""));
    $days = array_filter(array_map("trim", explode(",", (string) ($module["jours_de_cours"] ?? ""))));

    $slotLabel = "08:45 - 12:00";
    if ($timeRange !== "") {
        $start = trim((string) (explode("-", $timeRange)[0] ?? ""));
        if ($start !== "" && strcmp($start, "12:00") >= 0) {
            $slotLabel = "13:30 - 16:45";
        }
    }

    foreach ($days as $day) {
        if (!in_array($day, $scheduleDays, true)) {
            continue;
        }

        $scheduleMatrix[$slotLabel][$day][] = [
            "module_name" => (string) $module["module_name"],
        ];
    }
}

if ($studentId > 0) {
    $gradesStatement = db()->prepare(
        "SELECT m.nom_module AS module_name, g.note_cc AS cc_grade, g.note_examen AS exam_grade, g.moyenne AS average_grade
         FROM notes g
         INNER JOIN modules_pedagogiques m ON m.id = g.module_id
         WHERE g.etudiant_id = :student_id
         ORDER BY g.mis_a_jour_le DESC, m.nom_module"
    );
    $gradesStatement->execute(["student_id" => $studentId]);
    $grades = $gradesStatement->fetchAll();

    $absenceStatement = db()->prepare(
        "SELECT
            m.nom_module AS module_name,
            cs.date_seance AS session_date,
            aj.statut_validation AS review_status
         FROM presences ar
         INNER JOIN seances_cours cs ON cs.id = ar.seance_id
         INNER JOIN modules_pedagogiques m ON m.id = cs.module_id
         LEFT JOIN justificatifs_absence aj ON aj.presence_id = ar.id
         WHERE ar.etudiant_id = :student_id
           AND ar.statut_presence = 'absent'
         ORDER BY cs.date_seance DESC"
    );
    $absenceStatement->execute(["student_id" => $studentId]);
    $absences = $absenceStatement->fetchAll();
}

if ($grades) {
    $averages = array_values(array_filter(array_map(static fn(array $row): float => (float) ($row["average_grade"] ?? 0), $grades), static fn(float $value): bool => $value > 0));
    if ($averages) {
        $averageLabel = number_format(array_sum($averages) / count($averages), 2) . " / 20";
    }

    foreach ($grades as $grade) {
        if ((float) ($grade["average_grade"] ?? 0) > 0) {
            $availableGradeCount++;
        }
        if ((float) ($grade["average_grade"] ?? 0) >= 10) {
            $validatedCount++;
        }
    }
}

$absenceCount = count($absences);
foreach ($absences as $absence) {
    if (($absence["review_status"] ?? "") === "pending") {
        $pendingJustifications++;
    }
}

?>
<!doctype html>
<html lang="fr">
  <head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1" name="viewport"/>
    <title>Dashboard Etudiant | NovaSphere University</title>
    <link href="../../public/css/styles.css" rel="stylesheet"/>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet"/>
    <script defer src="../../public/js/script.js"></script>
  </head>
  <body class="dashboard-home" data-notifications='<?= e((string) json_encode($notificationFeed["items"] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>' data-notifications-title="<?= e((string) ($notificationFeed["title"] ?? "Notifications etudiant")) ?>">
    <header class="top-nav">
      <div class="container top-nav-inner">
        <div class="brand">
          <div aria-hidden="true" class="logo"></div>
          <div class="brand-title">
            <strong>NovaSphere University</strong>
            <span>Espace personnel etudiant</span>
          </div>
        </div>
        <div class="nav-actions">
          <span class="pill"><i class="fa-solid fa-user-graduate"></i> Etudiant</span>
          <a class="btn btn-ghost" href="../logout.php">Deconnexion</a>
        </div>
      </div>
    </header>
    <main class="page">
      <div class="container dashboard-layout">
        <aside class="card sidebar">
          <div class="section-title">Mon espace</div>
          <p class="small">Consultez vos informations, resultats et suivi de presence en un coup d'oeil.</p>
          <nav aria-label="Menu etudiant" class="nav-list">
            <a class="nav-item" href="dashboard-etudiant.php"><div class="left"><i class="fa-solid fa-house icon yellow"></i><strong>Accueil</strong></div><span class="tag">Vue</span></a>
            <a class="nav-item" href="dashboard-etudiant-releve.php"><div class="left"><i class="fa-solid fa-chart-line icon primary"></i><strong>Releve de notes</strong></div><span class="tag">Resultats</span></a>
            <a class="nav-item" href="dashboard-etudiant-abscences.php"><div class="left"><i class="fa-solid fa-calendar-days icon cyan"></i><strong>Absences</strong></div><span class="tag">Presence</span></a>
          </nav>
        </aside>
        <section class="card main">
          <div class="workspace-stack">
            <div class="workspace-header">
                <div>
                  <h3>Accueil etudiant</h3>
                  <p>Vue generale de vos modules, notes et absences.</p>
                </div>
              <div class="workspace-actions">
                <a class="btn btn-ghost" href="dashboard-etudiant-releve.php">Voir mes resultats</a>
                <a class="btn btn-ghost" href="dashboard-etudiant-abscences.php">Voir mes absences</a>
              </div>
            </div>
            <div class="summary-grid">
              <div class="summary-card"><span>Moyenne generale</span><strong><?= e($averageLabel) ?></strong></div>
              <div class="summary-card"><span>Modules valides</span><strong><?= e((string) $validatedCount) ?></strong></div>
              <div class="summary-card"><span>Absences</span><strong><?= e((string) $absenceCount) ?></strong></div>
              <div class="summary-card"><span>Justificatifs en attente</span><strong><?= e((string) $pendingJustifications) ?></strong></div>
            </div>
            <div class="record-grid student-dashboard-grid">
              <article class="dashboard-glance-card student-timetable-card">
                <div class="dashboard-card-top">
                  <div>
                    <p class="section-label">Emploi du temps</p>
                    <h4>Organisation hebdomadaire</h4>
                  </div>
                </div>
                <div class="timetable-wrap">
                  <table class="timetable-table" aria-label="Emploi du temps etudiant">
                    <thead>
                      <tr>
                        <th>Heures</th>
                        <?php foreach ($scheduleDays as $day): ?>
                          <th><?= e($day) ?></th>
                        <?php endforeach; ?>
                      </tr>
                    </thead>
                    <tbody>
                      <?php if (!$scheduleSlots): ?>
                        <tr><td class="small" colspan="<?= count($scheduleDays) + 1 ?>">Aucun cours pour le moment.</td></tr>
                      <?php else: ?>
                        <?php foreach ($scheduleSlots as $slot): ?>
                          <tr>
                            <th><?= e($slot) ?></th>
                            <?php foreach ($scheduleDays as $day): ?>
                              <?php
                              $isPause = $slot === "12:00 - 13:30";
                              $items = $scheduleMatrix[$slot][$day] ?? [];
                              ?>
                              <td>
                                <?php if ($isPause): ?>
                                  <span class="timetable-break">Pause</span>
                                <?php elseif (!$items): ?>
                                  <span class="timetable-empty">-</span>
                                <?php else: ?>
                                  <?php foreach ($items as $item): ?>
                                    <div class="timetable-course"><?= e((string) $item["module_name"]) ?></div>
                                  <?php endforeach; ?>
                                <?php endif; ?>
                              </td>
                            <?php endforeach; ?>
                          </tr>
                        <?php endforeach; ?>
                      <?php endif; ?>
                    </tbody>
                  </table>
                </div>
              </article>
            </div>
          </div>
        </section>
      </div>
    </main>
  </body>
</html>
