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

$teachers = db()->query(
    "SELECT t.id, CONCAT(u.first_name, ' ', u.last_name) AS teacher_name
     FROM teachers t
     INNER JOIN users u ON u.id = t.user_id
     ORDER BY u.first_name, u.last_name"
)->fetchAll();

$moduleClasses = db()->query(
    "SELECT
        m.id AS module_id,
        m.module_name,
        c.id AS class_id,
        c.name AS class_name,
        CONCAT(u.first_name, ' ', u.last_name) AS teacher_name,
        s.id AS student_id,
        su.first_name,
        su.last_name
     FROM teacher_modules tm
     INNER JOIN modules m ON m.id = tm.module_id
     INNER JOIN classes c ON c.id = tm.class_id
     INNER JOIN teachers t ON t.id = tm.teacher_id
     INNER JOIN users u ON u.id = t.user_id
     LEFT JOIN students s ON s.class_id = c.id
     LEFT JOIN users su ON su.id = s.user_id
     ORDER BY m.module_name, c.name, su.first_name, su.last_name"
)->fetchAll();

$moduleOptions = [];
$classOptions = [];
$rosterMap = [];

foreach ($moduleClasses as $row) {
    $moduleOptions[(int) $row["module_id"]] = $row["module_name"];
    $classOptions[(int) $row["class_id"]] = $row["class_name"];

    if ($row["student_id"] === null) {
        continue;
    }

    $key = $row["module_id"] . "|" . $row["class_id"];
    $rosterMap[$key] ??= [];
    $rosterMap[$key][] = trim($row["first_name"] . " " . $row["last_name"]);
}
?>
<!doctype html>
<html lang="fr">
  <head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1" name="viewport"/>
    <title>Saisir les notes | Admin</title>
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
                <h3>Saisir les notes</h3>
                <p>Suivi general des notes.</p>
              </div>
              <div class="workspace-actions">
                <a class="btn nav-ghost" href="dashboard-admin-liste-modules.php">Retour</a>
              </div>
            </div>
            <form action="#" class="form-shell" data-student-roster="<?= json_attr($rosterMap) ?>" method="post">
              <div class="form-section">
                <p class="section-label">Contexte</p>
                <div class="field-grid-2">
                  <div class="field">
                    <label for="admin-enseignant">Enseignant</label>
                    <select id="admin-enseignant" name="enseignant">
                      <?php if (!$teachers): ?>
                        <option value="">Aucun pour le moment</option>
                      <?php else: ?>
                        <option value="">Choisir un enseignant</option>
                        <?php foreach ($teachers as $teacher): ?>
                          <option value="<?= e((string) $teacher["id"]) ?>"><?= e($teacher["teacher_name"]) ?></option>
                        <?php endforeach; ?>
                      <?php endif; ?>
                    </select>
                  </div>
                  <div class="field">
                    <label for="admin-module">Module</label>
                    <select data-roster-module id="admin-module" name="module">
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
                </div>
                <div class="field-grid-2">
                  <div class="field">
                    <label for="admin-classe">Classe</label>
                    <select data-roster-class id="admin-classe" name="classe">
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
                    <label for="admin-type-note">Type de note</label>
                    <select data-roster-type id="admin-type-note" name="type_note">
                      <option value="cc">Controle continu</option>
                      <option value="exam">Examen</option>
                    </select>
                  </div>
                </div>
              </div>
              <div class="roster-panel">
                <div>
                  <h3 data-roster-title>Selectionnez un module et une classe</h3>
                  <p class="small">Aucun etudiant non saisi ne sera affiche dans le tableau ci-dessous.</p>
                </div>
                <div class="student-table-wrap">
                  <table aria-label="Tableau de saisie des notes admin" class="table">
                    <thead>
                      <tr>
                        <th>Etudiant</th>
                        <th>Presence</th>
                        <th>Note /20</th>
                      </tr>
                    </thead>
                    <tbody data-roster-target>
                      <tr><td class="small" colspan="3">Aucun etudiant a afficher pour le moment.</td></tr>
                    </tbody>
                  </table>
                </div>
              </div>
              <div class="form-actions">
                <a class="btn nav-ghost" href="dashboard-admin-liste-modules.php">Annuler</a>
                <button class="btn btn-primary" type="submit">Enregistrer</button>
              </div>
            </form>
          </div>
        </section>
      </div>
    </main>
  </body>
</html>
