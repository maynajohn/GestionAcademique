<?php
declare(strict_types=1);

require_once __DIR__ . "/../../app/bootstrap.php";
require_role("student");

// Echapper les valeurs avant affichage dans le bulletin.
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}

// Profil de l'etudiant connecte : il sert a afficher l'entete du bulletin.
$studentProfileStatement = db()->prepare(
    "SELECT
        s.id,
        s.numero_etudiant AS student_code,
        s.classe_id,
        COALESCE(c.nom_classe, '') AS class_name,
        COALESCE(c.libelle_filiere, '') AS level_label,
        COALESCE(c.annee_academique, '') AS academic_year,
        u.prenom AS first_name,
        u.nom AS last_name
     FROM etudiants s
     INNER JOIN utilisateurs u ON u.id = s.utilisateur_id
     LEFT JOIN classes_academiques c ON c.id = s.classe_id
     WHERE s.utilisateur_id = :user_id
     LIMIT 1"
);
$studentProfileStatement->execute(["user_id" => (int) (current_user()["id"] ?? 0)]);
$student = $studentProfileStatement->fetch() ?: null;
$studentId = (int) ($student["id"] ?? 0);
$classId = (int) ($student["classe_id"] ?? 0);

$bulletinRows = [];
if ($studentId > 0 && $classId > 0) {
    // On charge tous les modules de la classe.
    // Si une note n'existe pas encore, la ligne reste visible et l'affichage montrera "Neant".
    $gradeStatement = db()->prepare(
        "SELECT
            m.id AS module_id,
            m.nom_module AS module_name,
            COALESCE(m.semestre, '') AS semester,
            n.note_cc AS cc_grade,
            n.note_examen AS exam_grade,
            n.moyenne AS average_grade
         FROM affectations_modules am
         INNER JOIN modules_pedagogiques m ON m.id = am.module_id
         LEFT JOIN notes n
           ON n.module_id = m.id
          AND n.etudiant_id = :student_id
         WHERE am.classe_id = :class_id
         GROUP BY m.id, m.nom_module, m.semestre, n.note_cc, n.note_examen, n.moyenne
         ORDER BY m.nom_module"
    );
    $gradeStatement->execute([
        "student_id" => $studentId,
        "class_id" => $classId,
    ]);
    $bulletinRows = $gradeStatement->fetchAll();
}

$gradeValues = [];
$validatedCount = 0;
$completeCount = 0;

foreach ($bulletinRows as &$grade) {
    // La moyenne est soit deja stockee, soit recomposee si CC et examen existent.
    $average = $grade["average_grade"] !== null
        ? (float) $grade["average_grade"]
        : (($grade["cc_grade"] !== null && $grade["exam_grade"] !== null)
            ? (((float) $grade["cc_grade"] + (float) $grade["exam_grade"]) / 2)
            : null);

    $grade["computed_average"] = $average;
    $grade["is_complete"] = $grade["cc_grade"] !== null && $grade["exam_grade"] !== null;

    if ($grade["is_complete"]) {
        $completeCount++;
    }
    if ($average !== null) {
        $gradeValues[] = $average;
        if ($average >= 10) {
            $validatedCount++;
        }
    }
}
unset($grade);

$generalAverage = $gradeValues ? array_sum($gradeValues) / count($gradeValues) : null;
$decision = $generalAverage !== null ? ($generalAverage >= 10 ? "Admis(e)" : "Ajourne(e)") : "Neant";
$mention = match (true) {
    $generalAverage === null => "Neant",
    $generalAverage >= 16 => "Tres bien",
    $generalAverage >= 14 => "Bien",
    $generalAverage >= 12 => "Assez bien",
    $generalAverage >= 10 => "Passable",
    default => "Neant",
};
$semesterLabel = $bulletinRows[0]["semester"] ?? "Aucun pour le moment";
// L'impression n'est autorisee que si toutes les lignes ont une note complete.
$printEnabled = count($bulletinRows) > 0 && $completeCount === count($bulletinRows);
?>
<!doctype html>
<html lang="fr">
  <head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1" name="viewport"/>
    <title>Releve de notes | Etudiant</title>
    <link href="../../public/css/styles.css" rel="stylesheet"/>
    <script defer src="../../public/js/script.js"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet"/>
  </head>
  <body data-notifications-title="Actualites etudiant">
    <header class="top-nav">
      <div class="container top-nav-inner">
        <div class="brand">
          <div aria-hidden="true" class="logo"></div>
          <div class="brand-title">
            <strong>NovaSphere University</strong>
            <span>Releve de notes etudiant</span>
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
          <p class="small">Consultez vos notes, vos absences et vos informations.</p>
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
                <h3>Bulletin de notes</h3>
                <p><?= e(($student["academic_year"] ?? "") !== "" ? (string) $student["academic_year"] : "Aucun pour le moment") ?> | <?= e((string) $semesterLabel) ?></p>
              </div>
              <div class="workspace-actions">
                <button class="btn btn-ghost" <?= $printEnabled ? 'onclick="window.print()"' : "disabled" ?>>Imprimer</button>
              </div>
            </div>
            <section class="bulletin-sheet bulletin-sheet--full" aria-label="Bulletin etudiant">
              <div class="bulletin-sheet__hero">
                <div>
                  <p class="bulletin-sheet__eyebrow">NovaSphere University</p>
                  <h4>Bulletin semestriel</h4>
                  <p class="small">Document academique.</p>
                </div>
                <div class="bulletin-sheet__stamp">Session normale</div>
              </div>
              <div class="bulletin-meta-grid">
                <div class="bulletin-meta-card"><span>Etudiant</span><strong><?= $student ? e(trim((string) $student["first_name"] . " " . (string) $student["last_name"])) : "Neant" ?></strong></div>
                <div class="bulletin-meta-card"><span>Numero</span><strong><?= $student && ($student["student_code"] ?? "") !== "" ? e((string) $student["student_code"]) : "Neant" ?></strong></div>
                <div class="bulletin-meta-card"><span>Formation</span><strong><?= $student && ($student["level_label"] ?? "") !== "" ? e((string) $student["level_label"]) : "Neant" ?></strong></div>
                <div class="bulletin-meta-card"><span>Classe</span><strong><?= $student && ($student["class_name"] ?? "") !== "" ? e((string) $student["class_name"]) : "Neant" ?></strong></div>
              </div>
              <div class="bulletin-summary-bar">
                <div class="bulletin-summary-bar__item"><span>Modules valides</span><strong><?= $bulletinRows ? e((string) $validatedCount) . " / " . e((string) count($bulletinRows)) : "Neant" ?></strong></div>
                <div class="bulletin-summary-bar__item"><span>Moyenne generale</span><strong><?= $generalAverage !== null ? e(number_format($generalAverage, 2)) . " / 20" : "Neant" ?></strong></div>
                <div class="bulletin-summary-bar__item"><span>Decision</span><strong><?= e($decision) ?></strong></div>
              </div>
              <div class="bulletin-table-wrap">
                <table class="bulletin-table">
                  <thead>
                    <tr>
                      <th>Module</th>
                      <th>CC</th>
                      <th>Examen</th>
                      <th>Moyenne</th>
                      <th>Resultat</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (!$bulletinRows): ?>
                      <tr><td colspan="5">Neant</td></tr>
                    <?php else: ?>
                      <?php foreach ($bulletinRows as $grade): ?>
                        <?php
                        $average = $grade["computed_average"];
                        $isValidated = $average !== null && $average >= 10;
                        ?>
                        <tr>
                          <td><?= e((string) $grade["module_name"]) ?></td>
                          <td><?= $grade["cc_grade"] !== null ? e(number_format((float) $grade["cc_grade"], 2)) . " / 20" : "Neant" ?></td>
                          <td><?= $grade["exam_grade"] !== null ? e(number_format((float) $grade["exam_grade"], 2)) . " / 20" : "Neant" ?></td>
                          <td><?= $average !== null ? e(number_format($average, 2)) . " / 20" : "Neant" ?></td>
                          <td><span class="bulletin-status <?= $isValidated ? "bulletin-status--success" : "" ?>"><?= $average !== null ? ($isValidated ? "Valide" : "Non valide") : "Neant" ?></span></td>
                        </tr>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
              <div class="bulletin-footer-note">
                <span>Mention:</span>
                <strong><?= e($mention) ?></strong>
              </div>
            </section>
          </div>
        </section>
      </div>
    </main>
  </body>
</html>
