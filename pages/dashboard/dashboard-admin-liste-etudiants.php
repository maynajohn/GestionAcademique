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

$students = db()->query(
    "SELECT
        s.id,
        COALESCE(s.student_code, '') AS student_code,
        u.username,
        COALESCE(u.email, '') AS email,
        u.first_name,
        u.last_name,
        COALESCE(u.mot_de_passe_visible, s.mot_de_passe_visible, '') AS mot_de_passe_visible,
        COALESCE(u.telephone, s.telephone, '') AS telephone,
        COALESCE(DATE_FORMAT(COALESCE(s.date_naissance, u.date_naissance), '%Y-%m-%d'), '') AS date_naissance,
        COALESCE(u.adresse, s.adresse, '') AS adresse,
        COALESCE(c.name, '') AS class_name,
        COALESCE(c.level_label, '') AS level_label,
        COALESCE(g.cc_grade, 0) AS cc_grade,
        COALESCE(g.exam_grade, 0) AS exam_grade,
        COALESCE(g.average_grade, 0) AS average_grade,
        COALESCE(SUM(CASE WHEN ar.status = 'absent' THEN 1 ELSE 0 END), 0) AS absences
     FROM students s
     INNER JOIN users u ON u.id = s.user_id
     LEFT JOIN classes c ON c.id = s.class_id
     LEFT JOIN grades g ON g.student_id = s.id
     LEFT JOIN attendance_records ar ON ar.student_id = s.id
     GROUP BY s.id, s.student_code, u.username, u.email, u.first_name, u.last_name, u.mot_de_passe_visible, u.telephone, u.date_naissance, u.adresse, s.mot_de_passe_visible, s.telephone, s.date_naissance, s.adresse, c.name, c.level_label, g.cc_grade, g.exam_grade, g.average_grade
     ORDER BY u.first_name, u.last_name"
)->fetchAll();

$studentCount = count($students);
$averageValues = [];
$absenceCount = 0;
$classSet = [];

foreach ($students as $student) {
    if (($student["class_name"] ?? "") !== "") {
        $classSet[$student["class_name"]] = true;
    }

    if ((float) $student["average_grade"] > 0) {
        $averageValues[] = (float) $student["average_grade"];
    }

    if ((int) $student["absences"] > 0) {
        $absenceCount += (int) $student["absences"];
    }
}

$globalAverage = $averageValues ? number_format(array_sum($averageValues) / count($averageValues), 2) . " / 20" : "0 / 20";
$classCount = count($classSet);
$classFilters = array_keys($classSet);
?>
<!doctype html>
<html lang="fr">
  <head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1" name="viewport"/>
    <title>Liste etudiants | Admin</title>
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
            <span>Administration des etudiants</span>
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
                  <h3>Gestion des etudiants</h3>
                  <p>La synthese et le tableau affichent les vrais etudiants, leurs resultats et leurs absences enregistrees.</p>
                </div>
              </div>
              <div class="student-kpis">
                <article class="student-kpi">
                  <strong><?= e((string) $studentCount) ?></strong>
                  <span>Etudiants enregistres</span>
                </article>
                <article class="student-kpi">
                  <strong><?= e((string) $classCount) ?></strong>
                  <span>Classes suivies</span>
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
                  <h3>Liste detaillee</h3>
                  <p>Liste complete des etudiants.</p>
                </div>
                <div class="workspace-actions">
                  <a class="btn btn-ghost btn-add" href="dashboard-admin-ajouter-etudiant.php"><i class="fa-solid fa-user-plus"></i> Ajouter</a>
                </div>
              </div>
              <div class="list-toolbar">
                <div class="list-toolbar-actions">
                  <button class="btn nav-ghost" type="button"><i class="fa-solid fa-magnifying-glass"></i> Rechercher</button>
                </div>
              </div>
              <?php if ($classFilters): ?>
                <div class="module-switcher" data-segment-filter="class_name">
                  <button class="btn module-trigger is-active" data-segment-value="" type="button">Toutes les classes</button>
                  <?php foreach ($classFilters as $classFilter): ?>
                    <button class="btn module-trigger" data-segment-value="<?= e($classFilter) ?>" type="button"><?= e($classFilter) ?></button>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
              <div class="student-table-wrap">
                <table aria-label="Liste admin etudiants" class="table">
                  <thead>
                    <tr>
                      <th>Etudiant</th>
                      <th>Classe</th>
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
                        $viewFields = [
                          ["label" => "Etudiant", "value" => $fullName !== "" ? $fullName : "Aucun pour le moment"],
                          ["label" => "Code", "value" => $student["student_code"] !== "" ? $student["student_code"] : "Aucun pour le moment"],
                          ["label" => "Identifiant de connexion", "value" => $student["username"] !== "" ? $student["username"] : "Aucun pour le moment"],
                          ["label" => "Mot de passe", "value" => $student["mot_de_passe_visible"] !== "" ? $student["mot_de_passe_visible"] : "Aucun pour le moment"],
                          ["label" => "Email", "value" => $student["email"] !== "" ? $student["email"] : "Aucun pour le moment"],
                          ["label" => "Telephone", "value" => $student["telephone"] !== "" ? $student["telephone"] : "Aucun pour le moment"],
                          ["label" => "Date de naissance", "value" => $student["date_naissance"] !== "" ? $student["date_naissance"] : "Aucun pour le moment"],
                          ["label" => "Adresse", "value" => $student["adresse"] !== "" ? $student["adresse"] : "Aucun pour le moment"],
                          ["label" => "Classe", "value" => $student["class_name"] !== "" ? $student["class_name"] : "Aucun pour le moment"],
                          ["label" => "Filiere", "value" => $student["level_label"] !== "" ? $student["level_label"] : "Aucun pour le moment"],
                          ["label" => "Moyenne", "value" => (float) $student["average_grade"] > 0 ? (string) $student["average_grade"] : "Neant"],
                          ["label" => "Absences", "value" => (int) $student["absences"]],
                        ];
                        $editFields = [
                          ["key" => "first_name", "label" => "Prenom", "value" => $student["first_name"]],
                          ["key" => "last_name", "label" => "Nom", "value" => $student["last_name"]],
                          ["key" => "email", "label" => "Email", "inputType" => "email", "value" => $student["email"]],
                          ["key" => "class_name", "label" => "Classe", "value" => $student["class_name"]],
                          ["key" => "level_label", "label" => "Filiere", "value" => $student["level_label"]],
                        ];
                        $templateId = "student-admin-" . (int) $student["id"];
                        ?>
                        <tr data-record data-segment="class_name:<?= e($student["class_name"] !== "" ? $student["class_name"] : "Aucun pour le moment") ?>">
                          <td data-field="student_name"><?= e($fullName) ?></td>
                          <td data-field="class_name"><?= e($student["class_name"] !== "" ? $student["class_name"] : "Aucun pour le moment") ?></td>
                          <td data-field="cc_grade"><?= (float) $student["cc_grade"] > 0 ? e((string) $student["cc_grade"]) : "Neant" ?></td>
                          <td data-field="exam_grade"><?= (float) $student["exam_grade"] > 0 ? e((string) $student["exam_grade"]) : "Neant" ?></td>
                          <td data-field="average_grade"><?= (float) $student["average_grade"] > 0 ? e((string) $student["average_grade"]) : "Neant" ?></td>
                          <td data-field="absences"><?= (int) $student["absences"] ?></td>
                          <td>
                            <div class="student-row-actions">
                              <button class="btn btn-info btn-sm" data-modal-action="profile" data-modal-title="Profil etudiant" data-profile-template="<?= e($templateId) ?>" type="button"><i class="fa-solid fa-eye"></i></button>
                              <button class="btn btn-secondary btn-sm" data-edit-fields="<?= htmlspecialchars((string) json_encode($editFields, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, "UTF-8") ?>" data-modal-action="edit" data-modal-title="Modifier l'etudiant" data-save-url="dashboard-actions.php" data-save-action="update_student_admin" data-extra='<?= htmlspecialchars((string) json_encode(["student_id" => (int) $student["id"]], JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, "UTF-8") ?>' type="button"><i class="fa-solid fa-pen-to-square"></i></button>
                              <button class="btn btn-danger btn-sm" data-delete-label="<?= e($fullName !== "" ? $fullName : "cet etudiant") ?>" data-modal-action="delete" data-save-url="dashboard-actions.php" data-delete-action="delete_student_admin" data-extra='<?= htmlspecialchars((string) json_encode(["student_id" => (int) $student["id"]], JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, "UTF-8") ?>' type="button"><i class="fa-solid fa-trash"></i></button>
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
                              <span class="record-chip"><?= e($student["class_name"] !== "" ? $student["class_name"] : "Aucun pour le moment") ?></span>
                            </div>
                            <div class="record-metrics">
                              <div class="metric-card"><span>Code etudiant</span><strong><?= e($student["student_code"] !== "" ? $student["student_code"] : "Aucun pour le moment") ?></strong></div>
                              <div class="metric-card"><span>Identifiant de connexion</span><strong><?= e($student["username"] !== "" ? $student["username"] : "Aucun pour le moment") ?></strong></div>
                              <div class="metric-card"><span>Mot de passe</span><strong><?= e($student["mot_de_passe_visible"] !== "" ? $student["mot_de_passe_visible"] : "Aucun pour le moment") ?></strong></div>
                              <div class="metric-card"><span>Telephone</span><strong><?= e($student["telephone"] !== "" ? $student["telephone"] : "Aucun pour le moment") ?></strong></div>
                              <div class="metric-card"><span>Date de naissance</span><strong><?= e($student["date_naissance"] !== "" ? $student["date_naissance"] : "Aucun pour le moment") ?></strong></div>
                              <div class="metric-card"><span>Adresse</span><strong><?= e($student["adresse"] !== "" ? $student["adresse"] : "Aucun pour le moment") ?></strong></div>
                              <div class="metric-card"><span>Filiere</span><strong><?= e($student["level_label"] !== "" ? $student["level_label"] : "Aucun pour le moment") ?></strong></div>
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
