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

$teachers = db()->query(
    "SELECT
        t.id,
        u.identifiant AS username,
        u.prenom AS first_name,
        u.nom AS last_name,
        COALESCE(u.email, '') AS email,
        COALESCE(u.mot_de_passe_visible, t.mot_de_passe_visible, '') AS mot_de_passe_visible,
        COALESCE(u.telephone, t.telephone, '') AS telephone,
        COALESCE(t.departement, '') AS departement,
        COALESCE(u.adresse, t.adresse, '') AS adresse,
        COALESCE(t.specialite, '') AS specialty,
        COALESCE(t.grade, '') AS grade,
        u.statut AS status,
        COALESCE(GROUP_CONCAT(DISTINCT m.nom_module ORDER BY m.nom_module SEPARATOR ', '), '') AS assignments
     FROM enseignants t
     INNER JOIN utilisateurs u ON u.id = t.utilisateur_id
     LEFT JOIN affectations_modules tm ON tm.enseignant_id = t.id
     LEFT JOIN modules_pedagogiques m ON m.id = tm.module_id
     GROUP BY t.id, u.identifiant, u.prenom, u.nom, u.email, u.mot_de_passe_visible, t.mot_de_passe_visible, u.telephone, t.telephone, t.departement, u.adresse, t.adresse, t.specialite, t.grade, u.statut
     ORDER BY u.prenom, u.nom"
)->fetchAll();

$assignableModules = db()->query(
    "SELECT
        m.id,
        m.nom_module AS module_name,
        COALESCE(m.semestre, '') AS semester,
        COALESCE(m.annee_academique, '') AS academic_year
     FROM modules_pedagogiques m
     ORDER BY m.nom_module, m.semestre"
)->fetchAll();

$assignableClasses = ensure_default_classes(db());

$teacherCount = count($teachers);
$assignedModuleSet = [];
$pendingAssignments = 0;

foreach ($teachers as $teacher) {
    if ($teacher["assignments"] === "") {
        $pendingAssignments++;
        continue;
    }

    foreach (explode(", ", $teacher["assignments"]) as $moduleName) {
        if ($moduleName !== "") {
            $assignedModuleSet[$moduleName] = true;
        }
    }
}

$assignedModuleCount = count($assignedModuleSet);
$specialtyFilters = array_values(array_filter(array_unique(array_map(static fn(array $teacher): string => (string) $teacher["specialty"], $teachers))));
?>
<!doctype html>
<html lang="fr">
  <head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1" name="viewport"/>
    <title>Liste enseignants | Admin</title>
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
            <span>Gestion des enseignants</span>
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
            <div class="student-hero">
              <div class="student-hero-top">
                <div>
                  <h3>Gestion des enseignants</h3>
                  <p>Enseignants, specialites et modules affectes.</p>
                </div>
              </div>
              <div class="student-kpis">
                <article class="student-kpi">
                  <strong><?= e((string) $teacherCount) ?></strong>
                  <span>Enseignants actifs</span>
                </article>
                <article class="student-kpi">
                  <strong><?= e((string) $assignedModuleCount) ?></strong>
                  <span>Modules repartis</span>
                </article>
                <article class="student-kpi">
                  <strong><?= e((string) $pendingAssignments) ?></strong>
                  <span>Affectations a valider</span>
                </article>
              </div>
            </div>
            <section class="panel">
              <div class="workspace-header">
                <div>
                  <h3>Liste des enseignants</h3>
                  <p>Liste complete des enseignants.</p>
                </div>
              </div>
              <div class="list-toolbar">
                <div class="list-toolbar-actions">
                  <button class="btn nav-ghost" type="button"><i class="fa-solid fa-magnifying-glass"></i> Rechercher</button>
                </div>
                <div class="list-toolbar-actions">
                  <a class="btn btn-primary btn-add" href="dashboard-admin-ajouter-enseignant.php"><i class="fa-solid fa-user-plus"></i> Ajouter</a>
                </div>
              </div>
              <?php if ($specialtyFilters): ?>
                <div class="module-switcher" data-segment-filter="specialty">
                  <button class="btn module-trigger is-active" data-segment-value="" type="button">Toutes les specialites</button>
                  <?php foreach ($specialtyFilters as $specialtyFilter): ?>
                    <button class="btn module-trigger" data-segment-value="<?= e($specialtyFilter) ?>" type="button"><?= e($specialtyFilter) ?></button>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
              <div class="student-table-wrap">
                <table aria-label="Liste des enseignants" class="table">
                  <thead>
                    <tr>
                      <th>Enseignant</th>
                      <th>Email</th>
                      <th>Specialite</th>
                      <th>Affectation</th>
                      <th>Statut</th>
                      <th style="text-align:right;">Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (!$teachers): ?>
                      <tr><td class="small" colspan="6">Aucun pour le moment.</td></tr>
                    <?php else: ?>
                      <?php foreach ($teachers as $teacher): ?>
                        <?php
                        $fullName = trim($teacher["first_name"] . " " . $teacher["last_name"]);
                        $statusLabel = $teacher["status"] === "active" ? "Actif" : "Inactif";
                        $viewFields = [
                            ["label" => "Enseignant", "value" => $fullName !== "" ? $fullName : "Aucun pour le moment"],
                            ["label" => "Identifiant de connexion", "value" => $teacher["username"] !== "" ? $teacher["username"] : "Aucun pour le moment"],
                            ["label" => "Mot de passe", "value" => $teacher["mot_de_passe_visible"] !== "" ? $teacher["mot_de_passe_visible"] : "Aucun pour le moment"],
                            ["label" => "Email", "value" => $teacher["email"] !== "" ? $teacher["email"] : "Aucun pour le moment"],
                            ["label" => "Telephone", "value" => $teacher["telephone"] !== "" ? $teacher["telephone"] : "Aucun pour le moment"],
                            ["label" => "Departement", "value" => $teacher["departement"] !== "" ? $teacher["departement"] : "Aucun pour le moment"],
                            ["label" => "Adresse", "value" => $teacher["adresse"] !== "" ? $teacher["adresse"] : "Aucun pour le moment"],
                            ["label" => "Specialite", "value" => $teacher["specialty"] !== "" ? $teacher["specialty"] : "Aucun pour le moment"],
                            ["label" => "Grade", "value" => $teacher["grade"] !== "" ? $teacher["grade"] : "Aucun pour le moment"],
                            ["label" => "Affectation", "value" => $teacher["assignments"] !== "" ? $teacher["assignments"] : "Aucun pour le moment"],
                            ["label" => "Statut", "value" => $statusLabel],
                        ];
                        $editFields = [
                            ["key" => "first_name", "label" => "Prenom", "value" => $teacher["first_name"]],
                            ["key" => "last_name", "label" => "Nom", "value" => $teacher["last_name"]],
                            ["key" => "email", "label" => "Email", "inputType" => "email", "value" => $teacher["email"]],
                            ["key" => "specialty", "label" => "Specialite", "value" => $teacher["specialty"]],
                            ["key" => "status", "label" => "Statut", "value" => $statusLabel, "options" => ["Actif", "Inactif"]],
                        ];
                        $assignOptions = array_map(
                            static fn (array $module): array => [
                                "value" => (string) $module["id"],
                                "label" => $module["module_name"],
                                "meta" => trim(($module["semester"] !== "" ? $module["semester"] : "Aucun") . " - " . ($module["academic_year"] !== "" ? $module["academic_year"] : "Aucun")),
                            ],
                            $assignableModules
                        );
                        $classOptions = array_map(
                            static fn (array $class): array => [
                                "value" => (string) $class["id"],
                                "label" => $class["name"],
                                "meta" => trim(($class["level_label"] !== "" ? $class["level_label"] : "Aucun") . " - " . ($class["semester"] !== "" ? $class["semester"] : "Aucun")),
                            ],
                            $assignableClasses
                        );
                        $templateId = "teacher-profile-" . (int) $teacher["id"];
                        ?>
                        <tr data-record data-segment="specialty:<?= e($teacher["specialty"] !== "" ? $teacher["specialty"] : "Aucun pour le moment") ?>">
                          <td data-field="teacher_name"><?= e($fullName !== "" ? $fullName : "Aucun pour le moment") ?></td>
                          <td data-field="email"><?= e($teacher["email"] !== "" ? $teacher["email"] : "Aucun pour le moment") ?></td>
                          <td data-field="specialite"><?= e($teacher["specialty"] !== "" ? $teacher["specialty"] : "Aucun pour le moment") ?></td>
                          <td data-field="affectation"><?= e($teacher["assignments"] !== "" ? $teacher["assignments"] : "Aucun pour le moment") ?></td>
                          <td data-field="statut"><?= e($statusLabel) ?></td>
                          <td>
                            <div class="student-row-actions">
                              <button class="btn btn-info btn-sm" data-modal-action="profile" data-modal-title="Profil enseignant" data-profile-template="<?= e($templateId) ?>" type="button"><i class="fa-solid fa-eye"></i></button>
                              <button class="btn btn-secondary btn-sm" data-edit-fields="<?= json_attr($editFields) ?>" data-modal-action="edit" data-modal-title="Modifier l'enseignant" data-save-url="dashboard-actions.php" data-save-action="update_teacher" data-extra='<?= json_attr(["teacher_id" => (int) $teacher["id"]]) ?>' data-secondary-action="assign" data-secondary-label="Affecter un module" data-assign-options='<?= json_attr($assignOptions) ?>' data-class-options='<?= json_attr($classOptions) ?>' data-teacher-id="<?= (int) $teacher["id"] ?>" data-teacher="<?= e($fullName !== "" ? $fullName : "cet enseignant") ?>" data-assign-action="assign_teacher_module" type="button"><i class="fa-solid fa-pen-to-square"></i></button>
                              <button class="btn btn-danger btn-sm" data-delete-label="<?= e($fullName !== "" ? $fullName : "cet enseignant") ?>" data-modal-action="delete" data-save-url="dashboard-actions.php" data-delete-action="delete_teacher" data-extra='<?= json_attr(["teacher_id" => (int) $teacher["id"]]) ?>' type="button"><i class="fa-solid fa-trash"></i></button>
                            </div>
                          </td>
                        </tr>
                        <template id="<?= e($templateId) ?>">
                          <article class="record-card">
                            <div class="record-head">
                              <div class="record-identity">
                                <div class="record-avatar">
                                  <i class="fa-solid fa-chalkboard-user"></i>
                                </div>
                                <div>
                                  <h4><?= e($fullName !== "" ? $fullName : "Aucun pour le moment") ?></h4>
                                  <small><?= e($teacher["email"] !== "" ? $teacher["email"] : "Aucun pour le moment") ?></small>
                                </div>
                              </div>
                              <span class="record-chip"><?= e($statusLabel) ?></span>
                            </div>
                            <div class="record-actions record-actions--top">
                              <button
                                class="btn btn-primary btn-sm"
                                data-assign-options='<?= json_attr($assignOptions) ?>'
                                data-class-options='<?= json_attr($classOptions) ?>'
                                data-modal-action="assign"
                                data-modal-title="Affecter un module"
                                data-teacher="<?= e($fullName !== "" ? $fullName : "cet enseignant") ?>"
                                data-teacher-id="<?= (int) $teacher["id"] ?>"
                                data-save-url="dashboard-actions.php"
                                data-assign-action="assign_teacher_module"
                                type="button"
                              ><i class="fa-solid fa-link"></i> Affecter a un module</button>
                            </div>
                            <div class="record-metrics">
                              <div class="metric-card"><span>Prenom</span><strong><?= e($teacher["first_name"] !== "" ? $teacher["first_name"] : "Aucun pour le moment") ?></strong></div>
                              <div class="metric-card"><span>Nom</span><strong><?= e($teacher["last_name"] !== "" ? $teacher["last_name"] : "Aucun pour le moment") ?></strong></div>
                              <div class="metric-card"><span>Identifiant de connexion</span><strong><?= e($teacher["username"] !== "" ? $teacher["username"] : "Aucun pour le moment") ?></strong></div>
                              <div class="metric-card"><span>Mot de passe</span><strong><?= e($teacher["mot_de_passe_visible"] !== "" ? $teacher["mot_de_passe_visible"] : "Aucun pour le moment") ?></strong></div>
                              <div class="metric-card"><span>Telephone</span><strong><?= e($teacher["telephone"] !== "" ? $teacher["telephone"] : "Aucun pour le moment") ?></strong></div>
                              <div class="metric-card"><span>Departement</span><strong><?= e($teacher["departement"] !== "" ? $teacher["departement"] : "Aucun pour le moment") ?></strong></div>
                              <div class="metric-card"><span>Adresse</span><strong><?= e($teacher["adresse"] !== "" ? $teacher["adresse"] : "Aucun pour le moment") ?></strong></div>
                              <div class="metric-card"><span>Specialite</span><strong><?= e($teacher["specialty"] !== "" ? $teacher["specialty"] : "Aucun pour le moment") ?></strong></div>
                              <div class="metric-card"><span>Grade</span><strong><?= e($teacher["grade"] !== "" ? $teacher["grade"] : "Aucun pour le moment") ?></strong></div>
                              <div class="metric-card"><span>Statut</span><strong><?= e($statusLabel) ?></strong></div>
                              <div class="metric-card"><span>Affectation</span><strong><?= e($teacher["assignments"] !== "" ? $teacher["assignments"] : "Aucun pour le moment") ?></strong></div>
                              <div class="metric-card"><span>Email</span><strong><?= e($teacher["email"] !== "" ? $teacher["email"] : "Aucun pour le moment") ?></strong></div>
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
