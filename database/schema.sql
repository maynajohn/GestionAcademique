DROP DATABASE IF EXISTS gestion_academique;

CREATE DATABASE gestion_academique
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE gestion_academique;

CREATE TABLE utilisateurs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  identifiant VARCHAR(50) NOT NULL UNIQUE,
  mot_de_passe_hash VARCHAR(255) NOT NULL,
  mot_de_passe_visible VARCHAR(255) DEFAULT NULL,
  role ENUM('admin', 'teacher', 'student') NOT NULL,
  role_utilisateur VARCHAR(50) DEFAULT NULL,
  prenom VARCHAR(100) NOT NULL,
  nom VARCHAR(100) NOT NULL,
  email VARCHAR(150) DEFAULT NULL UNIQUE,
  statut ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  statut_compte VARCHAR(50) DEFAULT NULL,
  telephone VARCHAR(30) DEFAULT NULL,
  date_naissance DATE DEFAULT NULL,
  adresse VARCHAR(255) DEFAULT NULL,
  cree_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  mis_a_jour_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE administrateurs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id INT UNSIGNED NOT NULL UNIQUE,
  code_admin VARCHAR(50) DEFAULT NULL,
  prenom VARCHAR(100) DEFAULT NULL,
  nom VARCHAR(100) DEFAULT NULL,
  email VARCHAR(150) DEFAULT NULL,
  identifiant VARCHAR(50) DEFAULT NULL,
  mot_de_passe_visible VARCHAR(255) DEFAULT NULL,
  telephone VARCHAR(30) DEFAULT NULL,
  adresse VARCHAR(255) DEFAULT NULL,
  statut_admin VARCHAR(50) DEFAULT NULL,
  cree_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

CREATE TABLE classes_academiques (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom_classe VARCHAR(100) NOT NULL,
  libelle_filiere VARCHAR(50) NOT NULL,
  semestre VARCHAR(20) NOT NULL,
  annee_academique VARCHAR(20) NOT NULL DEFAULT '2025-2026',
  cree_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE enseignants (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id INT UNSIGNED NOT NULL UNIQUE,
  code_enseignant VARCHAR(50) NOT NULL UNIQUE,
  specialite VARCHAR(150) DEFAULT NULL,
  departement VARCHAR(150) DEFAULT NULL,
  grade VARCHAR(100) DEFAULT NULL,
  prenom VARCHAR(100) DEFAULT NULL,
  nom VARCHAR(100) DEFAULT NULL,
  email VARCHAR(150) DEFAULT NULL,
  telephone VARCHAR(30) DEFAULT NULL,
  adresse VARCHAR(255) DEFAULT NULL,
  identifiant VARCHAR(50) DEFAULT NULL,
  mot_de_passe_visible VARCHAR(255) DEFAULT NULL,
  statut_enseignant VARCHAR(50) DEFAULT NULL,
  cree_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

CREATE TABLE etudiants (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id INT UNSIGNED NOT NULL UNIQUE,
  numero_etudiant VARCHAR(50) NOT NULL UNIQUE,
  classe_id INT UNSIGNED DEFAULT NULL,
  filiere VARCHAR(100) DEFAULT NULL,
  prenom VARCHAR(100) DEFAULT NULL,
  nom VARCHAR(100) DEFAULT NULL,
  email VARCHAR(150) DEFAULT NULL,
  telephone VARCHAR(30) DEFAULT NULL,
  date_naissance DATE DEFAULT NULL,
  adresse VARCHAR(255) DEFAULT NULL,
  classe VARCHAR(100) DEFAULT NULL,
  identifiant VARCHAR(50) DEFAULT NULL,
  mot_de_passe_visible VARCHAR(255) DEFAULT NULL,
  statut_etudiant VARCHAR(50) DEFAULT NULL,
  cree_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
  FOREIGN KEY (classe_id) REFERENCES classes_academiques(id) ON DELETE SET NULL
);

CREATE TABLE modules_pedagogiques (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code_module VARCHAR(50) NOT NULL UNIQUE,
  nom_module VARCHAR(150) NOT NULL,
  semestre VARCHAR(20) NOT NULL,
  annee_academique VARCHAR(20) NOT NULL DEFAULT '2025-2026',
  volume_horaire_total INT UNSIGNED NOT NULL DEFAULT 0,
  responsable VARCHAR(150) DEFAULT NULL,
  classe VARCHAR(100) DEFAULT NULL,
  horaire_principal VARCHAR(100) DEFAULT NULL,
  volume_horaire VARCHAR(100) DEFAULT NULL,
  jours_de_cours VARCHAR(255) DEFAULT NULL,
  cree_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE affectations_modules (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  enseignant_id INT UNSIGNED NOT NULL,
  module_id INT UNSIGNED NOT NULL,
  classe_id INT UNSIGNED NOT NULL,
  affecte_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_affectation_enseignant_module_classe (enseignant_id, module_id, classe_id),
  FOREIGN KEY (enseignant_id) REFERENCES enseignants(id) ON DELETE CASCADE,
  FOREIGN KEY (module_id) REFERENCES modules_pedagogiques(id) ON DELETE CASCADE,
  FOREIGN KEY (classe_id) REFERENCES classes_academiques(id) ON DELETE CASCADE
);

CREATE TABLE seances_cours (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  module_id INT UNSIGNED NOT NULL,
  enseignant_id INT UNSIGNED NOT NULL,
  classe_id INT UNSIGNED NOT NULL,
  date_seance DATE NOT NULL,
  heure_debut TIME NOT NULL,
  heure_fin TIME DEFAULT NULL,
  cree_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (module_id) REFERENCES modules_pedagogiques(id) ON DELETE CASCADE,
  FOREIGN KEY (enseignant_id) REFERENCES enseignants(id) ON DELETE CASCADE,
  FOREIGN KEY (classe_id) REFERENCES classes_academiques(id) ON DELETE CASCADE
);

CREATE TABLE presences (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  seance_id INT UNSIGNED NOT NULL,
  etudiant_id INT UNSIGNED NOT NULL,
  statut_presence ENUM('present', 'absent') NOT NULL DEFAULT 'present',
  cree_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_presence_seance_etudiant (seance_id, etudiant_id),
  FOREIGN KEY (seance_id) REFERENCES seances_cours(id) ON DELETE CASCADE,
  FOREIGN KEY (etudiant_id) REFERENCES etudiants(id) ON DELETE CASCADE
);

CREATE TABLE justificatifs_absence (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  presence_id INT UNSIGNED NOT NULL UNIQUE,
  fichier_justificatif VARCHAR(255) DEFAULT NULL,
  description TEXT DEFAULT NULL,
  statut_validation ENUM('pending', 'accepted', 'rejected') NOT NULL DEFAULT 'pending',
  utilisateur_validateur_id INT UNSIGNED DEFAULT NULL,
  valide_le TIMESTAMP NULL DEFAULT NULL,
  cree_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (presence_id) REFERENCES presences(id) ON DELETE CASCADE,
  FOREIGN KEY (utilisateur_validateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

CREATE TABLE notes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  etudiant_id INT UNSIGNED NOT NULL,
  module_id INT UNSIGNED NOT NULL,
  enseignant_id INT UNSIGNED NOT NULL,
  note_cc DECIMAL(5,2) DEFAULT NULL,
  note_examen DECIMAL(5,2) DEFAULT NULL,
  moyenne DECIMAL(5,2) DEFAULT NULL,
  cree_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  mis_a_jour_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_note_etudiant_module (etudiant_id, module_id),
  FOREIGN KEY (etudiant_id) REFERENCES etudiants(id) ON DELETE CASCADE,
  FOREIGN KEY (module_id) REFERENCES modules_pedagogiques(id) ON DELETE CASCADE,
  FOREIGN KEY (enseignant_id) REFERENCES enseignants(id) ON DELETE CASCADE
);

INSERT INTO utilisateurs (
  identifiant,
  mot_de_passe_hash,
  mot_de_passe_visible,
  role,
  role_utilisateur,
  prenom,
  nom,
  email,
  statut,
  statut_compte
) VALUES (
  'admin',
  '$2y$10$ZdYrYlqQncI.gMDoWAaiNOU/ZwhjChhKkJqxrzjnKOaijV8Xqzfgy',
  '123',
  'admin',
  'admin',
  'Super',
  'Admin',
  'admin@novasphere.local',
  'active',
  'actif'
);

INSERT INTO administrateurs (
  utilisateur_id,
  code_admin,
  prenom,
  nom,
  email,
  identifiant,
  mot_de_passe_visible,
  statut_admin
)
SELECT
  id,
  CONCAT('ADM-', id),
  prenom,
  nom,
  email,
  identifiant,
  mot_de_passe_visible,
  statut_compte
FROM utilisateurs
WHERE identifiant = 'admin';

INSERT INTO classes_academiques (nom_classe, libelle_filiere, semestre, annee_academique) VALUES
('1A licence', 'Licence', 'S1', '2025-2026'),
('2A licence', 'Licence', 'S3', '2025-2026'),
('3A licence', 'Licence', 'S5', '2025-2026'),
('1A master', 'Master', 'S1', '2025-2026'),
('2A master', 'Master', 'S3', '2025-2026'),
('Doctorat', 'Doctorat', 'S1', '2025-2026'),
('1A CP', 'Classe preparatoire', 'S1', '2025-2026'),
('2A CP', 'Classe preparatoire', 'S3', '2025-2026'),
('1A CI', 'Cycle ingenieur', 'S1', '2025-2026'),
('2A CI', 'Cycle ingenieur', 'S3', '2025-2026'),
('3A CI', 'Cycle ingenieur', 'S5', '2025-2026');

INSERT INTO utilisateurs (
  identifiant, mot_de_passe_hash, mot_de_passe_visible, role, role_utilisateur,
  prenom, nom, email, statut, statut_compte, telephone, adresse
) VALUES
('ousmane.diallo', '$2y$10$ZdYrYlqQncI.gMDoWAaiNOU/ZwhjChhKkJqxrzjnKOaijV8Xqzfgy', 'diallo123', 'teacher', 'enseignant', 'Ousmane', 'Diallo', 'ousmane.diallo@novasphere.test', 'active', 'actif', '0612457801', '45 boulevard Hassan II, Casablanca'),
('fatou.ndiaye', '$2y$10$ZdYrYlqQncI.gMDoWAaiNOU/ZwhjChhKkJqxrzjnKOaijV8Xqzfgy', 'ndiaye123', 'teacher', 'enseignant', 'Fatou', 'Ndiaye', 'fatou.ndiaye@novasphere.test', 'active', 'actif', '0621457802', '12 avenue Mohammed V, Rabat'),
('samira.elamrani', '$2y$10$ZdYrYlqQncI.gMDoWAaiNOU/ZwhjChhKkJqxrzjnKOaijV8Xqzfgy', 'samira123', 'teacher', 'enseignant', 'Samira', 'El Amrani', 'samira.elamrani@novasphere.test', 'active', 'actif', '0631457803', '8 rue Taddart, Agadir'),
('amine.bennani', '$2y$10$ZdYrYlqQncI.gMDoWAaiNOU/ZwhjChhKkJqxrzjnKOaijV8Xqzfgy', 'amine123', 'student', 'etudiant', 'Amine', 'Bennani', 'amine.bennani@novasphere.test', 'active', 'actif', '0641457804', '17 rue des Orangers, Casablanca'),
('fatima.zahra', '$2y$10$ZdYrYlqQncI.gMDoWAaiNOU/ZwhjChhKkJqxrzjnKOaijV8Xqzfgy', 'fatima123', 'student', 'etudiant', 'Fatima Zahra', 'Alaoui', 'fatima.alaoui@novasphere.test', 'active', 'actif', '0651457805', '23 lotissement Ennakhil, Rabat'),
('yassine.tazi', '$2y$10$ZdYrYlqQncI.gMDoWAaiNOU/ZwhjChhKkJqxrzjnKOaijV8Xqzfgy', 'yassine123', 'student', 'etudiant', 'Yassine', 'Tazi', 'yassine.tazi@novasphere.test', 'active', 'actif', '0661457806', '31 avenue des FAR, Fes'),
('khadija.elidrissi', '$2y$10$ZdYrYlqQncI.gMDoWAaiNOU/ZwhjChhKkJqxrzjnKOaijV8Xqzfgy', 'khadija123', 'student', 'etudiant', 'Khadija', 'El Idrissi', 'khadija.idrissi@novasphere.test', 'active', 'actif', '0671457807', '5 residence Al Atlas, Marrakech'),
('moussa.kone', '$2y$10$ZdYrYlqQncI.gMDoWAaiNOU/ZwhjChhKkJqxrzjnKOaijV8Xqzfgy', 'moussa123', 'student', 'etudiant', 'Moussa', 'Kone', 'moussa.kone@novasphere.test', 'active', 'actif', '0681457808', '14 cite universitaire, Casablanca');

INSERT INTO enseignants (
  utilisateur_id, code_enseignant, specialite, departement, grade, prenom, nom, email, telephone, adresse,
  identifiant, mot_de_passe_visible, statut_enseignant
)
SELECT id, 'ENS-100001', 'Developpement web', 'Informatique', 'Maitre de conferences', prenom, nom, email, telephone, adresse, identifiant, mot_de_passe_visible, 'actif'
FROM utilisateurs WHERE identifiant = 'ousmane.diallo';

INSERT INTO enseignants (
  utilisateur_id, code_enseignant, specialite, departement, grade, prenom, nom, email, telephone, adresse,
  identifiant, mot_de_passe_visible, statut_enseignant
)
SELECT id, 'ENS-100002', 'Bases de donnees', 'Informatique', 'Professeure', prenom, nom, email, telephone, adresse, identifiant, mot_de_passe_visible, 'actif'
FROM utilisateurs WHERE identifiant = 'fatou.ndiaye';

INSERT INTO enseignants (
  utilisateur_id, code_enseignant, specialite, departement, grade, prenom, nom, email, telephone, adresse,
  identifiant, mot_de_passe_visible, statut_enseignant
)
SELECT id, 'ENS-100003', 'Reseaux', 'Informatique', 'Maitre assistante', prenom, nom, email, telephone, adresse, identifiant, mot_de_passe_visible, 'actif'
FROM utilisateurs WHERE identifiant = 'samira.elamrani';

INSERT INTO etudiants (
  utilisateur_id, numero_etudiant, classe_id, filiere, prenom, nom, email, telephone, date_naissance, adresse,
  classe, identifiant, mot_de_passe_visible, statut_etudiant
)
SELECT u.id, 'ETU-2025001', c.id, c.libelle_filiere, u.prenom, u.nom, u.email, u.telephone, '2004-03-14', u.adresse, c.nom_classe, u.identifiant, u.mot_de_passe_visible, 'actif'
FROM utilisateurs u CROSS JOIN classes_academiques c
WHERE u.identifiant = 'amine.bennani' AND c.nom_classe = '1A licence';

INSERT INTO etudiants (
  utilisateur_id, numero_etudiant, classe_id, filiere, prenom, nom, email, telephone, date_naissance, adresse,
  classe, identifiant, mot_de_passe_visible, statut_etudiant
)
SELECT u.id, 'ETU-2025002', c.id, c.libelle_filiere, u.prenom, u.nom, u.email, u.telephone, '2003-11-22', u.adresse, c.nom_classe, u.identifiant, u.mot_de_passe_visible, 'actif'
FROM utilisateurs u CROSS JOIN classes_academiques c
WHERE u.identifiant = 'fatima.zahra' AND c.nom_classe = '1A licence';

INSERT INTO etudiants (
  utilisateur_id, numero_etudiant, classe_id, filiere, prenom, nom, email, telephone, date_naissance, adresse,
  classe, identifiant, mot_de_passe_visible, statut_etudiant
)
SELECT u.id, 'ETU-2025003', c.id, c.libelle_filiere, u.prenom, u.nom, u.email, u.telephone, '2004-06-03', u.adresse, c.nom_classe, u.identifiant, u.mot_de_passe_visible, 'actif'
FROM utilisateurs u CROSS JOIN classes_academiques c
WHERE u.identifiant = 'yassine.tazi' AND c.nom_classe = '2A CI';

INSERT INTO etudiants (
  utilisateur_id, numero_etudiant, classe_id, filiere, prenom, nom, email, telephone, date_naissance, adresse,
  classe, identifiant, mot_de_passe_visible, statut_etudiant
)
SELECT u.id, 'ETU-2025004', c.id, c.libelle_filiere, u.prenom, u.nom, u.email, u.telephone, '2002-09-30', u.adresse, c.nom_classe, u.identifiant, u.mot_de_passe_visible, 'actif'
FROM utilisateurs u CROSS JOIN classes_academiques c
WHERE u.identifiant = 'khadija.elidrissi' AND c.nom_classe = '2A master';

INSERT INTO etudiants (
  utilisateur_id, numero_etudiant, classe_id, filiere, prenom, nom, email, telephone, date_naissance, adresse,
  classe, identifiant, mot_de_passe_visible, statut_etudiant
)
SELECT u.id, 'ETU-2025005', c.id, c.libelle_filiere, u.prenom, u.nom, u.email, u.telephone, '2003-01-19', u.adresse, c.nom_classe, u.identifiant, u.mot_de_passe_visible, 'actif'
FROM utilisateurs u CROSS JOIN classes_academiques c
WHERE u.identifiant = 'moussa.kone' AND c.nom_classe = '1A CP';

INSERT INTO modules_pedagogiques (
  code_module, nom_module, semestre, annee_academique, volume_horaire_total, responsable, classe, horaire_principal, volume_horaire, jours_de_cours
) VALUES
('DEVWEB1', 'Developpement Web', 'S1', '2025-2026', 42, 'Ousmane Diallo', '1A licence', '08:30 - 10:00', '3 heures', 'Lundi, Mercredi'),
('BDD201', 'Bases de donnees', 'S3', '2025-2026', 42, 'Fatou Ndiaye', '2A CI', '10:15 - 11:45', '3 heures', 'Mardi, Jeudi'),
('RES301', 'Reseaux informatiques', 'S3', '2025-2026', 28, 'Samira El Amrani', '1A CP', '14:00 - 16:00', '4 heures', 'Vendredi'),
('ANAMOD', 'Analyse numerique', 'S3', '2025-2026', 28, 'Fatou Ndiaye', '2A master', '15:00 - 17:00', '4 heures', 'Samedi');

INSERT INTO affectations_modules (enseignant_id, module_id, classe_id)
SELECT e.id, m.id, c.id
FROM enseignants e, modules_pedagogiques m, classes_academiques c
WHERE e.code_enseignant = 'ENS-100001' AND m.code_module = 'DEVWEB1' AND c.nom_classe = '1A licence';

INSERT INTO affectations_modules (enseignant_id, module_id, classe_id)
SELECT e.id, m.id, c.id
FROM enseignants e, modules_pedagogiques m, classes_academiques c
WHERE e.code_enseignant = 'ENS-100002' AND m.code_module = 'BDD201' AND c.nom_classe = '2A CI';

INSERT INTO affectations_modules (enseignant_id, module_id, classe_id)
SELECT e.id, m.id, c.id
FROM enseignants e, modules_pedagogiques m, classes_academiques c
WHERE e.code_enseignant = 'ENS-100003' AND m.code_module = 'RES301' AND c.nom_classe = '1A CP';

INSERT INTO affectations_modules (enseignant_id, module_id, classe_id)
SELECT e.id, m.id, c.id
FROM enseignants e, modules_pedagogiques m, classes_academiques c
WHERE e.code_enseignant = 'ENS-100002' AND m.code_module = 'ANAMOD' AND c.nom_classe = '2A master';

CREATE VIEW users AS
SELECT
  id,
  identifiant AS username,
  mot_de_passe_hash AS password_hash,
  role,
  prenom AS first_name,
  nom AS last_name,
  email,
  statut AS status,
  identifiant,
  mot_de_passe_visible,
  prenom,
  nom,
  role_utilisateur,
  statut_compte,
  telephone,
  date_naissance,
  adresse,
  cree_le AS created_at,
  mis_a_jour_le AS updated_at
FROM utilisateurs;

CREATE VIEW admins AS
SELECT
  id,
  utilisateur_id AS user_id,
  code_admin,
  prenom,
  nom,
  email,
  identifiant,
  mot_de_passe_visible,
  telephone,
  adresse,
  statut_admin,
  cree_le AS created_at
FROM administrateurs;

CREATE VIEW classes AS
SELECT
  id,
  nom_classe AS name,
  libelle_filiere AS level_label,
  semestre AS semester,
  annee_academique AS academic_year,
  cree_le AS created_at
FROM classes_academiques;

CREATE VIEW teachers AS
SELECT
  id,
  utilisateur_id AS user_id,
  code_enseignant AS teacher_code,
  specialite AS specialty,
  code_enseignant,
  prenom,
  nom,
  email,
  telephone,
  departement,
  adresse,
  specialite,
  grade,
  identifiant,
  mot_de_passe_visible,
  statut_enseignant,
  cree_le AS created_at
FROM enseignants;

CREATE VIEW students AS
SELECT
  id,
  utilisateur_id AS user_id,
  numero_etudiant AS student_code,
  classe_id AS class_id,
  numero_etudiant AS code_etudiant,
  prenom,
  nom,
  email,
  telephone,
  date_naissance,
  adresse,
  filiere,
  classe,
  identifiant,
  mot_de_passe_visible,
  statut_etudiant,
  cree_le AS created_at
FROM etudiants;

CREATE VIEW modules AS
SELECT
  id,
  code_module AS module_code,
  nom_module AS module_name,
  semestre AS semester,
  annee_academique AS academic_year,
  volume_horaire_total AS total_hours,
  code_module AS code_module_fr,
  nom_module,
  responsable,
  semestre AS semestre_libelle,
  annee_academique AS annee_academique_fr,
  classe,
  horaire_principal,
  volume_horaire,
  jours_de_cours,
  cree_le AS created_at
FROM modules_pedagogiques;

CREATE VIEW teacher_modules AS
SELECT
  id,
  enseignant_id AS teacher_id,
  module_id,
  classe_id AS class_id,
  affecte_le AS assigned_at
FROM affectations_modules;

CREATE VIEW course_sessions AS
SELECT
  id,
  module_id,
  enseignant_id AS teacher_id,
  classe_id AS class_id,
  date_seance AS session_date,
  heure_debut AS start_time,
  heure_fin AS end_time,
  cree_le AS created_at
FROM seances_cours;

CREATE VIEW attendance_records AS
SELECT
  id,
  seance_id AS session_id,
  etudiant_id AS student_id,
  statut_presence AS status,
  cree_le AS created_at
FROM presences;

CREATE VIEW absence_justifications AS
SELECT
  id,
  presence_id AS attendance_record_id,
  fichier_justificatif AS justification_file,
  description,
  statut_validation AS review_status,
  utilisateur_validateur_id AS reviewed_by_user_id,
  valide_le AS reviewed_at,
  cree_le AS created_at
FROM justificatifs_absence;

CREATE VIEW grades AS
SELECT
  id,
  etudiant_id AS student_id,
  module_id,
  enseignant_id AS teacher_id,
  note_cc AS cc_grade,
  note_examen AS exam_grade,
  moyenne AS average_grade,
  cree_le AS created_at,
  mis_a_jour_le AS updated_at
FROM notes;
