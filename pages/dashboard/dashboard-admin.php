<?php
declare(strict_types=1);

require_once __DIR__ . "/../../app/bootstrap.php";
require_role("admin");

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}

$studentCount = (int) db()->query("SELECT COUNT(*) FROM etudiants")->fetchColumn();
$teacherCount = (int) db()->query("SELECT COUNT(*) FROM enseignants")->fetchColumn();
$moduleCount = (int) db()->query("SELECT COUNT(*) FROM modules_pedagogiques")->fetchColumn();
$notificationFeed = build_dashboard_notifications(db(), current_user() ?? []);
$classCount = (int) db()->query("SELECT COUNT(*) FROM classes_academiques")->fetchColumn();
$assignmentCount = (int) db()->query("SELECT COUNT(*) FROM affectations_modules")->fetchColumn();
$pendingJustifications = (int) db()->query("SELECT COUNT(*) FROM justificatifs_absence WHERE statut_validation = 'pending'")->fetchColumn();
$absenceCount = (int) db()->query("SELECT COUNT(*) FROM presences WHERE statut_presence = 'absent'")->fetchColumn();
$ungradedModules = (int) db()->query(
    "SELECT COUNT(DISTINCT tm.module_id)
     FROM affectations_modules tm
     LEFT JOIN notes g ON g.module_id = tm.module_id
     WHERE g.id IS NULL"
)->fetchColumn();

$classBreakdown = db()->query(
    "SELECT c.nom_classe AS name, COUNT(s.id) AS total_students
     FROM classes_academiques c
     LEFT JOIN etudiants s ON s.classe_id = c.id
     GROUP BY c.id, c.nom_classe
     ORDER BY total_students DESC, c.nom_classe
     LIMIT 4"
)->fetchAll();

$recentRequests = db()->query(
    "SELECT 'Etudiant inscrit' AS label, CONCAT(u.prenom, ' ', u.nom) AS value
     FROM etudiants s
     INNER JOIN utilisateurs u ON u.id = s.utilisateur_id
     ORDER BY s.cree_le DESC
     LIMIT 4"
)->fetchAll();

?>
<!doctype html>
<html lang="fr">
  <head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1" name="viewport"/>
    <title>Dashboard Admin | NovaSphere University</title>
    <link href="../../public/css/styles.css" rel="stylesheet"/>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet"/>
    <script defer src="../../public/js/script.js"></script>
  </head>
  <body class="dashboard-home" data-notifications='<?= e((string) json_encode($notificationFeed["items"] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>' data-notifications-title="<?= e((string) ($notificationFeed["title"] ?? "Notifications admin")) ?>">
    <header class="top-nav">
      <div class="container top-nav-inner">
        <div class="brand">
          <div aria-hidden="true" class="logo"></div>
          <div class="brand-title">
            <strong>NovaSphere University</strong>
            <span>Centre de pilotage administratif</span>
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
          <div class="workspace-stack">
            <div class="workspace-header">
                <div>
                  <h3>Vue generale</h3>
                  <p>Suivi general de la plateforme.</p>
                </div>
              <div class="workspace-actions">
                <a class="btn btn-ghost" href="dashboard-admin-ajouter-etudiant.php">Ajouter un etudiant</a>
                <a class="btn btn-ghost" href="dashboard-admin-ajouter-enseignant.php">Ajouter un enseignant</a>
              </div>
            </div>
            <div class="summary-grid">
              <div class="summary-card"><span>Etudiants</span><strong><?= e((string) $studentCount) ?></strong></div>
              <div class="summary-card"><span>Modules</span><strong><?= e((string) $moduleCount) ?></strong></div>
              <div class="summary-card"><span>Enseignants</span><strong><?= e((string) $teacherCount) ?></strong></div>
              <div class="summary-card"><span>Classes actives</span><strong><?= e((string) $classCount) ?></strong></div>
            </div>
            <article class="dashboard-hero-card">
              <div class="dashboard-hero-top">
                <div class="dashboard-hero-text">
                  <p class="section-label">Pilotage de la semaine</p>
                  <h4>Indicateurs principaux</h4>
                </div>
              </div>
              <div class="dashboard-quick-grid">
                <div class="metric-card"><span>Justificatifs recus</span><strong><?= e((string) $pendingJustifications) ?></strong></div>
                <div class="metric-card"><span>Classes avec inscriptions</span><strong><?= e((string) $classCount) ?></strong></div>
                <div class="metric-card"><span>Modules sans note finale</span><strong><?= e((string) $ungradedModules) ?></strong></div>
                <div class="metric-card"><span>Alertes d'absences</span><strong><?= e((string) $absenceCount) ?></strong></div>
              </div>
            </article>
            <div class="record-grid">
              <article class="dashboard-glance-card">
                <div class="dashboard-card-top">
                  <div>
                    <p class="section-label">Par filiere</p>
                    <h4>Repartition des effectifs</h4>
                  </div>
                </div>
                <ul class="glance-list">
                  <?php if (!$classBreakdown): ?>
                    <li><span>Aucune classe</span><strong>Aucun pour le moment</strong></li>
                  <?php else: ?>
                    <?php foreach ($classBreakdown as $classRow): ?>
                      <li><span><?= e((string) $classRow["name"]) ?></span><strong><?= (int) $classRow["total_students"] > 0 ? e((string) $classRow["total_students"]) . " etudiants" : "Aucun pour le moment" ?></strong></li>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </ul>
              </article>
              <article class="timeline-card">
                <div class="dashboard-card-top">
                  <div>
                    <p class="section-label">Actions rapides</p>
                    <h4>Acces direct</h4>
                  </div>
                </div>
                <div class="form-actions">
                  <a class="btn btn-ghost" href="dashboard-admin-gestion-abscences.php">Voir les absences</a>
                  <a class="btn btn-ghost" href="dashboard-admin-liste-etudiants.php">Ouvrir les etudiants</a>
                  <a class="btn btn-ghost" href="dashboard-admin-liste-enseignants.php">Verifier les enseignants</a>
                </div>
              </article>
            </div>
          </div>
        </section>
      </div>
    </main>
  </body>
</html>
