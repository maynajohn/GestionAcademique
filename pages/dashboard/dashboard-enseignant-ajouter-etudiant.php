<?php
declare(strict_types=1);

require_once __DIR__ . "/../../app/bootstrap.php";
require_role("teacher");

$classRows = ensure_default_classes(db());
$formations = predefined_formations();
$error = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        $account = create_student_account(db(), [
            "first_name" => (string) ($_POST["prenom"] ?? ""),
            "last_name" => (string) ($_POST["nom"] ?? ""),
            "email" => (string) ($_POST["email"] ?? ""),
            "telephone" => (string) ($_POST["telephone"] ?? ""),
            "date_naissance" => (string) ($_POST["date_naissance"] ?? ""),
            "adresse" => (string) ($_POST["adresse"] ?? ""),
            "class_name" => (string) ($_POST["classe"] ?? ""),
            "level_label" => (string) ($_POST["filiere"] ?? ""),
            "student_code" => (string) ($_POST["numero_etudiant"] ?? ""),
            "status" => (string) ($_POST["statut"] ?? "actif"),
        ]);

        set_flash("success", "Etudiant ajoute avec succes. Identifiant: " . $account["username"] . " | Mot de passe: " . $account["password"]);
        header("Location: dashboard-enseignant-liste-etudiants.php");
        exit;
    } catch (Throwable $exception) {
        $error = friendly_save_error($exception, "Impossible d'enregistrer l'etudiant. Verifiez les donnees saisies.");
    }
}
?>
<!doctype html>
<html lang="fr">
  <head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1" name="viewport"/>
    <title>Ajouter un etudiant | Enseignant</title>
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
            <span>Espace enseignant</span>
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
          <div class="toast-note">L'etudiant ajoute ici sera visible dans le tableau si sa classe correspond a vos affectations.</div>
        </aside>
        <section class="card main">
          <div class="workspace-stack">
            <div class="workspace-header">
              <div>
                <h3>Ajouter un etudiant</h3>
                <p>Ajoutez une fiche puis retrouvez-la dans votre liste d'etudiants.</p>
              </div>
              <div class="workspace-actions">
                <a class="btn btn-ghost" href="dashboard-enseignant-liste-etudiants.php">Retour</a>
              </div>
            </div>
            <form action="" class="form-shell" method="post">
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
                    <label for="date_naissance">Date de naissance</label>
                    <input id="date_naissance" name="date_naissance" type="date" value="<?= htmlspecialchars((string) ($_POST["date_naissance"] ?? ""), ENT_QUOTES, "UTF-8") ?>"/>
                  </div>
                  <div class="field">
                    <label for="adresse">Adresse</label>
                    <input id="adresse" name="adresse" type="text" value="<?= htmlspecialchars((string) ($_POST["adresse"] ?? ""), ENT_QUOTES, "UTF-8") ?>"/>
                  </div>
                </div>
              </div>
              <div class="form-section">
                <p class="section-label">Parcours</p>
                <div class="field-grid-2">
                  <div class="field">
                    <label for="filiere">Formation</label>
                    <select id="filiere" name="filiere">
                      <option value="">Choisir une formation</option>
                      <?php foreach ($formations as $formation): ?>
                        <option value="<?= htmlspecialchars($formation, ENT_QUOTES, "UTF-8") ?>" <?= (($_POST["filiere"] ?? "") === $formation) ? "selected" : "" ?>><?= htmlspecialchars($formation, ENT_QUOTES, "UTF-8") ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="field">
                    <label for="classe">Classe</label>
                    <select id="classe" name="classe" required>
                      <option value="">Choisir une classe</option>
                      <?php foreach ($classRows as $classRow): ?>
                        <option value="<?= htmlspecialchars((string) $classRow["name"], ENT_QUOTES, "UTF-8") ?>" <?= (($_POST["classe"] ?? "") === (string) $classRow["name"]) ? "selected" : "" ?>><?= htmlspecialchars((string) $classRow["name"], ENT_QUOTES, "UTF-8") ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>
                <div class="field-grid-2">
                  <div class="field">
                    <label for="numero_etudiant">Numero d'etudiant</label>
                    <input id="numero_etudiant" name="numero_etudiant" type="text" value="<?= htmlspecialchars((string) ($_POST["numero_etudiant"] ?? ""), ENT_QUOTES, "UTF-8") ?>"/>
                  </div>
                  <div class="field">
                    <label for="role">Role</label>
                    <select id="role" name="role">
                      <option selected value="etudiant">Etudiant</option>
                    </select>
                  </div>
                </div>
                <div class="field">
                  <label for="statut">Statut</label>
                  <select id="statut" name="statut">
                    <option value="actif" <?= (($_POST["statut"] ?? "actif") === "actif") ? "selected" : "" ?>>Actif</option>
                    <option value="en_attente" <?= (($_POST["statut"] ?? "") === "en_attente") ? "selected" : "" ?>>En attente</option>
                    <option value="inactif" <?= (($_POST["statut"] ?? "") === "inactif") ? "selected" : "" ?>>Inactif</option>
                  </select>
                </div>
              </div>
              <div class="form-actions">
                <a class="btn btn-ghost" href="dashboard-enseignant-liste-etudiants.php">Annuler</a>
                <button class="btn btn-primary" type="submit">Enregistrer</button>
              </div>
            </form>
          </div>
        </section>
      </div>
    </main>
  </body>
</html>
