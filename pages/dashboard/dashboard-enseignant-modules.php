<?php
declare(strict_types=1);

require_once __DIR__ . "/../../app/bootstrap.php";
require_role("teacher");

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}

$teacherStatement = db()->prepare("SELECT id FROM enseignants WHERE utilisateur_id = :user_id LIMIT 1");
$teacherStatement->execute(["user_id" => (int) (current_user()["id"] ?? 0)]);
$teacherId = (int) ($teacherStatement->fetchColumn() ?: 0);

$modules = [];

if ($teacherId > 0) {
    $moduleStatement = db()->prepare(
        "SELECT
            am.id,
            m.nom_module AS module_name,
            m.semestre AS semester,
            COALESCE(m.horaire_principal, '') AS horaire_principal,
            COALESCE(m.jours_de_cours, '') AS jours_de_cours,
            COALESCE(c.nom_classe, '') AS class_name,
            COUNT(DISTINCT s.id) AS total_students
         FROM affectations_modules am
         INNER JOIN modules_pedagogiques m ON m.id = am.module_id
         INNER JOIN classes_academiques c ON c.id = am.classe_id
         LEFT JOIN etudiants s ON s.classe_id = am.classe_id
         WHERE am.enseignant_id = :teacher_id
         GROUP BY am.id, m.nom_module, m.semestre, m.horaire_principal, m.jours_de_cours, c.nom_classe
         ORDER BY m.nom_module, c.nom_classe"
    );
    $moduleStatement->execute(["teacher_id" => $teacherId]);
    $modules = $moduleStatement->fetchAll();
}
?>
<!doctype html>
<html lang="fr">
  <head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1" name="viewport"/>
    <title>Mes modules | Enseignant</title>
    <link href="../../public/css/styles.css" rel="stylesheet"/>
    <script defer src="../../public/js/script.js"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet"/>
  </head>
  <body class="teacher-modules-page">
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
                  <h3>Mes modules</h3>
                  <p>Modules affectes a votre compte.</p>
                </div>
            </div>
            <div class="record-grid">
              <?php if (!$modules): ?>
                <article class="record-card">
                  <div class="record-metrics">
                    <div class="metric-card"><span>Modules</span><strong>0</strong></div>
                  </div>
                </article>
              <?php else: ?>
                <?php foreach ($modules as $module): ?>
                  <article class="record-card">
                    <div class="record-head">
                      <div class="record-identity">
                        <div class="record-avatar">
                          <i class="fa-solid fa-book-open"></i>
                        </div>
                        <div>
                          <h4><?= e((string) $module["module_name"]) ?></h4>
                          <small><?= e((string) $module["semester"]) ?></small>
                        </div>
                      </div>
                      <span class="record-chip"><?= e((string) $module["class_name"]) ?></span>
                    </div>
                    <div class="module-schedule-inline">
                      <span class="record-chip attendance-soft-chip"><?= e((string) ($module["jours_de_cours"] !== "" ? $module["jours_de_cours"] : "Aucun pour le moment")) ?></span>
                      <span class="record-chip attendance-neutral-chip"><?= e((string) ($module["horaire_principal"] !== "" ? $module["horaire_principal"] : "Aucun pour le moment")) ?></span>
                    </div>
                    <div class="record-metrics">
                      <div class="metric-card">
                        <span>Etudiants</span>
                        <strong><?= e((string) $module["total_students"]) ?></strong>
                      </div>
                    </div>
                    <div class="record-footer">
                      <div class="record-actions">
                        <a class="btn btn-primary btn-sm" href="dashboard-enseignant-saisir-notes.php">Saisir les notes</a>
                      </div>
                    </div>
                  </article>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>
        </section>
      </div>
    </main>
  </body>
</html>
