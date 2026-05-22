<?php

declare(strict_types=1);

function set_flash(string $type, string $message): void
{
    $_SESSION["flash"] = [
        "type" => $type,
        "message" => $message,
    ];
}

function get_flash(): ?array
{
    $flash = $_SESSION["flash"] ?? null;
    unset($_SESSION["flash"]);

    return is_array($flash) ? $flash : null;
}

function friendly_save_error(Throwable $exception, string $fallback): string
{
    $message = strtolower(trim($exception->getMessage()));

    if ($message === "") {
        return $fallback;
    }

    if (str_contains($message, "users.email") || str_contains($message, "utilisateurs.email") || str_contains($message, "for key 'email'")) {
        return "Cet email existe deja. Utilisez une autre adresse email.";
    }

    if (str_contains($message, "students.student_code") || str_contains($message, "etudiants.numero_etudiant") || str_contains($message, "for key 'student_code'") || str_contains($message, "for key 'numero_etudiant'")) {
        return "Ce numero d'etudiant existe deja.";
    }

    if (str_contains($message, "teachers.teacher_code") || str_contains($message, "enseignants.code_enseignant") || str_contains($message, "for key 'teacher_code'") || str_contains($message, "for key 'code_enseignant'")) {
        return "Le code enseignant existe deja. Reessayez.";
    }

    if (str_contains($message, "users.username") || str_contains($message, "utilisateurs.identifiant") || str_contains($message, "for key 'username'") || str_contains($message, "for key 'identifiant'")) {
        return "Cet identifiant existe deja. Reessayez.";
    }

    if (str_contains($message, "modules.module_code") || str_contains($message, "modules_pedagogiques.code_module") || str_contains($message, "for key 'module_code'") || str_contains($message, "for key 'code_module'")) {
        return "Ce module existe deja avec le meme code.";
    }

    if (str_contains($message, "classes.name") || str_contains($message, "classes_academiques.nom_classe") || str_contains($message, "for key 'uniq_teacher_module_class'") || str_contains($message, "for key 'uniq_affectation_enseignant_module_classe'")) {
        return "Cette affectation existe deja pour cette classe.";
    }

    if (str_contains($message, "veuillez remplir les champs obligatoires")) {
        return "Veuillez remplir tous les champs obligatoires.";
    }

    if (str_contains($message, "la classe est obligatoire")) {
        return "La classe est obligatoire.";
    }

    return $fallback;
}

function predefined_class_catalog(): array
{
    return [
        ["name" => "1A licence", "level_label" => "Licence", "semester" => "S1"],
        ["name" => "2A licence", "level_label" => "Licence", "semester" => "S3"],
        ["name" => "3A licence", "level_label" => "Licence", "semester" => "S5"],
        ["name" => "1A master", "level_label" => "Master", "semester" => "S1"],
        ["name" => "2A master", "level_label" => "Master", "semester" => "S3"],
        ["name" => "Doctorat", "level_label" => "Doctorat", "semester" => "S1"],
        ["name" => "1A CP", "level_label" => "Classe preparatoire", "semester" => "S1"],
        ["name" => "2A CP", "level_label" => "Classe preparatoire", "semester" => "S3"],
        ["name" => "1A CI", "level_label" => "Cycle ingenieur", "semester" => "S1"],
        ["name" => "2A CI", "level_label" => "Cycle ingenieur", "semester" => "S3"],
        ["name" => "3A CI", "level_label" => "Cycle ingenieur", "semester" => "S5"],
    ];
}

function predefined_formations(): array
{
    return [
        "Informatique",
        "Big Data",
        "AI",
        "Aeronautique",
        "Industriel",
    ];
}

function ensure_default_classes(PDO $pdo, string $academicYear = "2025-2026"): array
{
    $findStatement = $pdo->prepare("SELECT id FROM classes_academiques WHERE nom_classe = :name LIMIT 1");
    $insertStatement = $pdo->prepare(
        "INSERT INTO classes_academiques (nom_classe, libelle_filiere, semestre, annee_academique)
         VALUES (:name, :level_label, :semester, :academic_year)"
    );

    foreach (predefined_class_catalog() as $class) {
        $findStatement->execute(["name" => $class["name"]]);
        if ((int) ($findStatement->fetchColumn() ?: 0) > 0) {
            continue;
        }

        $insertStatement->execute([
            "name" => $class["name"],
            "level_label" => $class["level_label"],
            "semester" => $class["semester"],
            "academic_year" => $academicYear,
        ]);
    }

    return $pdo->query(
        "SELECT id, nom_classe AS name, libelle_filiere AS level_label, semestre AS semester, annee_academique AS academic_year
         FROM classes_academiques
         ORDER BY id"
    )->fetchAll();
}

function normalize_account_status(string $status): string
{
    return match ($status) {
        "actif", "active" => "active",
        "en_attente", "pending" => "inactive",
        default => "inactive",
    };
}

function translate_status_to_french(string $status): string
{
    return match ($status) {
        "active" => "actif",
        "inactive" => "inactif",
        default => $status !== "" ? $status : "inactif",
    };
}

function sync_admin_snapshot(PDO $pdo, int $userId): void
{
    $statement = $pdo->prepare(
        "UPDATE administrateurs a
         INNER JOIN utilisateurs u ON u.id = a.utilisateur_id
         SET a.code_admin = CONCAT('ADM-', u.id),
             a.prenom = u.prenom,
             a.nom = u.nom,
             a.email = u.email,
             a.identifiant = u.identifiant,
             a.mot_de_passe_visible = u.mot_de_passe_visible,
             a.telephone = u.telephone,
             a.adresse = u.adresse,
             a.statut_admin = CASE WHEN u.statut = 'active' THEN 'actif' ELSE 'inactif' END
         WHERE a.utilisateur_id = :user_id"
    );
    $statement->execute(["user_id" => $userId]);
}

function sync_student_snapshot(PDO $pdo, int $studentId): void
{
    $statement = $pdo->prepare(
        "UPDATE etudiants s
         INNER JOIN utilisateurs u ON u.id = s.utilisateur_id
         LEFT JOIN classes_academiques c ON c.id = s.classe_id
         SET s.numero_etudiant = s.numero_etudiant,
             s.prenom = u.prenom,
             s.nom = u.nom,
             s.email = u.email,
             s.telephone = u.telephone,
             s.date_naissance = u.date_naissance,
             s.adresse = u.adresse,
             s.filiere = c.libelle_filiere,
             s.classe = c.nom_classe,
             s.identifiant = u.identifiant,
             s.mot_de_passe_visible = u.mot_de_passe_visible,
             s.statut_etudiant = CASE WHEN u.statut = 'active' THEN 'actif' ELSE 'inactif' END
         WHERE s.id = :student_id"
    );
    $statement->execute(["student_id" => $studentId]);
}

function sync_teacher_snapshot(PDO $pdo, int $teacherId): void
{
    $statement = $pdo->prepare(
        "UPDATE enseignants t
         INNER JOIN utilisateurs u ON u.id = t.utilisateur_id
         SET t.code_enseignant = t.code_enseignant,
             t.prenom = u.prenom,
             t.nom = u.nom,
             t.email = u.email,
             t.telephone = u.telephone,
             t.adresse = u.adresse,
             t.specialite = t.specialite,
             t.identifiant = u.identifiant,
             t.mot_de_passe_visible = u.mot_de_passe_visible,
             t.statut_enseignant = CASE WHEN u.statut = 'active' THEN 'actif' ELSE 'inactif' END
         WHERE t.id = :teacher_id"
    );
    $statement->execute(["teacher_id" => $teacherId]);
}

function sync_module_snapshot(PDO $pdo, int $moduleId, ?int $teacherId = null, ?string $className = null, ?string $schedule = null, ?string $weeklyVolume = null, ?string $days = null): void
{
    $teacherName = null;

    if ($teacherId !== null && $teacherId > 0) {
        $teacherStatement = $pdo->prepare(
            "SELECT TRIM(CONCAT(COALESCE(u.prenom, ''), ' ', COALESCE(u.nom, '')))
             FROM enseignants t
             INNER JOIN utilisateurs u ON u.id = t.utilisateur_id
             WHERE t.id = :teacher_id
             LIMIT 1"
        );
        $teacherStatement->execute(["teacher_id" => $teacherId]);
        $teacherName = trim((string) ($teacherStatement->fetchColumn() ?: ""));
    }

    $statement = $pdo->prepare(
        "UPDATE modules_pedagogiques
         SET code_module = code_module,
             nom_module = nom_module,
             responsable = :responsable,
             semestre = semestre,
             annee_academique = annee_academique,
             classe = COALESCE(:classe, classe),
             horaire_principal = COALESCE(:horaire_principal, horaire_principal),
             volume_horaire = COALESCE(:volume_horaire, volume_horaire),
             jours_de_cours = COALESCE(:jours_de_cours, jours_de_cours)
         WHERE id = :module_id"
    );
    $statement->execute([
        "responsable" => $teacherName !== "" ? $teacherName : null,
        "classe" => $className !== null && trim($className) !== "" ? trim($className) : null,
        "horaire_principal" => $schedule !== null && trim($schedule) !== "" ? trim($schedule) : null,
        "volume_horaire" => $weeklyVolume !== null && trim($weeklyVolume) !== "" ? trim($weeklyVolume) : null,
        "jours_de_cours" => $days !== null && trim($days) !== "" ? trim($days) : null,
        "module_id" => $moduleId,
    ]);
}

function build_username_seed(string $firstName, string $lastName, string $email, string $fallbackPrefix): string
{
    $seed = $email !== "" ? strstr($email, "@", true) ?: $email : ($firstName . "." . $lastName);
    $seed = strtolower(trim($seed));
    $seed = preg_replace("/[^a-z0-9]+/", ".", $seed) ?? "";
    $seed = trim($seed, ".");

    return $seed !== "" ? $seed : $fallbackPrefix;
}

function generate_unique_username(PDO $pdo, string $seed): string
{
    $candidate = $seed;
    $index = 1;

    $statement = $pdo->prepare("SELECT COUNT(*) FROM utilisateurs WHERE identifiant = :username");

    while (true) {
        $statement->execute(["username" => $candidate]);
        if ((int) $statement->fetchColumn() === 0) {
            return $candidate;
        }

        $index++;
        $candidate = $seed . $index;
    }
}

function generate_unique_code(PDO $pdo, string $table, string $column, string $prefix): string
{
    $prefix = strtoupper($prefix);
    $statement = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE {$column} = :code");

    do {
        $code = $prefix . "-" . random_int(100000, 999999);
        $statement->execute(["code" => $code]);
    } while ((int) $statement->fetchColumn() > 0);

    return $code;
}

function find_or_create_class(PDO $pdo, string $className, string $levelLabel = "Aucun", string $semester = "S6", string $academicYear = "2025-2026"): int
{
    $className = trim($className);
    if ($className === "") {
        throw new InvalidArgumentException("La classe est obligatoire.");
    }

    $findStatement = $pdo->prepare("SELECT id FROM classes_academiques WHERE nom_classe = :name LIMIT 1");
    $findStatement->execute(["name" => $className]);
    $classId = (int) ($findStatement->fetchColumn() ?: 0);

    if ($classId > 0) {
        return $classId;
    }

    $insertStatement = $pdo->prepare(
        "INSERT INTO classes_academiques (nom_classe, libelle_filiere, semestre, annee_academique)
         VALUES (:name, :level_label, :semester, :academic_year)"
    );
    $insertStatement->execute([
        "name" => $className,
        "level_label" => trim($levelLabel) !== "" ? trim($levelLabel) : "Aucun",
        "semester" => trim($semester) !== "" ? trim($semester) : "S6",
        "academic_year" => trim($academicYear) !== "" ? trim($academicYear) : "2025-2026",
    ]);

    return (int) $pdo->lastInsertId();
}

function create_student_account(PDO $pdo, array $data): array
{
    $firstName = trim((string) ($data["first_name"] ?? ""));
    $lastName = trim((string) ($data["last_name"] ?? ""));
    $email = trim((string) ($data["email"] ?? ""));
    $telephone = trim((string) ($data["telephone"] ?? ""));
    $dateNaissance = trim((string) ($data["date_naissance"] ?? ""));
    $adresse = trim((string) ($data["adresse"] ?? ""));
    $className = trim((string) ($data["class_name"] ?? ""));
    $levelLabel = trim((string) ($data["level_label"] ?? ""));
    $status = normalize_account_status((string) ($data["status"] ?? "actif"));
    $password = "123";
    $statusFr = translate_status_to_french($status);

    if ($firstName === "" || $lastName === "" || $email === "" || $className === "") {
        throw new InvalidArgumentException("Veuillez remplir les champs obligatoires.");
    }

    $studentCode = trim((string) ($data["student_code"] ?? ""));
    if ($studentCode === "") {
        $studentCode = generate_unique_code($pdo, "etudiants", "numero_etudiant", "ETU");
    }

    $classId = find_or_create_class($pdo, $className, $levelLabel !== "" ? $levelLabel : "Aucun");
    $username = generate_unique_username($pdo, build_username_seed($firstName, $lastName, $email, strtolower($studentCode)));

    $pdo->beginTransaction();

    try {
        $userStatement = $pdo->prepare(
            "INSERT INTO utilisateurs (
                identifiant, mot_de_passe_hash, mot_de_passe_visible, role, role_utilisateur,
                prenom, nom, email, statut, statut_compte,
                telephone, date_naissance, adresse
             )
             VALUES (
                :identifiant, :password_hash, :mot_de_passe_visible, 'student', :role_utilisateur,
                :prenom, :nom, :email, :statut, :statut_compte,
                :telephone, :date_naissance, :adresse
             )"
        );
        $userStatement->execute([
            "identifiant" => $username,
            "password_hash" => password_hash($password, PASSWORD_DEFAULT),
            "mot_de_passe_visible" => $password,
            "role_utilisateur" => "etudiant",
            "prenom" => $firstName,
            "nom" => $lastName,
            "email" => $email,
            "statut" => $status,
            "statut_compte" => $statusFr,
            "telephone" => $telephone !== "" ? $telephone : null,
            "date_naissance" => $dateNaissance !== "" ? $dateNaissance : null,
            "adresse" => $adresse !== "" ? $adresse : null,
        ]);

        $userId = (int) $pdo->lastInsertId();

        $studentStatement = $pdo->prepare(
            "INSERT INTO etudiants (
                utilisateur_id, numero_etudiant, classe_id,
                prenom, nom, email, telephone, date_naissance, adresse,
                filiere, classe, identifiant, mot_de_passe_visible, statut_etudiant
             )
             VALUES (
                :user_id, :student_code, :class_id,
                :prenom, :nom, :email, :telephone, :date_naissance, :adresse,
                :filiere, :classe, :identifiant, :mot_de_passe_visible, :statut_etudiant
             )"
        );
        $studentStatement->execute([
            "user_id" => $userId,
            "student_code" => $studentCode,
            "class_id" => $classId,
            "prenom" => $firstName,
            "nom" => $lastName,
            "email" => $email,
            "telephone" => $telephone !== "" ? $telephone : null,
            "date_naissance" => $dateNaissance !== "" ? $dateNaissance : null,
            "adresse" => $adresse !== "" ? $adresse : null,
            "filiere" => $levelLabel !== "" ? $levelLabel : "Aucun",
            "classe" => $className,
            "identifiant" => $username,
            "mot_de_passe_visible" => $password,
            "statut_etudiant" => $statusFr,
        ]);

        $studentId = (int) $pdo->lastInsertId();
        sync_student_snapshot($pdo, $studentId);

        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }

    return [
        "username" => $username,
        "password" => $password,
    ];
}

function create_teacher_account(PDO $pdo, array $data): array
{
    $firstName = trim((string) ($data["first_name"] ?? ""));
    $lastName = trim((string) ($data["last_name"] ?? ""));
    $email = trim((string) ($data["email"] ?? ""));
    $telephone = trim((string) ($data["telephone"] ?? ""));
    $departement = trim((string) ($data["departement"] ?? ""));
    $adresse = trim((string) ($data["adresse"] ?? ""));
    $specialty = trim((string) ($data["specialty"] ?? ""));
    $grade = trim((string) ($data["grade"] ?? ""));
    $status = normalize_account_status((string) ($data["status"] ?? "actif"));
    $password = "123";
    $statusFr = translate_status_to_french($status);

    if ($firstName === "" || $lastName === "" || $email === "") {
        throw new InvalidArgumentException("Veuillez remplir les champs obligatoires.");
    }

    $teacherCode = generate_unique_code($pdo, "enseignants", "code_enseignant", "ENS");
    $username = generate_unique_username($pdo, build_username_seed($firstName, $lastName, $email, strtolower($teacherCode)));

    $pdo->beginTransaction();

    try {
        $userStatement = $pdo->prepare(
            "INSERT INTO utilisateurs (
                identifiant, mot_de_passe_hash, mot_de_passe_visible, role, role_utilisateur,
                prenom, nom, email, statut, statut_compte,
                telephone, adresse
             )
             VALUES (
                :identifiant, :password_hash, :mot_de_passe_visible, 'teacher', :role_utilisateur,
                :prenom, :nom, :email, :statut, :statut_compte,
                :telephone, :adresse
             )"
        );
        $userStatement->execute([
            "identifiant" => $username,
            "password_hash" => password_hash($password, PASSWORD_DEFAULT),
            "mot_de_passe_visible" => $password,
            "role_utilisateur" => "enseignant",
            "prenom" => $firstName,
            "nom" => $lastName,
            "email" => $email,
            "statut" => $status,
            "statut_compte" => $statusFr,
            "telephone" => $telephone !== "" ? $telephone : null,
            "adresse" => $adresse !== "" ? $adresse : null,
        ]);

        $userId = (int) $pdo->lastInsertId();

        $teacherStatement = $pdo->prepare(
            "INSERT INTO enseignants (
                utilisateur_id, code_enseignant, specialite,
                prenom, nom, email, telephone, departement, adresse,
                grade, identifiant, mot_de_passe_visible, statut_enseignant
             )
             VALUES (
                :user_id, :teacher_code, :specialty,
                :prenom, :nom, :email, :telephone, :departement, :adresse,
                :grade, :identifiant, :mot_de_passe_visible, :statut_enseignant
             )"
        );
        $teacherStatement->execute([
            "user_id" => $userId,
            "teacher_code" => $teacherCode,
            "specialty" => $specialty !== "" ? $specialty : null,
            "prenom" => $firstName,
            "nom" => $lastName,
            "email" => $email,
            "telephone" => $telephone !== "" ? $telephone : null,
            "departement" => $departement !== "" ? $departement : null,
            "adresse" => $adresse !== "" ? $adresse : null,
            "grade" => $grade !== "" ? $grade : null,
            "identifiant" => $username,
            "mot_de_passe_visible" => $password,
            "statut_enseignant" => $statusFr,
        ]);

        $teacherId = (int) $pdo->lastInsertId();
        sync_teacher_snapshot($pdo, $teacherId);

        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }

    return [
        "username" => $username,
        "password" => $password,
    ];
}

function create_module_record(PDO $pdo, array $data): void
{
    $moduleName = trim((string) ($data["module_name"] ?? ""));
    $semester = trim((string) ($data["semester"] ?? "S6"));
    $academicYear = trim((string) ($data["academic_year"] ?? "2025-2026"));
    $schedule = trim((string) ($data["schedule"] ?? ""));
    $volumeLabel = trim((string) ($data["weekly_volume"] ?? ""));
    $days = trim((string) ($data["days"] ?? ""));

    if ($moduleName === "") {
        throw new InvalidArgumentException("Le nom du module est obligatoire.");
    }

    $moduleCodeSeed = strtoupper(preg_replace("/[^A-Z0-9]+/", "", iconv("UTF-8", "ASCII//TRANSLIT//IGNORE", $moduleName) ?: $moduleName));
    $moduleCodeSeed = substr($moduleCodeSeed !== "" ? $moduleCodeSeed : "MOD", 0, 10);

    $moduleCode = $moduleCodeSeed;
    $findCodeStatement = $pdo->prepare("SELECT COUNT(*) FROM modules_pedagogiques WHERE code_module = :module_code");
    $index = 1;
    while (true) {
        $findCodeStatement->execute(["module_code" => $moduleCode]);
        if ((int) $findCodeStatement->fetchColumn() === 0) {
            break;
        }
        $index++;
        $moduleCode = $moduleCodeSeed . $index;
    }

    preg_match("/\d+/", $volumeLabel, $matches);
    $totalHours = isset($matches[0]) ? (int) $matches[0] : 0;

    $pdo->beginTransaction();

    try {
        $moduleStatement = $pdo->prepare(
            "INSERT INTO modules_pedagogiques (
                code_module, nom_module, semestre, annee_academique, volume_horaire_total,
                classe, horaire_principal, volume_horaire, jours_de_cours
             )
             VALUES (
                :module_code, :module_name, :semester, :academic_year, :total_hours,
                :classe, :horaire_principal, :volume_horaire, :jours_de_cours
             )"
        );
        $moduleStatement->execute([
            "module_code" => $moduleCode,
            "module_name" => $moduleName,
            "semester" => $semester !== "" ? $semester : "S6",
            "academic_year" => $academicYear !== "" ? $academicYear : "2025-2026",
            "total_hours" => $totalHours,
            // La classe sera choisie au moment de l'affectation du module.
            "classe" => null,
            "horaire_principal" => $schedule !== "" ? $schedule : null,
            "volume_horaire" => $volumeLabel !== "" ? $volumeLabel : null,
            "jours_de_cours" => $days !== "" ? $days : null,
        ]);

        $moduleId = (int) $pdo->lastInsertId();

        sync_module_snapshot(
            $pdo,
            $moduleId,
            null,
            null,
            $schedule !== "" ? $schedule : null,
            $volumeLabel !== "" ? $volumeLabel : null,
            $days !== "" ? $days : null
        );

        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
}

function build_dashboard_notifications(PDO $pdo, array $user): array
{
    $role = (string) ($user["role"] ?? "");
    $userId = (int) ($user["id"] ?? 0);

    return match ($role) {
        "student" => build_student_dashboard_notifications($pdo, $userId),
        "teacher" => build_teacher_dashboard_notifications($pdo, $userId),
        "admin" => build_admin_dashboard_notifications($pdo),
        default => [
            "title" => "Notifications",
            "items" => [],
        ],
    };
}

function build_student_dashboard_notifications(PDO $pdo, int $userId): array
{
    $studentStatement = $pdo->prepare("SELECT id, classe_id FROM etudiants WHERE utilisateur_id = :user_id LIMIT 1");
    $studentStatement->execute(["user_id" => $userId]);
    $student = $studentStatement->fetch() ?: ["id" => 0, "classe_id" => 0];
    $studentId = (int) ($student["id"] ?? 0);
    $classId = (int) ($student["classe_id"] ?? 0);
    $items = [];

    if ($studentId > 0) {
        $gradeStatement = $pdo->prepare(
            "SELECT m.nom_module AS module_name, n.mis_a_jour_le
             FROM notes n
             INNER JOIN modules_pedagogiques m ON m.id = n.module_id
             WHERE n.etudiant_id = :student_id
             ORDER BY n.mis_a_jour_le DESC
             LIMIT 3"
        );
        $gradeStatement->execute(["student_id" => $studentId]);
        foreach ($gradeStatement->fetchAll() as $row) {
            $items[] = [
                "title" => "Notes",
                "meta" => (string) ($row["module_name"] ?? "Module"),
                "text" => "Note ajoutee.",
                "created_at" => (string) ($row["mis_a_jour_le"] ?? ""),
            ];
        }

        $absenceStatement = $pdo->prepare(
            "SELECT m.nom_module AS module_name, aj.statut_validation, COALESCE(aj.cree_le, p.cree_le) AS created_at
             FROM presences p
             INNER JOIN seances_cours sc ON sc.id = p.seance_id
             INNER JOIN modules_pedagogiques m ON m.id = sc.module_id
             LEFT JOIN justificatifs_absence aj ON aj.presence_id = p.id
             WHERE p.etudiant_id = :student_id
               AND p.statut_presence = 'absent'
             ORDER BY COALESCE(aj.cree_le, p.cree_le) DESC
             LIMIT 3"
        );
        $absenceStatement->execute(["student_id" => $studentId]);
        foreach ($absenceStatement->fetchAll() as $row) {
            $status = (string) ($row["statut_validation"] ?? "");
            $text = match ($status) {
                "accepted" => "Justificatif accepte.",
                "rejected" => "Justificatif refuse.",
                "pending" => "Justificatif en attente.",
                default => "Absence enregistree.",
            };
            $items[] = [
                "title" => "Absences",
                "meta" => (string) ($row["module_name"] ?? "Module"),
                "text" => $text,
                "created_at" => (string) ($row["created_at"] ?? ""),
            ];
        }
    }

    if ($classId > 0) {
        $assignmentStatement = $pdo->prepare(
            "SELECT m.nom_module AS module_name, am.affecte_le
             FROM affectations_modules am
             INNER JOIN modules_pedagogiques m ON m.id = am.module_id
             WHERE am.classe_id = :class_id
             ORDER BY am.affecte_le DESC
             LIMIT 2"
        );
        $assignmentStatement->execute(["class_id" => $classId]);
        foreach ($assignmentStatement->fetchAll() as $row) {
            $items[] = [
                "title" => "Modules",
                "meta" => (string) ($row["module_name"] ?? "Module"),
                "text" => "Module ajoute.",
                "created_at" => (string) ($row["affecte_le"] ?? ""),
            ];
        }

        $bulletinStatement = $pdo->prepare(
            "SELECT
                COUNT(DISTINCT am.module_id) AS total_modules,
                COUNT(DISTINCT n.module_id) AS total_notes,
                MAX(n.mis_a_jour_le) AS last_grade_update
             FROM affectations_modules am
             LEFT JOIN notes n
               ON n.module_id = am.module_id
              AND n.etudiant_id = :student_id
             WHERE am.classe_id = :class_id"
        );
        $bulletinStatement->execute([
            "student_id" => $studentId,
            "class_id" => $classId,
        ]);
        $bulletin = $bulletinStatement->fetch() ?: ["total_modules" => 0, "total_notes" => 0, "last_grade_update" => ""];
        if ((int) ($bulletin["total_modules"] ?? 0) > 0 && (int) ($bulletin["total_modules"] ?? 0) === (int) ($bulletin["total_notes"] ?? 0)) {
            $items[] = [
                "title" => "Bulletin",
                "meta" => "Resultats",
                "text" => "Bulletin disponible.",
                "created_at" => (string) ($bulletin["last_grade_update"] ?? ""),
            ];
        }
    }

    return [
        "title" => "Notifications etudiant",
        "items" => normalize_dashboard_notifications($items, "Etudiant"),
    ];
}

function build_teacher_dashboard_notifications(PDO $pdo, int $userId): array
{
    $teacherStatement = $pdo->prepare("SELECT id FROM enseignants WHERE utilisateur_id = :user_id LIMIT 1");
    $teacherStatement->execute(["user_id" => $userId]);
    $teacherId = (int) ($teacherStatement->fetchColumn() ?: 0);
    $items = [];

    if ($teacherId > 0) {
        $pendingStatement = $pdo->prepare(
            "SELECT m.nom_module AS module_name, aj.cree_le
             FROM justificatifs_absence aj
             INNER JOIN presences p ON p.id = aj.presence_id
             INNER JOIN seances_cours sc ON sc.id = p.seance_id
             INNER JOIN modules_pedagogiques m ON m.id = sc.module_id
             WHERE sc.enseignant_id = :teacher_id
               AND aj.statut_validation = 'pending'
             ORDER BY aj.cree_le DESC
             LIMIT 3"
        );
        $pendingStatement->execute(["teacher_id" => $teacherId]);
        foreach ($pendingStatement->fetchAll() as $row) {
            $items[] = [
                "title" => "Justificatifs",
                "meta" => (string) ($row["module_name"] ?? "Module"),
                "text" => "Justificatif recu.",
                "created_at" => (string) ($row["cree_le"] ?? ""),
            ];
        }

        $assignmentStatement = $pdo->prepare(
            "SELECT m.nom_module AS module_name, am.affecte_le
             FROM affectations_modules am
             INNER JOIN modules_pedagogiques m ON m.id = am.module_id
             WHERE am.enseignant_id = :teacher_id
             ORDER BY am.affecte_le DESC
             LIMIT 2"
        );
        $assignmentStatement->execute(["teacher_id" => $teacherId]);
        foreach ($assignmentStatement->fetchAll() as $row) {
            $items[] = [
                "title" => "Modules",
                "meta" => (string) ($row["module_name"] ?? "Module"),
                "text" => "Module affecte.",
                "created_at" => (string) ($row["affecte_le"] ?? ""),
            ];
        }

        $absenceStatement = $pdo->prepare(
            "SELECT m.nom_module AS module_name, p.cree_le
             FROM presences p
             INNER JOIN seances_cours sc ON sc.id = p.seance_id
             INNER JOIN modules_pedagogiques m ON m.id = sc.module_id
             WHERE sc.enseignant_id = :teacher_id
               AND p.statut_presence = 'absent'
             ORDER BY p.cree_le DESC
             LIMIT 2"
        );
        $absenceStatement->execute(["teacher_id" => $teacherId]);
        foreach ($absenceStatement->fetchAll() as $row) {
            $items[] = [
                "title" => "Absences",
                "meta" => (string) ($row["module_name"] ?? "Module"),
                "text" => "Absence ajoutee.",
                "created_at" => (string) ($row["cree_le"] ?? ""),
            ];
        }

        $gradeStatement = $pdo->prepare(
            "SELECT m.nom_module AS module_name, n.mis_a_jour_le
             FROM notes n
             INNER JOIN modules_pedagogiques m ON m.id = n.module_id
             WHERE n.enseignant_id = :teacher_id
             ORDER BY n.mis_a_jour_le DESC
             LIMIT 2"
        );
        $gradeStatement->execute(["teacher_id" => $teacherId]);
        foreach ($gradeStatement->fetchAll() as $row) {
            $items[] = [
                "title" => "Notes",
                "meta" => (string) ($row["module_name"] ?? "Module"),
                "text" => "Note ajoutee.",
                "created_at" => (string) ($row["mis_a_jour_le"] ?? ""),
            ];
        }
    }

    return [
        "title" => "Notifications enseignant",
        "items" => normalize_dashboard_notifications($items, "Enseignant"),
    ];
}

function build_admin_dashboard_notifications(PDO $pdo): array
{
    $items = [];

    foreach ($pdo->query(
        "SELECT CONCAT(u.prenom, ' ', u.nom) AS full_name, s.cree_le
         FROM etudiants s
         INNER JOIN utilisateurs u ON u.id = s.utilisateur_id
         ORDER BY s.cree_le DESC
         LIMIT 2"
    )->fetchAll() as $row) {
        $items[] = [
            "title" => "Etudiants",
            "meta" => (string) ($row["full_name"] ?? "Etudiant"),
            "text" => "Nouvel etudiant.",
            "created_at" => (string) ($row["cree_le"] ?? ""),
        ];
    }

    foreach ($pdo->query(
        "SELECT CONCAT(u.prenom, ' ', u.nom) AS full_name, t.cree_le
         FROM enseignants t
         INNER JOIN utilisateurs u ON u.id = t.utilisateur_id
         ORDER BY t.cree_le DESC
         LIMIT 2"
    )->fetchAll() as $row) {
        $items[] = [
            "title" => "Enseignants",
            "meta" => (string) ($row["full_name"] ?? "Enseignant"),
            "text" => "Nouvel enseignant.",
            "created_at" => (string) ($row["cree_le"] ?? ""),
        ];
    }

    foreach ($pdo->query(
        "SELECT nom_module AS module_name, cree_le
         FROM modules_pedagogiques
         ORDER BY cree_le DESC
         LIMIT 2"
    )->fetchAll() as $row) {
        $items[] = [
            "title" => "Modules",
            "meta" => (string) ($row["module_name"] ?? "Module"),
            "text" => "Module ajoute.",
            "created_at" => (string) ($row["cree_le"] ?? ""),
        ];
    }

    foreach ($pdo->query(
        "SELECT m.nom_module AS module_name, aj.cree_le
         FROM justificatifs_absence aj
         INNER JOIN presences p ON p.id = aj.presence_id
         INNER JOIN seances_cours sc ON sc.id = p.seance_id
         INNER JOIN modules_pedagogiques m ON m.id = sc.module_id
         WHERE aj.statut_validation = 'pending'
         ORDER BY aj.cree_le DESC
         LIMIT 2"
    )->fetchAll() as $row) {
        $items[] = [
            "title" => "Justificatifs",
            "meta" => (string) ($row["module_name"] ?? "Module"),
            "text" => "Justificatif a verifier.",
            "created_at" => (string) ($row["cree_le"] ?? ""),
        ];
    }

    foreach ($pdo->query(
        "SELECT m.nom_module AS module_name, p.cree_le
         FROM presences p
         INNER JOIN seances_cours sc ON sc.id = p.seance_id
         INNER JOIN modules_pedagogiques m ON m.id = sc.module_id
         WHERE p.statut_presence = 'absent'
         ORDER BY p.cree_le DESC
         LIMIT 2"
    )->fetchAll() as $row) {
        $items[] = [
            "title" => "Absences",
            "meta" => (string) ($row["module_name"] ?? "Module"),
            "text" => "Absence signalee.",
            "created_at" => (string) ($row["cree_le"] ?? ""),
        ];
    }

    return [
        "title" => "Notifications admin",
        "items" => normalize_dashboard_notifications($items, "Admin"),
    ];
}

function normalize_dashboard_notifications(array $items, string $roleLabel): array
{
    // On garde les notifications les plus recentes et on nettoie la sortie
    // pour que le front recoive toujours un format simple et stable.
    usort(
        $items,
        static fn(array $left, array $right): int => strcmp((string) ($right["created_at"] ?? ""), (string) ($left["created_at"] ?? ""))
    );

    $items = array_slice($items, 0, 6);
    $normalized = [];
    foreach ($items as $item) {
        $normalized[] = [
            "title" => (string) ($item["title"] ?? "Notification"),
            "meta" => (string) ($item["meta"] ?? $roleLabel),
            "text" => (string) ($item["text"] ?? "Mise a jour."),
        ];
    }

    if (!$normalized) {
        $normalized[] = [
            "title" => $roleLabel,
            "meta" => $roleLabel,
            "text" => "Aucune nouveaute.",
        ];
    }

    return $normalized;
}
