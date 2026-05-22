<?php
declare(strict_types=1);

require_once __DIR__ . "/../../app/bootstrap.php";
require_role("admin");

$error = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        create_module_record(db(), [
            "module_name" => (string) ($_POST["module"] ?? ""),
            "semester" => (string) ($_POST["semestre"] ?? "S6"),
            "academic_year" => (string) ($_POST["annee_academique"] ?? "2025-2026"),
            "schedule" => (string) ($_POST["horaire"] ?? ""),
            "weekly_volume" => (string) ($_POST["volume"] ?? ""),
            "days" => implode(", ", array_map("strval", (array) ($_POST["jours"] ?? []))),
        ]);

        set_flash("success", "Module ajoute avec succes.");
        header("Location: dashboard-admin-liste-modules.php");
        exit;
    } catch (Throwable $exception) {
        $error = friendly_save_error($exception, "Impossible d'enregistrer le module. Verifiez les donnees saisies.");
    }
}
?>
<!doctype html>
<html lang="fr">
  <head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1" name="viewport"/>
    <title>Ajouter un module | Admin</title>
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
            <span>Administration des modules</span>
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
                  <h3>Ajouter un module</h3>
                  <p>Nom du module et informations academiques.</p>
                </div>
              <div class="workspace-actions">
                <a class="btn btn-ghost" href="dashboard-admin-liste-modules.php">Retour</a>
              </div>
            </div>
            <form action="" class="form-shell" method="post">
              <?php if ($error): ?>
                <div class="alert-card alert-card--error"><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></div>
              <?php endif; ?>
              <div class="form-section">
                <p class="section-label">Module</p>
                <div class="field-grid-3">
                  <div class="field">
                    <label for="module">Nom du module</label>
                    <input id="module" name="module" required type="text" value="<?= htmlspecialchars((string) ($_POST["module"] ?? ""), ENT_QUOTES, "UTF-8") ?>"/>
                  </div>
                  <div class="field">
                    <label for="semestre">Semestre</label>
                    <select id="semestre" name="semestre">
                      <option value="S1" <?= (($_POST["semestre"] ?? "") === "S1") ? "selected" : "" ?>>S1</option>
                      <option value="S2" <?= (($_POST["semestre"] ?? "") === "S2") ? "selected" : "" ?>>S2</option>
                      <option value="S3" <?= (($_POST["semestre"] ?? "") === "S3") ? "selected" : "" ?>>S3</option>
                      <option value="S4" <?= (($_POST["semestre"] ?? "") === "S4") ? "selected" : "" ?>>S4</option>
                      <option value="S5" <?= (($_POST["semestre"] ?? "") === "S5") ? "selected" : "" ?>>S5</option>
                      <option value="S6" <?= (($_POST["semestre"] ?? "S6") === "S6") ? "selected" : "" ?>>S6</option>
                    </select>
                  </div>
                  <div class="field">
                    <label for="annee_academique">Annee academique</label>
                    <input id="annee_academique" name="annee_academique" placeholder="Ex: 2025-2026" required type="text" value="<?= htmlspecialchars((string) ($_POST["annee_academique"] ?? "2025-2026"), ENT_QUOTES, "UTF-8") ?>"/>
                  </div>
                </div>
              </div>
              <div class="form-section">
                <p class="section-label">Organisation du cours</p>
                <div class="field-grid-2">
                  <div class="field">
                    <label for="horaire">Horaire principal</label>
                    <input id="horaire" name="horaire" placeholder="Ex: 08:30 - 10:00" type="text" value="<?= htmlspecialchars((string) ($_POST["horaire"] ?? ""), ENT_QUOTES, "UTF-8") ?>"/>
                  </div>
                  <div class="field">
                    <label for="volume">Volume hebdomadaire</label>
                    <input id="volume" name="volume" placeholder="Ex: 3 heures" type="text" value="<?= htmlspecialchars((string) ($_POST["volume"] ?? ""), ENT_QUOTES, "UTF-8") ?>"/>
                  </div>
                </div>
                <div class="field">
                  <label>Jours de cours</label>
                  <div class="course-day-picker">
                    <label class="course-day-option"><input name="jours[]" type="checkbox" value="Lundi"/><span>Lundi</span></label>
                    <label class="course-day-option"><input name="jours[]" type="checkbox" value="Mardi"/><span>Mardi</span></label>
                    <label class="course-day-option"><input name="jours[]" type="checkbox" value="Mercredi"/><span>Mercredi</span></label>
                    <label class="course-day-option"><input name="jours[]" type="checkbox" value="Jeudi"/><span>Jeudi</span></label>
                    <label class="course-day-option"><input name="jours[]" type="checkbox" value="Vendredi"/><span>Vendredi</span></label>
                    <label class="course-day-option"><input name="jours[]" type="checkbox" value="Samedi"/><span>Samedi</span></label>
                  </div>
                </div>
              </div>
              <div class="form-actions">
                <a class="btn btn-ghost" href="dashboard-admin-liste-modules.php">Annuler</a>
                <button class="btn btn-primary" type="submit">Enregistrer</button>
              </div>
            </form>
          </div>
        </section>
      </div>
    </main>
  </body>
</html>
