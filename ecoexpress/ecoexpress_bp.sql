-- =====================================================================
--  EcoExpress – baza podataka za web aplikaciju kurirske službe
--  Import: phpMyAdmin → Import → izaberite ovaj fajl → Go
--  Fajl sam kreira bazu `ecoexpress_bp` (ako ne postoji) i sve tabele.
--
--  Test nalozi (korisničko ime / lozinka):
--    admin  / admin123   (administrator)
--    marko  / marko123   (operater)
--    danica / danica123  (operater)
--    petar  / petar123   (kurir)
--    jelena / jelena123  (kurir)
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `ecoexpress_bp`
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `ecoexpress_bp`;

DROP TABLE IF EXISTS `istorija_statusa`;
DROP TABLE IF EXISTS `posiljke`;
DROP TABLE IF EXISTS `korisnici`;

-- ---------------------------------------------------------------------
--  Tabela: korisnici (zaposleni koji se prijavljuju u sistem)
-- ---------------------------------------------------------------------
CREATE TABLE `korisnici` (
  `id`              INT(11)      NOT NULL AUTO_INCREMENT,
  `korisnicko_ime`  VARCHAR(50)  NOT NULL,
  `lozinka`         VARCHAR(255) NOT NULL,              -- password_hash()
  `uloga`           ENUM('admin','operater','kurir') NOT NULL DEFAULT 'operater',
  `datum_kreiranja` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_korisnicko_ime` (`korisnicko_ime`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
--  Tabela: posiljke
--  kreirao_id – operater koji je uneo pošiljku
--  kurir_id   – kurir kome je pošiljka dodeljena (NULL = nije dodeljena)
--  Brisanjem korisnika pošiljke ostaju, samo se veza postavlja na NULL.
-- ---------------------------------------------------------------------
CREATE TABLE `posiljke` (
  `id`              INT(11)       NOT NULL AUTO_INCREMENT,
  `kod_za_pracenje` VARCHAR(20)   NOT NULL,
  `posiljalac`      VARCHAR(100)  NOT NULL,
  `adresa_primaoca` VARCHAR(255)  NOT NULL,
  `tezina_kg`       DECIMAL(5,2)  NOT NULL,
  `status`          ENUM('primljeno','u_transportu','isporuceno') NOT NULL DEFAULT 'primljeno',
  `kreirao_id`      INT(11)       DEFAULT NULL,
  `kurir_id`        INT(11)       DEFAULT NULL,
  `datum_kreiranja` TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_kod_za_pracenje` (`kod_za_pracenje`),
  KEY `idx_kreirao` (`kreirao_id`),
  KEY `idx_kurir` (`kurir_id`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_posiljka_kreirao` FOREIGN KEY (`kreirao_id`)
    REFERENCES `korisnici` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_posiljka_kurir` FOREIGN KEY (`kurir_id`)
    REFERENCES `korisnici` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
--  Tabela: istorija_statusa (vremenska linija promena statusa)
--  Brisanjem pošiljke briše se i njena istorija.
-- ---------------------------------------------------------------------
CREATE TABLE `istorija_statusa` (
  `id`          INT(11)  NOT NULL AUTO_INCREMENT,
  `posiljka_id` INT(11)  NOT NULL,
  `status`      ENUM('primljeno','u_transportu','isporuceno') NOT NULL,
  `promenio_id` INT(11)  DEFAULT NULL,
  `vreme`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_posiljka` (`posiljka_id`),
  KEY `idx_promenio` (`promenio_id`),
  CONSTRAINT `fk_istorija_posiljka` FOREIGN KEY (`posiljka_id`)
    REFERENCES `posiljke` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_istorija_promenio` FOREIGN KEY (`promenio_id`)
    REFERENCES `korisnici` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
--  Test podaci: korisnici (lozinke su heširane funkcijom password_hash)
-- ---------------------------------------------------------------------
INSERT INTO `korisnici` (`id`, `korisnicko_ime`, `lozinka`, `uloga`, `datum_kreiranja`) VALUES
(1, 'admin',  '$2y$10$cRlhg0aXqeC0DjAptqClyumyt/x24psN527wrhLiHBGMqbs1/59zq', 'admin',    NOW() - INTERVAL 30 DAY),
(2, 'marko',  '$2y$10$DiK4rKHkAnXVAbklE6hCNuggmJkPZ0DUf3Er0uvT0FBSwhu9NqJ8a', 'operater', NOW() - INTERVAL 28 DAY),
(3, 'danica', '$2y$10$AmirUJmgYo7Q0ga/HqDs2OKP5jT2mE4jXFBATntvOZwfhPoFZobWq', 'operater', NOW() - INTERVAL 28 DAY),
(4, 'petar',  '$2y$10$t2ywQVNh5AUdtL.G7qDEfeNf89VD4Hwk.v3wo3YHVzixR1SoBK4za', 'kurir',    NOW() - INTERVAL 20 DAY),
(5, 'jelena', '$2y$10$qJtjPIRC/rFoioh.TJsshug5r1HGgq8UBBio7ox43egOXWhwCwh6q', 'kurir',    NOW() - INTERVAL 20 DAY);

-- ---------------------------------------------------------------------
--  Test podaci: pošiljke (datumi su relativni u odnosu na trenutak importa)
-- ---------------------------------------------------------------------
INSERT INTO `posiljke` (`id`, `kod_za_pracenje`, `posiljalac`, `adresa_primaoca`, `tezina_kg`, `status`, `kreirao_id`, `kurir_id`, `datum_kreiranja`) VALUES
(1, 'EE-501457', 'Goran Miljuš',     'Srejin sokak bb, Novi Sad',             1.20, 'isporuceno',   2, 4,    NOW() - INTERVAL 5 DAY),
(2, 'EE-678039', 'Luka Vujić',       'Vojvođanska 150, Novi Sad',             4.00, 'u_transportu', 2, 4,    NOW() - INTERVAL 2 DAY),
(3, 'EE-358084', 'Ana Jović',        'Bulevar oslobođenja 5, Novi Sad',      15.00, 'primljeno',    3, NULL, NOW() - INTERVAL 1 DAY),
(4, 'EE-724519', 'Milica Đorđević',  'Njegoševa 12, Beograd',                 2.50, 'primljeno',    3, 5,    NOW() - INTERVAL 3 HOUR),
(5, 'EE-913372', 'Stefan Petrović',  'Kralja Petra I 8, Kragujevac',          0.80, 'u_transportu', 2, 5,    NOW() - INTERVAL 1 DAY),
(6, 'EE-245806', 'Jovana Šarić',     'Cara Dušana 44, Niš',                   7.30, 'isporuceno',   3, 5,    NOW() - INTERVAL 3 DAY),
(7, 'EE-487150', 'Nemanja Žikić',    'Žitni trg 3, Novi Sad',                 1.10, 'primljeno',    2, NULL, NOW() - INTERVAL 1 HOUR),
(8, 'EE-630294', 'Teodora Ćirić',    'Ulica Ćirila i Metodija 21, Subotica', 12.40, 'isporuceno',   2, 4,    NOW() - INTERVAL 4 DAY);

-- ---------------------------------------------------------------------
--  Test podaci: istorija statusa (vremenska linija za svaku pošiljku)
-- ---------------------------------------------------------------------
INSERT INTO `istorija_statusa` (`posiljka_id`, `status`, `promenio_id`, `vreme`) VALUES
(1, 'primljeno',    2, NOW() - INTERVAL 5 DAY),
(1, 'u_transportu', 4, NOW() - INTERVAL 4 DAY),
(1, 'isporuceno',   4, NOW() - INTERVAL 3 DAY),
(2, 'primljeno',    2, NOW() - INTERVAL 2 DAY),
(2, 'u_transportu', 4, NOW() - INTERVAL 5 HOUR),
(3, 'primljeno',    3, NOW() - INTERVAL 1 DAY),
(4, 'primljeno',    3, NOW() - INTERVAL 3 HOUR),
(5, 'primljeno',    2, NOW() - INTERVAL 1 DAY),
(5, 'u_transportu', 5, NOW() - INTERVAL 20 HOUR),
(6, 'primljeno',    3, NOW() - INTERVAL 3 DAY),
(6, 'u_transportu', 5, NOW() - INTERVAL 2 DAY),
(6, 'isporuceno',   5, NOW() - INTERVAL 1 DAY),
(7, 'primljeno',    2, NOW() - INTERVAL 1 HOUR),
(8, 'primljeno',    2, NOW() - INTERVAL 4 DAY),
(8, 'u_transportu', 4, NOW() - INTERVAL 1 DAY),
(8, 'isporuceno',   4, NOW() - INTERVAL 2 HOUR);

SET FOREIGN_KEY_CHECKS = 1;
