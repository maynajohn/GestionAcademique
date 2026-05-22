<?php
declare(strict_types=1);

require_once __DIR__ . "/../../app/bootstrap.php";
require_role("student");

// Petite fonction d'echappement HTML pour afficher les donnees sans risque.
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}

function justification_view_url(int $justificationId): ?string
{
    if ($justificationId <= 0) {
        return null;
    }

    return "justification-view.php?id=" . $justificationId;
}

// On recupere l'etudiant connecte depuis la session pour limiter l'acces a ses propres absences.
$studentStatement = db()->prepare("SELECT id FROM etudiants WHERE utilisateur_id = :user_id LIMIT 1");
$studentStatement->execute(["user_id" => (int) (current_user()["id"] ?? 0)]);
$studentId = (int) ($studentStatement->fetchColumn() ?: 0);
$flash = get_flash();
$error = null;

if ($_SERVER["REQUEST_METHOD"] === "POST" && (string) ($_POST["action"] ?? "") === "submit_justification" && $studentId > 0) {
    // Le justificatif est attache a une absence deja enregistree.
    $presenceId = (int) ($_POST["presence_id"] ?? 0);
    $title = trim((string) ($_POST["titre"] ?? ""));
    $description = trim((string) ($_POST["description"] ?? ""));
    $fileName = trim((string) (basename((string) ($_FILES["piece_justificative"]["name"] ?? ""))));

    if ($presenceId <= 0 || $title === "" || $description === "" || $fileName === "") {
        $error = "Veuillez remplir le titre, la description et choisir une piece justificative.";
    } else {
        $checkStatement = db()->prepare(
            "SELECT p.id
             FROM presences p
             INNER JOIN seances_cours sc ON sc.id = p.seance_id
             WHERE p.id = :presence_id
               AND p.etudiant_id = :student_id
               AND p.statut_presence = 'absent'
             LIMIT 1"
        );
        $checkStatement->execute([
            "presence_id" => $presenceId,
            "student_id" => $studentId,
        ]);

        if (!(int) ($checkStatement->fetchColumn() ?: 0)) {
            $error = "Absence introuvable.";
        } else {
            // Les pieces sont deposees localement, puis le nom du fichier est enregistre en base.
            $uploadDirectory = dirname(__DIR__, 2) . "/storage/justificatifs";
            if (!is_dir($uploadDirectory)) {
                mkdir($uploadDirectory, 0777, true);
            }

            $savedName = time() . "-" . preg_replace('/[^A-Za-z0-9._-]/', '-', $fileName);
            $targetPath = $uploadDirectory . "/" . $savedName;

            if (!move_uploaded_file((string) ($_FILES["piece_justificative"]["tmp_name"] ?? ""), $targetPath)) {
                $error = "Impossible d'envoyer la piece justificative.";
            } else {
                $statement = db()->prepare(
                    "INSERT INTO justificatifs_absence (presence_id, fichier_justificatif, description, statut_validation)
                     VALUES (:presence_id, :fichier, :description, 'pending')
                     ON DUPLICATE KEY UPDATE
                       fichier_justificatif = VALUES(fichier_justificatif),
                       description = VALUES(description),
                       statut_validation = 'pending',
                       valide_le = NULL,
                       utilisateur_validateur_id = NULL"
                );
                $statement->execute([
                    "presence_id" => $presenceId,
                    "fichier" => $savedName,
                    "description" => $title . " - " . $description,
                ]);

                set_flash("success", "Justificatif envoye avec succes.");
                header("Location: dashboard-etudiant-abscences.php");
                exit;
            }
        }
    }
}

$absences = [];
if ($studentId > 0) {
    // Le tableau ne montre que les absences du compte connecte avec leur statut de justification.
    $absenceStatement = db()->prepare(
        "SELECT
            p.id AS presence_id,
            DATE_FORMAT(sc.date_seance, '%Y-%m-%d') AS absence_date,
            TIME_FORMAT(sc.heure_debut, '%H:%i') AS absence_start_time,
            TIME_FORMAT(COALESCE(sc.heure_fin, sc.heure_debut), '%H:%i') AS absence_end_time,
            m.nom_module AS module_name,
            COALESCE(ja.id, 0) AS justification_id,
            COALESCE(ja.description, '') AS description,
            COALESCE(ja.fichier_justificatif, '') AS justification_file,
            COALESCE(ja.statut_validation, '') AS review_status
         FROM presences p
         INNER JOIN seances_cours sc ON sc.id = p.seance_id
         INNER JOIN modules_pedagogiques m ON m.id = sc.module_id
         LEFT JOIN justificatifs_absence ja ON ja.presence_id = p.id
         WHERE p.etudiant_id = :student_id
           AND p.statut_presence = 'absent'
         ORDER BY sc.date_seance DESC, sc.heure_debut DESC"
    );
    $absenceStatement->execute(["student_id" => $studentId]);
    $absences = $absenceStatement->fetchAll();
}
?>
<!doctype html>
<html lang="fr">
  <head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1" name="viewport"/>
    <title>Mes absences | Etudiant</title>
    <link href="../../public/css/styles.css" rel="stylesheet"/>
    <script defer src="../../public/js/script.js"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet"/>
  </head>
  <body class="student-course-attendance-page" data-notifications-title="Actualites etudiant">
    <header class="top-nav">
      <div class="container top-nav-inner">
        <div class="brand">
          <div aria-hidden="true" class="logo"></div>
          <div class="brand-title">
            <strong>NovaSphere University</strong>
            <span>Consultation des absences de cours</span>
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
          <div class="workspace-stack">
            <?php if ($flash): ?>
              <div class="toast-note <?= ($flash["type"] ?? "") === "success" ? "toast-note--success" : "toast-note--danger" ?>"><?= e((string) $flash["message"]) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
              <div class="toast-note toast-note--danger"><?= e($error) ?></div>
            <?php endif; ?>
            <div class="workspace-header">
              <div>
                <h3>Mes absences de cours</h3>
                <p>Suivi detaille des absences et justificatifs.</p>
              </div>
            </div>
            <article class="info-card consultation-card">
              <div class="attendance-hero-top">
                <div>
                  <p class="section-label">Suivi detaille</p>
                  <h4>Liste des absences</h4>
                </div>
              </div>
              <div class="student-table-wrap">
                <table class="table" aria-label="Historique des absences etudiant">
                  <thead>
                    <tr><th>Date</th><th>Debut</th><th>Fin</th><th>Module</th><th>Statut</th><th>Document</th><th>Action</th></tr>
                  </thead>
                  <tbody>
                    <?php if (!$absences): ?>
                      <tr><td class="small" colspan="7">Aucune absence pour le moment.</td></tr>
                    <?php else: ?>
                      <?php foreach ($absences as $absence): ?>
                        <?php
                        $statusCode = (string) ($absence["review_status"] ?? "");
                        $status = match ($statusCode) {
                            "accepted" => "Accepte",
                            "rejected" => "Refuse",
                            "pending" => "En attente",
                            default => "Absence enregistree",
                        };
                        $templateId = "justify-absence-" . (int) $absence["presence_id"];
                        $documentUrl = justification_view_url((int) ($absence["justification_id"] ?? 0));
                        $documentTemplateId = "document-absence-" . (int) $absence["presence_id"];
                        ?>
                        <tr>
                          <td><?= e((string) $absence["absence_date"]) ?></td>
                          <td><?= e((string) $absence["absence_start_time"]) ?></td>
                          <td><?= e((string) $absence["absence_end_time"]) ?></td>
                          <td><?= e((string) $absence["module_name"]) ?></td>
                          <td><span class="status-badge <?= $statusCode === "accepted" ? "status-badge--success" : ($statusCode === "rejected" ? "status-badge--danger" : "status-badge--neutral") ?>"><?= e($status) ?></span></td>
                          <td>
                            <?php if ($documentUrl): ?>
                              <button class="btn btn-ghost btn-sm" data-document-template="<?= e($documentTemplateId) ?>" data-modal-action="document" data-modal-title="Consultation du justificatif" type="button">Consulter</button>
                            <?php else: ?>
                              <?= e((string) (($absence["justification_file"] ?? "") !== "" ? $absence["justification_file"] : "Rien")) ?>
                            <?php endif; ?>
                          </td>
                          <td>
                            <?php if ($statusCode === ""): ?>
                              <button class="btn btn-primary btn-sm" data-modal-action="justify" data-modal-title="Justifier l'absence" data-justify-template="<?= e($templateId) ?>" type="button">Justifier</button>
                            <?php else: ?>
                              <button class="btn btn-ghost btn-sm btn-disabled" disabled type="button">Deja justifie</button>
                            <?php endif; ?>
                          </td>
                        </tr>
                        <template id="<?= e($templateId) ?>">
                          <form class="modal-form modal-form--rich" enctype="multipart/form-data" method="post">
                            <input name="action" type="hidden" value="submit_justification"/>
                            <input name="presence_id" type="hidden" value="<?= (int) $absence["presence_id"] ?>"/>
                            <div class="modal-form-grid">
                              <label class="field">
                                <span>Module</span>
                                <input class="input" readonly type="text" value="<?= e((string) $absence["module_name"]) ?>"/>
                              </label>
                              <label class="field">
                                <span>Date</span>
                                <input class="input" readonly type="text" value="<?= e((string) $absence["absence_date"]) ?>"/>
                              </label>
                              <label class="field">
                                <span>Heure de debut</span>
                                <input class="input" readonly type="text" value="<?= e((string) $absence["absence_start_time"]) ?>"/>
                              </label>
                              <label class="field">
                                <span>Heure de fin</span>
                                <input class="input" readonly type="text" value="<?= e((string) $absence["absence_end_time"]) ?>"/>
                              </label>
                              <label class="field">
                                <span>Titre</span>
                                <input class="input" name="titre" required type="text"/>
                              </label>
                              <label class="field">
                                <span>Piece justificative</span>
                                <input class="input" name="piece_justificative" required type="file"/>
                              </label>
                            </div>
                            <label class="field">
                              <span>Description</span>
                              <textarea class="input" name="description" required rows="4"></textarea>
                            </label>
                            <div class="form-actions">
                              <button class="btn btn-ghost" data-close-modal type="button">Annuler</button>
                              <button class="btn btn-primary" type="submit">Envoyer le justificatif</button>
                            </div>
                          </form>
                        </template>
                        <?php if ($documentUrl): ?>
                          <template id="<?= e($documentTemplateId) ?>">
                            <div class="document-modal">
                              <div class="document-meta">
                                <div class="document-meta-card"><span>Module</span><strong><?= e((string) $absence["module_name"]) ?></strong></div>
                                <div class="document-meta-card"><span>Date</span><strong><?= e((string) $absence["absence_date"]) ?></strong></div>
                                <div class="document-meta-card"><span>Debut</span><strong><?= e((string) $absence["absence_start_time"]) ?></strong></div>
                                <div class="document-meta-card"><span>Fin</span><strong><?= e((string) $absence["absence_end_time"]) ?></strong></div>
                                <div class="document-meta-card"><span>Statut</span><strong><?= e($status) ?></strong></div>
                              </div>
                              <div class="document-viewer">
                                <iframe src="<?= e((string) $documentUrl) ?>" title="Justificatif de l'absence"></iframe>
                              </div>
                              <div class="document-modal__actions">
                                <a class="btn btn-ghost" href="<?= e((string) $documentUrl) ?>" rel="noopener noreferrer" target="_blank">Ouvrir dans un onglet</a>
                              </div>
                            </div>
                          </template>
                        <?php endif; ?>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </article>
          </div>
        </section>
      </div>
    </main>
  </body>
</html>
