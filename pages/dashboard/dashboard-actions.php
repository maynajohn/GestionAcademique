<?php
declare(strict_types=1);

require_once __DIR__ . "/../../app/bootstrap.php";

header("Content-Type: application/json; charset=UTF-8");

function respond_json(bool $ok, string $message, int $status = 200, array $extra = []): void
{
    http_response_code($status);
    echo json_encode(array_merge([
        "ok" => $ok,
        "message" => $message,
    ], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

function parse_decimal_or_null(mixed $value): ?float
{
    $stringValue = trim((string) $value);
    if ($stringValue === "") {
        return null;
    }

    return round((float) str_replace(",", ".", $stringValue), 2);
}

function current_teacher_id_or_fail(): int
{
    $statement = db()->prepare("SELECT id FROM enseignants WHERE utilisateur_id = :user_id LIMIT 1");
    $statement->execute(["user_id" => (int) (current_user()["id"] ?? 0)]);
    $teacherId = (int) ($statement->fetchColumn() ?: 0);

    if ($teacherId <= 0) {
        respond_json(false, "Enseignant introuvable.", 403);
    }

    return $teacherId;
}

if (($_SERVER["REQUEST_METHOD"] ?? "GET") !== "POST") {
    respond_json(false, "Requete invalide.", 405);
}

$action = trim((string) ($_POST["action"] ?? ""));
$pdo = db();

try {
    switch ($action) {
        case "update_teacher":
            require_role("admin");
            $teacherId = (int) ($_POST["teacher_id"] ?? 0);
            $firstName = trim((string) ($_POST["first_name"] ?? ""));
            $lastName = trim((string) ($_POST["last_name"] ?? ""));
            $email = trim((string) ($_POST["email"] ?? ""));
            $specialty = trim((string) ($_POST["specialty"] ?? ""));
            $status = normalize_account_status((string) ($_POST["status"] ?? "actif"));

            if ($teacherId <= 0 || $firstName === "" || $lastName === "" || $email === "") {
                respond_json(false, "Informations enseignant incomplètes.", 422);
            }

            $statement = $pdo->prepare(
                "UPDATE utilisateurs u
                 INNER JOIN enseignants t ON t.utilisateur_id = u.id
                 SET u.prenom = :first_name,
                     u.nom = :last_name,
                     u.email = :email,
                     u.statut = :status,
                     u.statut_compte = CASE WHEN :status = 'active' THEN 'actif' ELSE 'inactif' END,
                     t.specialite = :specialty
                 WHERE t.id = :teacher_id"
            );
            $statement->execute([
                "first_name" => $firstName,
                "last_name" => $lastName,
                "email" => $email,
                "status" => $status,
                "specialty" => $specialty !== "" ? $specialty : null,
                "teacher_id" => $teacherId,
            ]);
            sync_teacher_snapshot($pdo, $teacherId);

            set_flash("success", "Enseignant modifie avec succes.");
            respond_json(true, "Enseignant modifie avec succes.");

        case "assign_teacher_module":
            require_role("admin");
            $teacherId = (int) ($_POST["teacher_id"] ?? 0);
            $moduleId = (int) ($_POST["module_id"] ?? 0);
            $classId = (int) ($_POST["class_id"] ?? 0);

            if ($teacherId <= 0 || $moduleId <= 0 || $classId <= 0) {
                respond_json(false, "Selectionnez un module et une classe.", 422);
            }

            $statement = $pdo->prepare(
                "INSERT INTO affectations_modules (enseignant_id, module_id, classe_id)
                 VALUES (:teacher_id, :module_id, :class_id)
                 ON DUPLICATE KEY UPDATE affecte_le = CURRENT_TIMESTAMP"
            );
            $statement->execute([
                "teacher_id" => $teacherId,
                "module_id" => $moduleId,
                "class_id" => $classId,
            ]);
            $classStatement = $pdo->prepare("SELECT nom_classe FROM classes_academiques WHERE id = :class_id LIMIT 1");
            $classStatement->execute(["class_id" => $classId]);
            $className = (string) ($classStatement->fetchColumn() ?: "");
            sync_module_snapshot($pdo, $moduleId, $teacherId, $className !== "" ? $className : null);

            set_flash("success", "Module affecte avec succes.");
            respond_json(true, "Module affecte avec succes.");

        case "update_student_admin":
            require_role("admin");
            $studentId = (int) ($_POST["student_id"] ?? 0);
            $firstName = trim((string) ($_POST["first_name"] ?? ""));
            $lastName = trim((string) ($_POST["last_name"] ?? ""));
            $email = trim((string) ($_POST["email"] ?? ""));
            $className = trim((string) ($_POST["class_name"] ?? ""));
            $levelLabel = trim((string) ($_POST["level_label"] ?? ""));

            if ($studentId <= 0 || $firstName === "" || $lastName === "" || $email === "" || $className === "") {
                respond_json(false, "Informations etudiant incomplètes.", 422);
            }

            $findStudent = $pdo->prepare("SELECT classe_id, utilisateur_id FROM etudiants WHERE id = :student_id LIMIT 1");
            $findStudent->execute(["student_id" => $studentId]);
            $student = $findStudent->fetch();
            if (!$student) {
                respond_json(false, "Etudiant introuvable.", 404);
            }

            $semesterStatement = $pdo->prepare("SELECT semestre, annee_academique FROM classes_academiques WHERE id = :class_id LIMIT 1");
            $semesterStatement->execute(["class_id" => (int) ($student["classe_id"] ?? 0)]);
            $currentClass = $semesterStatement->fetch() ?: ["semestre" => "S6", "annee_academique" => "2025-2026"];

            $classId = find_or_create_class(
                $pdo,
                $className,
                $levelLabel !== "" ? $levelLabel : "Aucun",
                (string) ($currentClass["semestre"] ?? "S6"),
                (string) ($currentClass["annee_academique"] ?? "2025-2026")
            );

            $pdo->beginTransaction();
            $userStatement = $pdo->prepare(
                "UPDATE utilisateurs
                 SET prenom = :first_name,
                     nom = :last_name,
                     email = :email
                 WHERE id = :user_id"
            );
            $userStatement->execute([
                "first_name" => $firstName,
                "last_name" => $lastName,
                "email" => $email,
                "user_id" => (int) $student["utilisateur_id"],
            ]);

            $studentStatement = $pdo->prepare(
                "UPDATE etudiants
                 SET classe_id = :class_id
                 WHERE id = :student_id"
            );
            $studentStatement->execute([
                "class_id" => $classId,
                "student_id" => $studentId,
            ]);
            sync_student_snapshot($pdo, $studentId);
            $pdo->commit();

            set_flash("success", "Etudiant modifie avec succes.");
            respond_json(true, "Etudiant modifie avec succes.");

        case "update_student_teacher":
            require_role("teacher");
            $teacherId = current_teacher_id_or_fail();
            $studentId = (int) ($_POST["student_id"] ?? 0);
            $moduleId = (int) ($_POST["module_id"] ?? 0);
            $firstName = trim((string) ($_POST["first_name"] ?? ""));
            $lastName = trim((string) ($_POST["last_name"] ?? ""));
            $email = trim((string) ($_POST["email"] ?? ""));
            $ccGrade = parse_decimal_or_null($_POST["cc_grade"] ?? null);
            $examGrade = parse_decimal_or_null($_POST["exam_grade"] ?? null);

            if ($studentId <= 0 || $moduleId <= 0 || $firstName === "" || $lastName === "" || $email === "") {
                respond_json(false, "Informations etudiant incomplètes.", 422);
            }

            $allowedStatement = $pdo->prepare(
                "SELECT COUNT(*)
                 FROM affectations_modules tm
                 INNER JOIN etudiants s ON s.classe_id = tm.classe_id
                 WHERE tm.enseignant_id = :teacher_id
                   AND tm.module_id = :module_id
                   AND s.id = :student_id"
            );
            $allowedStatement->execute([
                "teacher_id" => $teacherId,
                "module_id" => $moduleId,
                "student_id" => $studentId,
            ]);
            if ((int) $allowedStatement->fetchColumn() === 0) {
                respond_json(false, "Vous ne pouvez pas modifier cet etudiant.", 403);
            }

            $studentStatement = $pdo->prepare("SELECT utilisateur_id FROM etudiants WHERE id = :student_id LIMIT 1");
            $studentStatement->execute(["student_id" => $studentId]);
            $userId = (int) ($studentStatement->fetchColumn() ?: 0);
            if ($userId <= 0) {
                respond_json(false, "Etudiant introuvable.", 404);
            }

            $averageGrade = null;
            if ($ccGrade !== null && $examGrade !== null) {
                $averageGrade = round(($ccGrade + $examGrade) / 2, 2);
            } elseif ($ccGrade !== null) {
                $averageGrade = $ccGrade;
            } elseif ($examGrade !== null) {
                $averageGrade = $examGrade;
            }

            $pdo->beginTransaction();
            $userStatement = $pdo->prepare(
                "UPDATE utilisateurs
                 SET prenom = :first_name,
                     nom = :last_name,
                     email = :email
                 WHERE id = :user_id"
            );
            $userStatement->execute([
                "first_name" => $firstName,
                "last_name" => $lastName,
                "email" => $email,
                "user_id" => $userId,
            ]);

            $gradeStatement = $pdo->prepare(
                "INSERT INTO notes (etudiant_id, module_id, enseignant_id, note_cc, note_examen, moyenne)
                 VALUES (:student_id, :module_id, :teacher_id, :cc_grade, :exam_grade, :average_grade)
                 ON DUPLICATE KEY UPDATE
                   enseignant_id = VALUES(enseignant_id),
                   note_cc = VALUES(note_cc),
                   note_examen = VALUES(note_examen),
                   moyenne = VALUES(moyenne)"
            );
            $gradeStatement->execute([
                "student_id" => $studentId,
                "module_id" => $moduleId,
                "teacher_id" => $teacherId,
                "cc_grade" => $ccGrade,
                "exam_grade" => $examGrade,
                "average_grade" => $averageGrade,
            ]);
            sync_student_snapshot($pdo, $studentId);
            $pdo->commit();

            set_flash("success", "Etudiant modifie avec succes.");
            respond_json(true, "Etudiant modifie avec succes.");

        case "update_module":
            require_role("admin");
            $moduleId = (int) ($_POST["module_id"] ?? 0);
            $teacherModuleId = (int) ($_POST["teacher_module_id"] ?? 0);
            $moduleName = trim((string) ($_POST["module_name"] ?? ""));
            $semester = trim((string) ($_POST["semester"] ?? ""));
            $academicYear = trim((string) ($_POST["academic_year"] ?? ""));
            $teacherId = array_key_exists("teacher_id", $_POST) ? (int) ($_POST["teacher_id"] ?? 0) : null;
            $classId = array_key_exists("class_id", $_POST) ? (int) ($_POST["class_id"] ?? 0) : null;

            if ($moduleId <= 0 || $moduleName === "" || $semester === "" || $academicYear === "") {
                respond_json(false, "Informations module incomplètes.", 422);
            }
            if ($teacherModuleId > 0 && $teacherId !== null && $classId !== null && ($teacherId <= 0 || $classId <= 0)) {
                respond_json(false, "Choisissez le responsable et la classe du module.", 422);
            }

            $pdo->beginTransaction();
            $moduleStatement = $pdo->prepare(
                "UPDATE modules_pedagogiques
                 SET nom_module = :module_name,
                     semestre = :semester,
                     annee_academique = :academic_year
                 WHERE id = :module_id"
            );
            $moduleStatement->execute([
                "module_name" => $moduleName,
                "semester" => $semester,
                "academic_year" => $academicYear,
                "module_id" => $moduleId,
            ]);

            if ($teacherModuleId > 0 && $teacherId !== null && $classId !== null) {
                $assignmentStatement = $pdo->prepare(
                    "UPDATE affectations_modules
                     SET enseignant_id = :teacher_id,
                         classe_id = :class_id
                     WHERE id = :teacher_module_id"
                );
                $assignmentStatement->execute([
                    "teacher_id" => $teacherId,
                    "class_id" => $classId,
                    "teacher_module_id" => $teacherModuleId,
                ]);
            } elseif (($teacherId ?? 0) > 0 && ($classId ?? 0) > 0) {
                $assignmentStatement = $pdo->prepare(
                    "INSERT INTO affectations_modules (enseignant_id, module_id, classe_id)
                     VALUES (:teacher_id, :module_id, :class_id)
                     ON DUPLICATE KEY UPDATE affecte_le = CURRENT_TIMESTAMP"
                );
                $assignmentStatement->execute([
                    "teacher_id" => $teacherId,
                    "module_id" => $moduleId,
                    "class_id" => $classId,
                ]);
            }
            // On conserve l'affectation actuelle si l'edition ne modifie
            // que les informations propres au module.
            $effectiveTeacherId = null;
            $className = null;
            if ($teacherModuleId > 0) {
                $assignmentLookup = $pdo->prepare(
                    "SELECT enseignant_id, classe_id
                     FROM affectations_modules
                     WHERE id = :teacher_module_id
                     LIMIT 1"
                );
                $assignmentLookup->execute(["teacher_module_id" => $teacherModuleId]);
                $assignmentRow = $assignmentLookup->fetch() ?: null;
                $effectiveTeacherId = $assignmentRow ? (int) ($assignmentRow["enseignant_id"] ?? 0) : null;
                $classId = $assignmentRow ? (int) ($assignmentRow["classe_id"] ?? 0) : $classId;
            } elseif (($teacherId ?? 0) > 0) {
                $effectiveTeacherId = $teacherId;
            }
            if (($classId ?? 0) > 0) {
                $classStatement = $pdo->prepare("SELECT nom_classe FROM classes_academiques WHERE id = :class_id LIMIT 1");
                $classStatement->execute(["class_id" => $classId]);
                $className = (string) ($classStatement->fetchColumn() ?: "");
            }
            sync_module_snapshot($pdo, $moduleId, ($effectiveTeacherId ?? 0) > 0 ? $effectiveTeacherId : null, $className !== "" ? $className : null);
            $pdo->commit();

            set_flash("success", "Module modifie avec succes.");
            respond_json(true, "Module modifie avec succes.");

        case "delete_teacher":
            require_role("admin");
            $teacherId = (int) ($_POST["teacher_id"] ?? 0);
            if ($teacherId <= 0) {
                respond_json(false, "Enseignant introuvable.", 422);
            }
            $lookup = $pdo->prepare("SELECT utilisateur_id FROM enseignants WHERE id = :teacher_id LIMIT 1");
            $lookup->execute(["teacher_id" => $teacherId]);
            $userId = (int) ($lookup->fetchColumn() ?: 0);
            if ($userId <= 0) {
                respond_json(false, "Enseignant introuvable.", 404);
            }
            $statement = $pdo->prepare("DELETE FROM utilisateurs WHERE id = :user_id");
            $statement->execute(["user_id" => $userId]);
            set_flash("delete", "Enseignant supprime avec succes.");
            respond_json(true, "Enseignant supprime avec succes.");

        case "delete_student_admin":
            require_role("admin");
            $studentId = (int) ($_POST["student_id"] ?? 0);
            if ($studentId <= 0) {
                respond_json(false, "Etudiant introuvable.", 422);
            }
            $lookup = $pdo->prepare("SELECT utilisateur_id FROM etudiants WHERE id = :student_id LIMIT 1");
            $lookup->execute(["student_id" => $studentId]);
            $userId = (int) ($lookup->fetchColumn() ?: 0);
            if ($userId <= 0) {
                respond_json(false, "Etudiant introuvable.", 404);
            }
            $statement = $pdo->prepare("DELETE FROM utilisateurs WHERE id = :user_id");
            $statement->execute(["user_id" => $userId]);
            set_flash("delete", "Etudiant supprime avec succes.");
            respond_json(true, "Etudiant supprime avec succes.");

        case "delete_student_teacher":
            require_role("teacher");
            $studentId = (int) ($_POST["student_id"] ?? 0);
            if ($studentId <= 0) {
                respond_json(false, "Etudiant introuvable.", 422);
            }
            $lookup = $pdo->prepare("SELECT utilisateur_id FROM etudiants WHERE id = :student_id LIMIT 1");
            $lookup->execute(["student_id" => $studentId]);
            $userId = (int) ($lookup->fetchColumn() ?: 0);
            if ($userId <= 0) {
                respond_json(false, "Etudiant introuvable.", 404);
            }
            $statement = $pdo->prepare("DELETE FROM utilisateurs WHERE id = :user_id");
            $statement->execute(["user_id" => $userId]);
            set_flash("delete", "Etudiant supprime avec succes.");
            respond_json(true, "Etudiant supprime avec succes.");

        case "delete_module":
            require_role("admin");
            $moduleId = (int) ($_POST["module_id"] ?? 0);
            $teacherModuleId = (int) ($_POST["teacher_module_id"] ?? 0);
            if ($moduleId <= 0 && $teacherModuleId <= 0) {
                respond_json(false, "Module introuvable.", 422);
            }
            if ($teacherModuleId > 0) {
                $statement = $pdo->prepare("DELETE FROM affectations_modules WHERE id = :teacher_module_id");
                $statement->execute(["teacher_module_id" => $teacherModuleId]);
            } else {
                $statement = $pdo->prepare("DELETE FROM modules_pedagogiques WHERE id = :module_id");
                $statement->execute(["module_id" => $moduleId]);
            }
            set_flash("delete", "Module supprime avec succes.");
            respond_json(true, "Module supprime avec succes.");

        default:
            respond_json(false, "Action inconnue.", 400);
    }
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    respond_json(false, friendly_save_error($exception, "Impossible d'enregistrer la modification."), 500);
}
