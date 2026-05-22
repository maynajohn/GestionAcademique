<?php
declare(strict_types=1);

require_once __DIR__ . "/../../app/bootstrap.php";
require_role("teacher");

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}

$user = current_user() ?? [];
$statement = db()->prepare(
    "SELECT
        u.identifiant,
        u.prenom,
        u.nom,
        COALESCE(u.email, '') AS email,
        COALESCE(u.telephone, '') AS telephone,
        COALESCE(u.adresse, '') AS adresse,
        COALESCE(t.code_enseignant, '') AS code_enseignant,
        COALESCE(t.specialite, '') AS specialite,
        COALESCE(t.departement, '') AS departement,
        COALESCE(t.grade, '') AS grade,
        COALESCE(t.statut_enseignant, '') AS statut_enseignant
     FROM utilisateurs u
     LEFT JOIN enseignants t ON t.utilisateur_id = u.id
     WHERE u.id = :user_id
     LIMIT 1"
);
$statement->execute(["user_id" => (int) ($user["id"] ?? 0)]);
$profile = $statement->fetch() ?: [];

$statsStatement = db()->prepare(
    "SELECT
        COUNT(DISTINCT am.module_id) AS total_modules,
        COUNT(DISTINCT am.classe_id) AS total_classes
     FROM enseignants t
     LEFT JOIN affectations_modules am ON am.enseignant_id = t.id
     WHERE t.utilisateur_id = :user_id"
);
$statsStatement->execute(["user_id" => (int) ($user["id"] ?? 0)]);
$stats = $statsStatement->fetch() ?: ["total_modules" => 0, "total_classes" => 0];
?>
<!doctype html>
<html lang="fr">
  <head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1" name="viewport"/>
    <title>Mon compte | Enseignant</title>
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
            <span>Mon compte enseignant</span>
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
          </nav>
        </aside>
        <section class="card main">
          <div class="workspace-stack account-shell">
            <section class="account-hero">
              <article class="card account-cover">
                <div class="profile-header">
                  <div class="avatar">
                    <img alt="Photo de profil enseignant" src="https://i.pravatar.cc/100?u=teacher-<?= e((string) ($profile["identifiant"] ?? "teacher")) ?>"/>
                  </div>
                  <div class="profile-info">
                    <div>
                      <h2><?= e(trim((string) ($profile["prenom"] ?? "") . " " . (string) ($profile["nom"] ?? ""))) ?></h2>
                      <p><?= e((string) (($profile["specialite"] ?? "") !== "" ? $profile["specialite"] : "Enseignant")) ?></p>
                    </div>
                    <span class="badge"><?= e((string) (($profile["grade"] ?? "") !== "" ? $profile["grade"] : "Enseignant")) ?></span>
                  </div>
                </div>
                <div class="account-mini-badges">
                  <span class="account-mini-badge"><i class="fa-solid fa-building-columns"></i> <?= e((string) (($profile["departement"] ?? "") !== "" ? $profile["departement"] : "Aucun")) ?></span>
                  <span class="account-mini-badge"><i class="fa-solid fa-user-tie"></i> <?= e((string) (($profile["code_enseignant"] ?? "") !== "" ? $profile["code_enseignant"] : "Aucun")) ?></span>
                  <span class="account-mini-badge"><i class="fa-solid fa-circle-check"></i> <?= e((string) (($profile["statut_enseignant"] ?? "") !== "" ? $profile["statut_enseignant"] : "actif")) ?></span>
                </div>
              </article>
              <article class="card account-side">
                <h3>Repere rapide</h3>
                <div class="account-quick-stats">
                  <div class="account-stat"><span>Departement</span><strong><?= e((string) (($profile["departement"] ?? "") !== "" ? $profile["departement"] : "Aucun")) ?></strong></div>
                  <div class="account-stat"><span>Grade</span><strong><?= e((string) (($profile["grade"] ?? "") !== "" ? $profile["grade"] : "Aucun")) ?></strong></div>
                  <div class="account-stat"><span>Modules</span><strong><?= e((string) ($stats["total_modules"] ?? 0)) ?></strong></div>
                  <div class="account-stat"><span>Classes</span><strong><?= e((string) ($stats["total_classes"] ?? 0)) ?></strong></div>
                </div>
              </article>
            </section>
            <section class="account-grid">
              <article class="card account-section">
                <div class="account-section-head">
                  <div>
                    <h3>Informations du profil</h3>
                    <p class="small">Informations du compte connecte.</p>
                  </div>
                </div>
                <form class="account-form" data-account-form>
                  <div class="account-form-grid">
                    <label class="account-field"><span>Prenom</span> <input type="text" value="<?= e((string) ($profile["prenom"] ?? "")) ?>"/></label>
                    <label class="account-field"><span>Nom</span> <input type="text" value="<?= e((string) ($profile["nom"] ?? "")) ?>"/></label>
                    <label class="account-field"><span>Email</span> <input type="email" value="<?= e((string) ($profile["email"] ?? "")) ?>"/></label>
                    <label class="account-field"><span>Telephone</span> <input type="text" value="<?= e((string) ($profile["telephone"] ?? "")) ?>"/></label>
                    <label class="account-field"><span>Grade</span> <input type="text" value="<?= e((string) (($profile["grade"] ?? "") !== "" ? $profile["grade"] : "Aucun")) ?>"/></label>
                    <label class="account-field"><span>Departement</span> <input type="text" value="<?= e((string) (($profile["departement"] ?? "") !== "" ? $profile["departement"] : "Aucun")) ?>"/></label>
                    <label class="account-field"><span>Specialite</span> <input type="text" value="<?= e((string) (($profile["specialite"] ?? "") !== "" ? $profile["specialite"] : "Aucun")) ?>"/></label>
                    <label class="account-field"><span>Identifiant</span> <input type="text" value="<?= e((string) ($profile["identifiant"] ?? "")) ?>"/></label>
                    <label class="account-field"><span>Code enseignant</span> <input type="text" value="<?= e((string) (($profile["code_enseignant"] ?? "") !== "" ? $profile["code_enseignant"] : "Aucun")) ?>"/></label>
                    <label class="account-field"><span>Statut</span> <input type="text" value="<?= e((string) (($profile["statut_enseignant"] ?? "") !== "" ? $profile["statut_enseignant"] : "actif")) ?>"/></label>
                    <label class="account-field account-field--full"><span>Adresse</span> <textarea><?= e((string) (($profile["adresse"] ?? "") !== "" ? $profile["adresse"] : "Aucun pour le moment")) ?></textarea></label>
                  </div>
                  <div class="account-actions">
                    <button class="btn btn-primary" data-profile-edit type="button"><i class="fa-solid fa-pen-to-square"></i> Modifier le profil</button>
                    <button class="btn btn-primary" data-profile-save hidden type="button"><i class="fa-solid fa-floppy-disk"></i> Enregistrer le profil</button>
                    <button class="btn btn-ghost" data-profile-cancel hidden type="button">Annuler</button>
                  </div>
                </form>
              </article>
            </section>
          </div>
        </section>
      </div>
    </main>
  </body>
</html>
