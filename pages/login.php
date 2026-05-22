<?php

declare(strict_types=1);

require_once __DIR__ . "/../app/bootstrap.php";

if (is_logged_in()) {
    redirect_by_role((string) current_user()["role"]);
}

$error = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim((string) ($_POST["username"] ?? ""));
    $password = (string) ($_POST["password"] ?? "");

    $user = attempt_login($username, $password);

    if ($user) {
        redirect_by_role((string) $user["role"]);
    }

    $error = "Identifiant ou mot de passe incorrect.";
}
?>
<!doctype html>
<html lang="fr">
  <head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1" name="viewport"/>
    <title>Connexion | NovaSphere University</title>
    <link href="../public/css/styles.css" rel="stylesheet"/>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet"/>
    <script defer src="../public/js/script.js"></script>
  </head>
  <body class="auth-page">
    <header class="top-nav">
      <div class="container top-nav-inner">
        <div class="brand">
          <div aria-hidden="true" class="logo"></div>
          <div class="brand-title">
            <strong>NovaSphere University</strong>
            <span>Connexion securisee a la plateforme</span>
          </div>
        </div>
        <div class="nav-actions"></div>
      </div>
    </header>
    <main class="page">
      <div class="container auth-shell">
        <section class="auth-stage" aria-label="Acces par role">
          <div class="auth-stage__content">
            <div class="auth-stage__panel">
              <p class="auth-eyebrow"><i class="fa-solid fa-layer-group"></i> Acces par role</p>
              <h2 class="auth-stage__heading">Un seul portail, trois espaces metier.</h2>
              <p class="auth-stage__copy">L'admin cree les comptes enseignants et etudiants, puis chacun se connecte avec son identifiant pour acceder a son espace dedie.</p>
            </div>
            <div aria-label="Apercu des roles" class="role-cards auth-stage-role-cards">
              <div class="role-card auth-stage-role-card">
                <div class="role-left">
                  <div class="role-icon">A</div>
                  <div class="role-meta">
                    <strong>Administrateur</strong>
                    <span>Cree les comptes, pilote les classes et gere la plateforme</span>
                  </div>
                </div>
                <span class="tag tag-admin">Controle total</span>
              </div>
              <div class="role-card auth-stage-role-card">
                <div class="role-left">
                  <div class="role-icon">E</div>
                  <div class="role-meta">
                    <strong>Enseignant</strong>
                    <span>Suit les etudiants, les notes, les modules et les absences</span>
                  </div>
                </div>
                <span class="tag tag-teacher">Pedagogie</span>
              </div>
              <div class="role-card auth-stage-role-card">
                <div class="role-left">
                  <div class="role-icon">S</div>
                  <div class="role-meta">
                    <strong>Etudiant</strong>
                    <span>Consulte les notes, les absences et les informations personnelles</span>
                  </div>
                </div>
                <span class="tag tag-student">Consultation</span>
              </div>
            </div>
          </div>
        </section>
        <section class="auth-login-shell">
          <span class="auth-eyebrow"><i class="fa-solid fa-shield-halved"></i> Connexion securisee</span>
          <h1>Bienvenue</h1>
          <p>Connectez-vous pour acceder a votre espace.</p>
          <form action="" aria-label="Formulaire de connexion" class="form" method="post">
            <div>
              <div class="label">
                <span>Identifiant</span>
              </div>
              <input class="input" name="username" placeholder="Saisissez votre identifiant" required type="text"/>
            </div>
            <div>
              <div class="label">
                <span>Mot de passe</span>
              </div>
              <input class="input" name="password" placeholder="Saisissez votre mot de passe" required type="password"/>
            </div>
            <?php if ($error): ?>
              <div class="alert-card alert-card--error">Mot de passe incorrect ou identifiant introuvable. Verifiez vos informations puis reessayez.</div>
            <?php endif; ?>
            <div class="form-row">
              <label class="checkbox"><input name="remember" type="checkbox"/> Garder ma session active</label>
            </div>
            <div class="form-actions">
              <button class="btn btn-primary" type="submit">Se connecter <i class="fa-solid fa-arrow-right"></i></button>
            </div>
          </form>
        </section>
      </div>
    </main>
  </body>
</html>
