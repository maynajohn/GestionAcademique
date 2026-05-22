<?php
declare(strict_types=1);

require_once __DIR__ . "/../../app/bootstrap.php";
require_role("admin");
/** @var array<string,string>|null $flash */
$flash = get_flash();

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}

function json_attr(mixed $value): string
{
    return htmlspecialchars((string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, "UTF-8");
}

$modules = db()->query(
    "SELECT
        COALESCE(tm.id, CONCAT('module-', m.id)) AS row_id,
        m.id AS module_id,
        m.nom_module AS module_name,
        m.semestre AS semester,
        m.annee_academique AS academic_year,
        COALESCE(c.id, 0) AS class_id,
        COALESCE(c.nom_classe, '') AS class_name,
        COALESCE(t.id, 0) AS teacher_id,
        COALESCE(CONCAT(u.prenom, ' ', u.nom), '') AS teacher_name,
        COALESCE(m.jours_de_cours, '') AS jours_de_cours,
        COALESCE(m.horaire_principal, '') AS horaire_principal,
        COALESCE(m.volume_horaire, '') AS volume_horaire,
        COALESCE(GROUP_CONCAT(DISTINCT DATE_FORMAT(cs.date_seance, '%d/%m/%Y') ORDER BY cs.date_seance SEPARATOR ', '), '') AS session_days,
        MIN(TIME_FORMAT(cs.heure_debut, '%H:%i')) AS start_time,
        MAX(TIME_FORMAT(COALESCE(cs.heure_fin, cs.heure_debut), '%H:%i')) AS end_time
     FROM modules_pedagogiques m
     LEFT JOIN affectations_modules tm ON tm.module_id = m.id
     LEFT JOIN enseignants t ON t.id = tm.enseignant_id
     LEFT JOIN utilisateurs u ON u.id = t.utilisateur_id
     LEFT JOIN classes_academiques c ON c.id = tm.classe_id
     LEFT JOIN seances_cours cs
       ON cs.module_id = m.id
      AND (tm.enseignant_id IS NULL OR cs.enseignant_id = tm.enseignant_id)
      AND (tm.classe_id IS NULL OR cs.classe_id = tm.classe_id)
        GROUP BY row_id, m.id, m.nom_module, m.semestre, m.annee_academique, m.jours_de_cours, m.horaire_principal, m.volume_horaire, c.id, c.nom_classe, t.id, u.prenom, u.nom
     ORDER BY m.nom_module, c.nom_classe, teacher_name"
)->fetchAll();

?>
<!doctype html>
<html lang="fr">
  <head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1" name="viewport"/>
    <title>Liste modules | Admin</title>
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
            <span>Gestion des modules</span>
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
            <?php if ($flash): ?>
              <div class="toast-note <?= ($flash["type"] ?? "") === "success" ? "toast-note--success" : ((in_array(($flash["type"] ?? ""), ["danger", "delete", "error"], true)) ? "toast-note--danger" : "") ?>"><?= e($flash["message"]) ?></div>
            <?php endif; ?>
            <div class="workspace-header">
                <div>
                  <h3>Liste des modules</h3>
                  <p>Modules et informations academiques.</p>
                </div>
            </div>
            <section class="panel">
              <div class="list-toolbar">
                <div class="list-toolbar-actions">
                  <button class="btn nav-ghost" type="button"><i class="fa-solid fa-magnifying-glass"></i> Rechercher</button>
                </div>
                <div class="list-toolbar-actions">
                  <a class="btn btn-primary btn-add" href="dashboard-admin-ajouter-modules.php"><i class="fa-solid fa-plus"></i> Ajouter</a>
                </div>
              </div>
              <div class="student-table-wrap">
                <table aria-label="Liste des modules" class="table">
                  <thead>
                    <tr>
                      <th>Module</th>
                      <th>Responsable</th>
                      <th>Semestre</th>
                      <th>Classe</th>
                      <th>Annee</th>
                      <th>Jours</th>
                      <th>Horaire</th>
                      <th style="text-align:right;">Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (!$modules): ?>
                      <tr><td class="small" colspan="8">Aucun pour le moment.</td></tr>
                    <?php else: ?>
                      <?php foreach ($modules as $module): ?>
                        <?php
                        $teacherName = $module["teacher_name"] !== "" ? $module["teacher_name"] : "Aucun pour le moment";
                        $className = $module["class_name"] !== "" ? $module["class_name"] : "Aucun pour le moment";
                        $days = $module["jours_de_cours"] !== "" ? $module["jours_de_cours"] : ($module["session_days"] !== "" ? $module["session_days"] : "Aucun pour le moment");
                        $schedule = $module["horaire_principal"] !== "" ? $module["horaire_principal"] : ($module["start_time"] && $module["end_time"]
                            ? $module["start_time"] . " - " . $module["end_time"]
                            : "Aucun pour le moment");
                        $viewFields = [
                            ["label" => "Module", "value" => $module["module_name"]],
                            ["label" => "Responsable", "value" => $teacherName],
                            ["label" => "Semestre", "value" => $module["semester"] !== "" ? $module["semester"] : "Aucun pour le moment"],
                            ["label" => "Classe", "value" => $className],
                            ["label" => "Annee academique", "value" => $module["academic_year"] !== "" ? $module["academic_year"] : "Aucun pour le moment"],
                            ["label" => "Volume horaire", "value" => $module["volume_horaire"] !== "" ? $module["volume_horaire"] : "Aucun pour le moment"],
                            ["label" => "Jours", "value" => $days],
                            ["label" => "Horaire", "value" => $schedule],
                        ];
                        $editFields = [
                            ["key" => "module_name", "label" => "Module", "value" => $module["module_name"]],
                            ["key" => "semester", "label" => "Semestre", "value" => $module["semester"], "selectedValue" => $module["semester"], "options" => ["S1", "S2", "S3", "S4", "S5", "S6"]],
                            ["key" => "academic_year", "label" => "Annee academique", "value" => $module["academic_year"]],
                        ];
                        $templateId = "module-profile-" . e((string) $module["row_id"]);
                        ?>
                        <tr data-record>
                          <td data-field="module"><?= e($module["module_name"]) ?></td>
                          <td data-field="responsable"><?= e($teacherName) ?></td>
                          <td data-field="semestre"><?= e($module["semester"] !== "" ? $module["semester"] : "Aucun pour le moment") ?></td>
                          <td data-field="classe"><?= e($className) ?></td>
                          <td data-field="annee_academique"><?= e($module["academic_year"] !== "" ? $module["academic_year"] : "Aucun pour le moment") ?></td>
                          <td data-field="jours"><?= e($days) ?></td>
                          <td data-field="horaire"><?= e($schedule) ?></td>
                          <td>
                            <div class="student-row-actions module-row-actions">
                              <button class="btn btn-info btn-sm" data-modal-action="profile" data-modal-title="Profil du module" data-profile-template="<?= $templateId ?>" type="button"><i class="fa-solid fa-eye"></i></button>
                              <button class="btn btn-secondary btn-sm" data-edit-fields="<?= json_attr($editFields) ?>" data-modal-action="edit" data-modal-title="Modifier le module" data-save-url="dashboard-actions.php" data-save-action="update_module" data-extra='<?= json_attr(["module_id" => (int) $module["module_id"], "teacher_module_id" => is_numeric((string) $module["row_id"]) ? (int) $module["row_id"] : 0]) ?>' type="button"><i class="fa-solid fa-pen-to-square"></i></button>
                              <button class="btn btn-danger btn-sm" data-delete-label="<?= e($module["module_name"]) ?>" data-modal-action="delete" data-save-url="dashboard-actions.php" data-delete-action="delete_module" data-extra='<?= json_attr(["module_id" => (int) $module["module_id"], "teacher_module_id" => is_numeric((string) $module["row_id"]) ? (int) $module["row_id"] : 0]) ?>' type="button"><i class="fa-solid fa-trash"></i></button>
                            </div>
                          </td>
                        </tr>
                        <template id="<?= $templateId ?>">
                          <article class="record-card">
                            <div class="record-head">
                              <div class="record-identity">
                                <div class="record-avatar"><i class="fa-solid fa-book-open"></i></div>
                                <div>
                                  <h4><?= e($module["module_name"]) ?></h4>
                                  <small><?= e($module["academic_year"] !== "" ? $module["academic_year"] : "Aucun pour le moment") ?></small>
                                </div>
                              </div>
                              <span class="record-chip"><?= e($module["semester"] !== "" ? $module["semester"] : "Aucun pour le moment") ?></span>
                            </div>
                            <div class="record-metrics">
                              <div class="metric-card"><span>Responsable</span><strong><?= e($teacherName) ?></strong></div>
                              <div class="metric-card"><span>Classe</span><strong><?= e($className) ?></strong></div>
                              <div class="metric-card"><span>Annee</span><strong><?= e($module["academic_year"] !== "" ? $module["academic_year"] : "Aucun pour le moment") ?></strong></div>
                              <div class="metric-card"><span>Jours</span><strong><?= e($days) ?></strong></div>
                              <div class="metric-card"><span>Horaire</span><strong><?= e($schedule) ?></strong></div>
                              <div class="metric-card"><span>Semestre</span><strong><?= e($module["semester"] !== "" ? $module["semester"] : "Aucun pour le moment") ?></strong></div>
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
