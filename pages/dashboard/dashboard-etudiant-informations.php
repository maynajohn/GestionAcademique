<?php
declare(strict_types=1);

require_once __DIR__ . "/../../app/bootstrap.php";
require_role("student");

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
        COALESCE(u.date_naissance, '') AS date_naissance,
        COALESCE(u.adresse, '') AS adresse,
        COALESCE(s.numero_etudiant, '') AS student_code,
        COALESCE(s.filiere, '') AS filiere,
        COALESCE(s.classe, '') AS classe,
        COALESCE(s.statut_etudiant, '') AS statut_etudiant
     FROM utilisateurs u
     LEFT JOIN etudiants s ON s.utilisateur_id = u.id
     WHERE u.id = :user_id
     LIMIT 1"
);
$statement->execute(["user_id" => (int) ($user["id"] ?? 0)]);
$profile = $statement->fetch() ?: [];

$absenceCountStatement = db()->prepare("SELECT COUNT(*) FROM presences p INNER JOIN etudiants s ON s.id = p.etudiant_id WHERE s.utilisateur_id = :user_id AND p.statut_presence = 'absent'");
$absenceCountStatement->execute(["user_id" => (int) ($user["id"] ?? 0)]);
$absenceCount = (int) $absenceCountStatement->fetchColumn();
?>
<!doctype html>
<html lang="fr">
  <head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1" name="viewport"/>
    <title>Mon compte | Etudiant</title>
    <link href="../../public/css/styles.css" rel="stylesheet"/>
    <script defer src="../../public/js/script.js"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet"/>
  </head>
  <body data-notifications-title="Actualites etudiant">
    <header class="top-nav">
      <div class="container top-nav-inner">
        <div class="brand">
          <div aria-hidden="true" class="logo"></div>
          <div class="brand-title">
            <strong>NovaSphere University</strong>
            <span>Mon compte etudiant</span>
          </div>
        </div>
        <div class="nav-actions">
          <span class="pill"><i class="fa-solid fa-user-graduate"></i> Etudiant</span>
          <a class="btn btn-ghost" href="../logout.php">Deconnexion</a>
        </div>
      </div>
    </header>
    <main class="page">
      <div class="container dashboard-layout">
        <aside class="card sidebar">
          <div class="section-title">Mon espace</div>
          <p class="small">Consultez vos informations, vos notes et votre presence.</p>
          <nav aria-label="Menu etudiant" class="nav-list">
            <a class="nav-item" href="dashboard-etudiant.php"><div class="left"><i class="fa-solid fa-house icon yellow"></i><strong>Accueil</strong></div><span class="tag">Vue</span></a>
            <a class="nav-item" href="dashboard-etudiant-releve.php"><div class="left"><i class="fa-solid fa-chart-line icon primary"></i><strong>Releve de notes</strong></div><span class="tag">Resultats</span></a>
            <a class="nav-item" href="dashboard-etudiant-abscences.php"><div class="left"><i class="fa-solid fa-calendar-days icon cyan"></i><strong>Absences</strong></div><span class="tag">Presence</span></a>
          </nav>
        </aside>
        <section class="card main">
          <div class="workspace-stack account-shell">
            <section class="account-hero">
              <article class="card account-cover">
                <div class="profile-header">
                  <div class="avatar">
                    <img alt="Photo de profil etudiant" src="https://i.pravatar.cc/100?u=student-<?= e((string) ($profile["identifiant"] ?? "student")) ?>"/>
                  </div>
                  <div class="profile-info">
                    <div>
                      <h2><?= e(trim((string) ($profile["prenom"] ?? "") . " " . (string) ($profile["nom"] ?? ""))) ?></h2>
                      <p><?= e((string) (($profile["filiere"] ?? "") !== "" ? $profile["filiere"] : "Etudiant")) ?> - <?= e((string) (($profile["classe"] ?? "") !== "" ? $profile["classe"] : "Aucune classe")) ?></p>
                    </div>
                    <span class="badge"><?= e((string) (($profile["statut_etudiant"] ?? "") !== "" ? $profile["statut_etudiant"] : "actif")) ?></span>
                  </div>
                </div>
                <div class="account-mini-badges">
                  <span class="account-mini-badge"><i class="fa-solid fa-laptop-code"></i> <?= e((string) (($profile["filiere"] ?? "") !== "" ? $profile["filiere"] : "Aucun")) ?></span>
                  <span class="account-mini-badge"><i class="fa-solid fa-id-card"></i> <?= e((string) (($profile["student_code"] ?? "") !== "" ? $profile["student_code"] : "Aucun")) ?></span>
                  <span class="account-mini-badge"><i class="fa-solid fa-layer-group"></i> <?= e((string) (($profile["classe"] ?? "") !== "" ? $profile["classe"] : "Aucun")) ?></span>
                </div>
              </article>
              <article class="card account-side">
                <h3>Repere rapide</h3>
                <div class="account-quick-stats">
                  <div class="account-stat"><span>Formation</span><strong><?= e((string) (($profile["filiere"] ?? "") !== "" ? $profile["filiere"] : "Aucun")) ?></strong></div>
                  <div class="account-stat"><span>Classe</span><strong><?= e((string) (($profile["classe"] ?? "") !== "" ? $profile["classe"] : "Aucun")) ?></strong></div>
                  <div class="account-stat"><span>Numero</span><strong><?= e((string) (($profile["student_code"] ?? "") !== "" ? $profile["student_code"] : "Aucun")) ?></strong></div>
                  <div class="account-stat"><span>Absences</span><strong><?= e((string) $absenceCount) ?></strong></div>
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
                    <label class="account-field"><span>Date de naissance</span> <input type="text" value="<?= e((string) (($profile["date_naissance"] ?? "") !== "" ? $profile["date_naissance"] : "Aucun")) ?>"/></label>
                    <label class="account-field"><span>Classe</span> <input type="text" value="<?= e((string) (($profile["classe"] ?? "") !== "" ? $profile["classe"] : "Aucun")) ?>"/></label>
                    <label class="account-field"><span>Formation</span> <input type="text" value="<?= e((string) (($profile["filiere"] ?? "") !== "" ? $profile["filiere"] : "Aucun")) ?>"/></label>
                    <label class="account-field"><span>Numero d'etudiant</span> <input type="text" value="<?= e((string) (($profile["student_code"] ?? "") !== "" ? $profile["student_code"] : "Aucun")) ?>"/></label>
                    <label class="account-field"><span>Identifiant</span> <input type="text" value="<?= e((string) ($profile["identifiant"] ?? "")) ?>"/></label>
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
