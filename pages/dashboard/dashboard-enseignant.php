<?php
declare(strict_types=1);

require_once __DIR__ . "/../../app/bootstrap.php";
require_role("teacher");

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}

$teacherStatement = db()->prepare("SELECT id FROM enseignants WHERE utilisateur_id = :user_id LIMIT 1");
$teacherStatement->execute(["user_id" => (int) current_user()["id"]]);
$teacherId = (int) ($teacherStatement->fetchColumn() ?: 0);
$notificationFeed = build_dashboard_notifications(db(), current_user() ?? []);

$assignments = [];
$moduleCount = 0;
$classCount = 0;
$studentCount = 0;
$pendingJustifications = [];

if ($teacherId > 0) {
    $assignments = db()->prepare(
        "SELECT
            m.nom_module AS module_name,
            c.nom_classe AS class_name,
            COUNT(DISTINCT s.id) AS total_students
         FROM affectations_modules tm
         INNER JOIN modules_pedagogiques m ON m.id = tm.module_id
         INNER JOIN classes_academiques c ON c.id = tm.classe_id
         LEFT JOIN etudiants s ON s.classe_id = c.id
         WHERE tm.enseignant_id = :teacher_id
         GROUP BY tm.id, m.nom_module, c.nom_classe
         ORDER BY m.nom_module, c.nom_classe"
    );
    $assignments->execute(["teacher_id" => $teacherId]);
    $assignments = $assignments->fetchAll();

    $statsStatement = db()->prepare(
        "SELECT
            COUNT(DISTINCT tm.module_id) AS total_modules,
            COUNT(DISTINCT tm.classe_id) AS total_classes,
            COUNT(DISTINCT s.id) AS total_students
         FROM affectations_modules tm
         LEFT JOIN etudiants s ON s.classe_id = tm.classe_id
         WHERE tm.enseignant_id = :teacher_id"
    );
    $statsStatement->execute(["teacher_id" => $teacherId]);
    $stats = $statsStatement->fetch() ?: [];
    $moduleCount = (int) ($stats["total_modules"] ?? 0);
    $classCount = (int) ($stats["total_classes"] ?? 0);
    $studentCount = (int) ($stats["total_students"] ?? 0);

    $pendingStatement = db()->prepare(
        "SELECT
            CONCAT(su.prenom, ' ', su.nom) AS student_name,
            m.nom_module AS module_name,
            COALESCE(aj.description, '') AS description
         FROM justificatifs_absence aj
         INNER JOIN presences ar ON ar.id = aj.presence_id
         INNER JOIN etudiants s ON s.id = ar.etudiant_id
         INNER JOIN utilisateurs su ON su.id = s.utilisateur_id
         INNER JOIN seances_cours cs ON cs.id = ar.seance_id
         INNER JOIN modules_pedagogiques m ON m.id = cs.module_id
         WHERE cs.enseignant_id = :teacher_id
           AND aj.statut_validation = 'pending'
         ORDER BY aj.cree_le DESC
         LIMIT 4"
    );
    $pendingStatement->execute(["teacher_id" => $teacherId]);
    $pendingJustifications = $pendingStatement->fetchAll();
}

?>
<!doctype html>
<html lang="fr">
  <head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1" name="viewport"/>
    <title>Dashboard Enseignant | NovaSphere University</title>
    <link href="../../public/css/styles.css" rel="stylesheet"/>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet"/>
    <script defer src="../../public/js/script.js"></script>
  </head>
  <body class="dashboard-home" data-notifications='<?= e((string) json_encode($notificationFeed["items"] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>' data-notifications-title="<?= e((string) ($notificationFeed["title"] ?? "Notifications enseignant")) ?>">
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
                  <h3>Vue enseignant</h3>
                  <p>Vue generale de vos modules et de vos classes.</p>
                </div>
              <div class="workspace-actions">
                <a class="btn btn-ghost" href="dashboard-enseignant-saisir-notes.php">Saisir les notes</a>
                <a class="btn btn-ghost" href="dashboard-enseignant-gestion-abscences.php">Gerer les absences</a>
              </div>
            </div>
            <div class="summary-grid">
              <div class="summary-card"><span>Modules</span><strong><?= e((string) $moduleCount) ?></strong></div>
              <div class="summary-card"><span>Etudiants suivis</span><strong><?= e((string) $studentCount) ?></strong></div>
              <div class="summary-card"><span>Classes</span><strong><?= e((string) $classCount) ?></strong></div>
              <div class="summary-card"><span>Justificatifs</span><strong><?= e((string) count($pendingJustifications)) ?></strong></div>
            </div>
            <div class="record-grid">
              <article class="dashboard-glance-card">
                <div class="dashboard-card-top">
                  <div>
                    <p class="section-label">Groupes suivis</p>
                    <h4>Vos classes par module</h4>
                  </div>
                </div>
                <ul class="glance-list">
                  <?php if (!$assignments): ?>
                    <li><span>Aucun module affecte</span><strong>Aucun pour le moment</strong></li>
                  <?php else: ?>
                    <?php foreach ($assignments as $assignment): ?>
                      <li><span><?= e((string) $assignment["module_name"] . " - " . (string) $assignment["class_name"]) ?></span><strong><?= (int) $assignment["total_students"] > 0 ? e((string) $assignment["total_students"]) . " etudiants" : "Aucun pour le moment" ?></strong></li>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </ul>
              </article>
              <article class="timeline-card">
                <div class="dashboard-card-top">
                  <div>
                    <p class="section-label">Acces rapide</p>
                    <h4>Acces rapide</h4>
                  </div>
                </div>
                <div class="form-actions">
                  <a class="btn btn-ghost" href="dashboard-enseignant-gestion-abscences.php">Lancer l'appel</a>
                  <a class="btn btn-ghost" href="dashboard-enseignant-liste-etudiants.php">Voir mes etudiants</a>
                  <a class="btn btn-ghost" href="dashboard-enseignant-modules.php">Voir mes modules</a>
                </div>
              </article>
            </div>
          </div>
        </section>
      </div>
    </main>
  </body>
</html>
