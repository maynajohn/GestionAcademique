<?php
declare(strict_types=1);

require_once __DIR__ . "/../../app/bootstrap.php";
require_role("admin");

$error = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        $account = create_teacher_account(db(), [
            "first_name" => (string) ($_POST["prenom"] ?? ""),
            "last_name" => (string) ($_POST["nom"] ?? ""),
            "email" => (string) ($_POST["email"] ?? ""),
            "telephone" => (string) ($_POST["telephone"] ?? ""),
            "departement" => (string) ($_POST["departement"] ?? ""),
            "adresse" => (string) ($_POST["adresse"] ?? ""),
            "specialty" => (string) ($_POST["specialite"] ?? ""),
            "grade" => (string) ($_POST["grade"] ?? ""),
            "status" => (string) ($_POST["statut"] ?? "actif"),
        ]);

        set_flash("success", "Enseignant ajoute avec succes. Identifiant: " . $account["username"] . " | Mot de passe: " . $account["password"]);
        header("Location: dashboard-admin-liste-enseignants.php");
        exit;
    } catch (Throwable $exception) {
        $error = friendly_save_error($exception, "Impossible d'enregistrer l'enseignant. Verifiez les donnees saisies.");
    }
}
?>
<!doctype html>
<html lang="fr">
  <head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1" name="viewport"/>
    <title>Ajouter un enseignant | Admin</title>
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
            <span>Administration des enseignants</span>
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
          <div class="toast-note">L'enseignant cree ici sera ajoute en base puis visible directement dans le tableau.</div>
        </aside>
        <section class="card main">
          <div class="workspace-stack">
            <div class="workspace-header">
              <div>
                <h3>Ajouter un enseignant</h3>
                <p>Creation d'un compte enseignant.</p>
              </div>
              <div class="workspace-actions">
                <a class="btn btn-ghost" href="dashboard-admin-liste-enseignants.php">Retour</a>
              </div>
            </div>
            <form action="" autocomplete="off" class="form-shell" method="post">
              <?php if ($error): ?>
                <div class="alert-card alert-card--error"><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></div>
              <?php endif; ?>
              <div class="form-section">
                <p class="section-label">Identite</p>
                <div class="field-grid-2">
                  <div class="field">
                    <label for="prenom">Prenom</label>
                    <input id="prenom" name="prenom" required type="text" value="<?= htmlspecialchars((string) ($_POST["prenom"] ?? ""), ENT_QUOTES, "UTF-8") ?>"/>
                  </div>
                  <div class="field">
                    <label for="nom">Nom</label>
                    <input id="nom" name="nom" required type="text" value="<?= htmlspecialchars((string) ($_POST["nom"] ?? ""), ENT_QUOTES, "UTF-8") ?>"/>
                  </div>
                </div>
              </div>
              <div class="form-section">
                <p class="section-label">Coordonnees</p>
                <div class="field-grid-2">
                  <div class="field">
                    <label for="email">Email</label>
                    <input id="email" name="email" required type="email" value="<?= htmlspecialchars((string) ($_POST["email"] ?? ""), ENT_QUOTES, "UTF-8") ?>"/>
                  </div>
                  <div class="field">
                    <label for="telephone">Telephone</label>
                    <input id="telephone" name="telephone" type="tel" value="<?= htmlspecialchars((string) ($_POST["telephone"] ?? ""), ENT_QUOTES, "UTF-8") ?>"/>
                  </div>
                </div>
                <div class="field-grid-2">
                  <div class="field">
                    <label for="departement">Departement</label>
                    <input id="departement" name="departement" type="text" value="<?= htmlspecialchars((string) ($_POST["departement"] ?? ""), ENT_QUOTES, "UTF-8") ?>"/>
                  </div>
                  <div class="field">
                    <label for="adresse">Adresse</label>
                    <input id="adresse" name="adresse" type="text" value="<?= htmlspecialchars((string) ($_POST["adresse"] ?? ""), ENT_QUOTES, "UTF-8") ?>"/>
                  </div>
                </div>
              </div>
              <div class="form-section">
                <p class="section-label">Profil</p>
                <div class="field-grid-2">
                  <div class="field">
                    <label for="specialite">Specialite</label>
                    <input id="specialite" name="specialite" type="text" value="<?= htmlspecialchars((string) ($_POST["specialite"] ?? ""), ENT_QUOTES, "UTF-8") ?>"/>
                  </div>
                  <div class="field">
                    <label for="grade">Grade</label>
                    <input id="grade" name="grade" type="text" value="<?= htmlspecialchars((string) ($_POST["grade"] ?? ""), ENT_QUOTES, "UTF-8") ?>"/>
                  </div>
                </div>
                <div class="field-grid-2">
                  <div class="field">
                    <label for="statut">Statut</label>
                    <select id="statut" name="statut">
                      <option value="actif" <?= (($_POST["statut"] ?? "actif") === "actif") ? "selected" : "" ?>>Actif</option>
                      <option value="en_attente" <?= (($_POST["statut"] ?? "") === "en_attente") ? "selected" : "" ?>>En attente</option>
                      <option value="inactif" <?= (($_POST["statut"] ?? "") === "inactif") ? "selected" : "" ?>>Inactif</option>
                    </select>
                  </div>
                </div>
                <div class="field">
                  <label for="role">Role</label>
                  <select id="role" name="role">
                    <option selected value="enseignant">Enseignant</option>
                  </select>
                </div>
              </div>
              <div class="form-actions">
                <a class="btn btn-ghost" href="dashboard-admin-liste-enseignants.php">Annuler</a>
                <button class="btn btn-primary" type="submit">Enregistrer</button>
              </div>
            </form>
          </div>
        </section>
      </div>
    </main>
  </body>
</html>
