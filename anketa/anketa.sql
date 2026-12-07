-- Анкета студента. MySQL / MariaDB, UTF-8.
CREATE DATABASE IF NOT EXISTS anketa_student CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE anketa_student;

CREATE TABLE IF NOT EXISTS roles (
    id TINYINT UNSIGNED PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(50) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_id TINYINT UNSIGNED NOT NULL,
    login VARCHAR(50) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    phone CHAR(15) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT users_role FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS student_profiles (
    user_id INT UNSIGNED PRIMARY KEY,
    birth_date DATE NULL,
    group_name VARCHAR(32) NULL,
    snils CHAR(11) NULL,
    inn CHAR(12) NULL,
    address VARCHAR(255) NULL,
    passport_details VARCHAR(700) NULL,
    diagnosis VARCHAR(700) NULL,
    disability_group VARCHAR(32) NULL,
    oms_number CHAR(16) NULL,
    family_details VARCHAR(900) NULL,
    military_status VARCHAR(48) NULL,
    military_office VARCHAR(150) NULL,
    CONSTRAINT profiles_student FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS profile_sections (
    id TINYINT UNSIGNED PRIMARY KEY,
    code VARCHAR(32) NOT NULL UNIQUE,
    name VARCHAR(80) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS section_reviews (
    user_id INT UNSIGNED NOT NULL,
    section_id TINYINT UNSIGNED NOT NULL,
    reviewed_by INT UNSIGNED NOT NULL,
    reviewed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    curator_comment VARCHAR(500) NULL,
    student_comment VARCHAR(500) NULL,
    PRIMARY KEY (user_id, section_id),
    CONSTRAINT reviews_student FOREIGN KEY (user_id) REFERENCES student_profiles(user_id) ON DELETE CASCADE,
    CONSTRAINT reviews_section FOREIGN KEY (section_id) REFERENCES profile_sections(id),
    CONSTRAINT reviews_curator FOREIGN KEY (reviewed_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS document_types (
    id TINYINT UNSIGNED PRIMARY KEY,
    section_id TINYINT UNSIGNED NOT NULL,
    field_name VARCHAR(48) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    CONSTRAINT types_section FOREIGN KEY (section_id) REFERENCES profile_sections(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS request_statuses (
    id TINYINT UNSIGNED PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(50) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS change_requests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    document_type_id TINYINT UNSIGNED NOT NULL,
    status_id TINYINT UNSIGNED NOT NULL DEFAULT 1,
    old_value VARCHAR(900) NOT NULL,
    new_value VARCHAR(900) NOT NULL,
    previous_value VARCHAR(900) NULL,
    reason VARCHAR(1000) NOT NULL,
    curator_comment VARCHAR(500) NULL,
    reviewed_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolved_at TIMESTAMP NULL,
    KEY requests_recent (created_at, id),
    KEY requests_student_recent (user_id, created_at, id),
    KEY requests_type_recent (document_type_id, created_at, id),
    KEY requests_status_recent (status_id, created_at, id),
    CONSTRAINT requests_student FOREIGN KEY (user_id) REFERENCES student_profiles(user_id) ON DELETE CASCADE,
    CONSTRAINT requests_type FOREIGN KEY (document_type_id) REFERENCES document_types(id),
    CONSTRAINT requests_status FOREIGN KEY (status_id) REFERENCES request_statuses(id),
    CONSTRAINT requests_curator FOREIGN KEY (reviewed_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS request_files (
    request_id INT UNSIGNED PRIMARY KEY,
    original_name VARCHAR(180) NOT NULL,
    mime_type VARCHAR(32) NOT NULL,
    byte_size INT UNSIGNED NOT NULL,
    content LONGBLOB NOT NULL,
    CONSTRAINT files_request FOREIGN KEY (request_id) REFERENCES change_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO roles (id, code, name) VALUES
    (1, 'admin', 'Администратор'), (2, 'student', 'Студент');

INSERT IGNORE INTO profile_sections (id, code, name) VALUES
    (1, 'personal', 'Личные данные'),
    (2, 'passport', 'Паспорт'),
    (3, 'health', 'Здоровье'),
    (4, 'family', 'Семья'),
    (5, 'military', 'Воинский учёт');

INSERT IGNORE INTO document_types (id, section_id, field_name, name) VALUES
    (1, 1, 'snils', 'СНИЛС'),
    (2, 2, 'passport_details', 'Паспортные данные'),
    (3, 3, 'diagnosis', 'Диагноз'),
    (4, 3, 'disability_group', 'Группа инвалидности'),
    (5, 3, 'oms_number', 'Полис ОМС');

INSERT IGNORE INTO request_statuses (id, code, name) VALUES
    (1, 'new', 'Новая'),
    (2, 'approved', 'Подтверждено'),
    (3, 'rejected', 'Отклонено');

-- Учётные данные администратора из задания: Admin / KorokNET.
INSERT IGNORE INTO users (role_id, login, password_hash, full_name, phone, email) VALUES
    (1, 'Admin', '$2y$12$kKGeOnG.gNZ5mvPvP4cRDuqHn3NUegJFB2axQ/nPFosd7UZ7sn38i',
     'Куратор', '8(000)000-00-00', 'admin@example.test');
