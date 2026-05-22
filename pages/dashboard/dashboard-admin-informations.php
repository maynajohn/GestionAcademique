<?php
declare(strict_types=1);

require_once __DIR__ . "/../../app/bootstrap.php";
require_role("admin");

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
        COALESCE(a.code_admin, '') AS code_admin,
        COALESCE(a.statut_admin, '') AS statut_admin
     FROM utilisateurs u
     LEFT JOIN administrateurs a ON a.utilisateur_id = u.id
     WHERE u.id = :user_id
     LIMIT 1"
);
$statement->execute(["user_id" => (int) ($user["id"] ?? 0)]);
$profile = $statement->fetch() ?: [];

$teacherCount = (int) db()->query("SELECT COUNT(*) FROM enseignants")->fetchColumn();
$studentCount = (int) db()->query("SELECT COUNT(*) FROM etudiants")->fetchColumn();
$moduleCount = (int) db()->query("SELECT COUNT(*) FROM modules_pedagogiques")->fetchColumn();
?>
<!doctype html>
<html lang="fr">
  <head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1" name="viewport"/>
    <title>Mon compte | Admin</title>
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
            <span>Mon compte administrateur</span>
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
          <div class="workspace-stack account-shell">
            <section class="account-hero">
              <article class="card account-cover">
                <div class="profile-header">
                  <div class="avatar">
                    <img alt="Photo de profil administrateur" src="https://i.pravatar.cc/100?u=admin-<?= e((string) ($profile["identifiant"] ?? "admin")) ?>"/>
                  </div>
                  <div class="profile-info">
                    <div>
                      <h2><?= e(trim((string) ($profile["prenom"] ?? "") . " " . (string) ($profile["nom"] ?? ""))) ?></h2>
                      <p>Administrateur</p>
                    </div>
                    <span class="badge"><?= e((string) (($profile["statut_admin"] ?? "") !== "" ? $profile["statut_admin"] : "actif")) ?></span>
                  </div>
                </div>
                <div class="account-mini-badges">
                  <span class="account-mini-badge"><i class="fa-solid fa-user-shield"></i> Administration</span>
                  <span class="account-mini-badge"><i class="fa-solid fa-key"></i> <?= e((string) (($profile["identifiant"] ?? "") !== "" ? $profile["identifiant"] : "Aucun")) ?></span>
                  <span class="account-mini-badge"><i class="fa-solid fa-circle-check"></i> <?= e((string) (($profile["statut_admin"] ?? "") !== "" ? $profile["statut_admin"] : "actif")) ?></span>
                </div>
              </article>
              <article class="card account-side">
                <h3>Repere rapide</h3>
                <div class="account-quick-stats">
                  <div class="account-stat"><span>Code admin</span><strong><?= e((string) (($profile["code_admin"] ?? "") !== "" ? $profile["code_admin"] : "Aucun")) ?></strong></div>
                  <div class="account-stat"><span>Enseignants</span><strong><?= e((string) $teacherCount) ?></strong></div>
                  <div class="account-stat"><span>Etudiants</span><strong><?= e((string) $studentCount) ?></strong></div>
                  <div class="account-stat"><span>Modules</span><strong><?= e((string) $moduleCount) ?></strong></div>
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
                    <label class="account-field"><span>Identifiant</span> <input type="text" value="<?= e((string) ($profile["identifiant"] ?? "")) ?>"/></label>
                    <label class="account-field"><span>Code admin</span> <input type="text" value="<?= e((string) (($profile["code_admin"] ?? "") !== "" ? $profile["code_admin"] : "Aucun")) ?>"/></label>
                    <label class="account-field"><span>Statut</span> <input type="text" value="<?= e((string) (($profile["statut_admin"] ?? "") !== "" ? $profile["statut_admin"] : "actif")) ?>"/></label>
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
