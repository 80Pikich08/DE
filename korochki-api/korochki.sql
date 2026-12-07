-- Портал «Корочки.есть». Первичное создание базы из структуры PHP-проекта.
-- Курсы, оплата и учебный администратор из образца задания.

CREATE DATABASE IF NOT EXISTS korochki
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE korochki;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS roli (
    id_roli TINYINT UNSIGNED NOT NULL,
    nazvanie_roli VARCHAR(50) NOT NULL,
    PRIMARY KEY (id_roli)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS kursi (
    id_kursi INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nazvanie_kursa VARCHAR(255) NOT NULL,
    PRIMARY KEY (id_kursi)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS oplati (
    id_oplati INT UNSIGNED NOT NULL AUTO_INCREMENT,
    sposob_oplati VARCHAR(100) NOT NULL,
    PRIMARY KEY (id_oplati)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS statusi (
    id_statusi TINYINT UNSIGNED NOT NULL,
    nazvanie_status VARCHAR(50) NOT NULL,
    PRIMARY KEY (id_statusi)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS polzovateli (
    id_polzovateli INT UNSIGNED NOT NULL AUTO_INCREMENT,
    login VARCHAR(255) NOT NULL,
    parol VARCHAR(255) NOT NULL,
    fio VARCHAR(255) NOT NULL,
    telefon VARCHAR(20) NOT NULL,
    pochta VARCHAR(254) NOT NULL,
    roli_id TINYINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (id_polzovateli),
    UNIQUE KEY uq_polzovateli_login (login),
    UNIQUE KEY uq_polzovateli_pochta (pochta),
    CONSTRAINT fk_polzovateli_roli
        FOREIGN KEY (roli_id) REFERENCES roli (id_roli)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS otzivi (
    id_otziv INT UNSIGNED NOT NULL AUTO_INCREMENT,
    komentariy VARCHAR(255) NOT NULL,
    kolichestvo_zvezd TINYINT UNSIGNED NOT NULL,
    PRIMARY KEY (id_otziv),
    CHECK (kolichestvo_zvezd BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS zayavki (
    id_zayavki INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kursi_id INT UNSIGNED NOT NULL,
    data_nach DATE NOT NULL,
    kommentariy VARCHAR(500) NOT NULL DEFAULT '',
    oplati_id INT UNSIGNED NOT NULL,
    statysi_id TINYINT UNSIGNED NOT NULL DEFAULT 1,
    polzovateli_id INT UNSIGNED NOT NULL,
    otziv_id INT UNSIGNED DEFAULT NULL,
    PRIMARY KEY (id_zayavki),
    UNIQUE KEY uq_zayavki_otziv (otziv_id),
    KEY idx_zayavki_polzovatel (polzovateli_id, id_zayavki),
    CONSTRAINT fk_zayavki_kursi
        FOREIGN KEY (kursi_id) REFERENCES kursi (id_kursi),
    CONSTRAINT fk_zayavki_oplati
        FOREIGN KEY (oplati_id) REFERENCES oplati (id_oplati),
    CONSTRAINT fk_zayavki_statusi
        FOREIGN KEY (statysi_id) REFERENCES statusi (id_statusi),
    CONSTRAINT fk_zayavki_polzovateli
        FOREIGN KEY (polzovateli_id) REFERENCES polzovateli (id_polzovateli),
    CONSTRAINT fk_zayavki_otzivi
        FOREIGN KEY (otziv_id) REFERENCES otzivi (id_otziv)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

START TRANSACTION;

-- Идентификаторы ролей и статусов заданы в текущем PHP-коде.
INSERT INTO roli (id_roli, nazvanie_roli) VALUES
    (1, 'Пользователь'),
    (2, 'Администратор')
ON DUPLICATE KEY UPDATE id_roli = id_roli;

INSERT INTO statusi (id_statusi, nazvanie_status) VALUES
    (1, 'Новая'),
    (2, 'В обработке'),
    (3, 'Выполнена')
ON DUPLICATE KEY UPDATE id_statusi = id_statusi;

INSERT INTO kursi (id_kursi, nazvanie_kursa) VALUES
    (1, 'Основы алгоритмизации и программирования'),
    (2, 'Основы веб-дизайна'),
    (3, 'Основы проектирования баз данных')
ON DUPLICATE KEY UPDATE id_kursi = id_kursi;

INSERT INTO oplati (id_oplati, sposob_oplati) VALUES
    (1, 'Наличными'),
    (2, 'Переводом по номеру телефона')
ON DUPLICATE KEY UPDATE id_oplati = id_oplati;

-- Учебный вход из образца задания: Admin / KorokNET.
INSERT INTO polzovateli (login, parol, fio, telefon, pochta, roli_id) VALUES
    ('Admin', '$2y$12$kKGeOnG.gNZ5mvPvP4cRDuqHn3NUegJFB2axQ/nPFosd7UZ7sn38i', 'Администратор', '80000000000', 'admin@example.test', 2)
ON DUPLICATE KEY UPDATE id_polzovateli = id_polzovateli;

COMMIT;
