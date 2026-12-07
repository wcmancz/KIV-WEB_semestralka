-- --------------------------------------------------------
-- Hostitel:                     127.0.0.1
-- Verze serveru:                13.0.2-MariaDB-log - MariaDB Server
-- OS serveru:                   Win64
-- HeidiSQL Verze:               12.8.0.6908
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

-- Exportování struktury pro tabulka zvirata.kontinent
CREATE TABLE IF NOT EXISTS `kontinent` (
                                           `ID_kontinentu` int(11) NOT NULL AUTO_INCREMENT,
    `kontinent` varchar(50) NOT NULL,
    PRIMARY KEY (`ID_kontinentu`)
    ) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Exportování dat pro tabulku zvirata.kontinent: ~6 rows (přibližně)
DELETE FROM `kontinent`;
INSERT INTO `kontinent` (`ID_kontinentu`, `kontinent`) VALUES
                                                           (1, 'Afrika'),
                                                           (2, 'Asie'),
                                                           (3, 'Evropa'),
                                                           (4, 'Severní Amerika'),
                                                           (5, 'Jižní Amerika'),
                                                           (6, 'Austrálie');

-- Exportování struktury pro tabulka zvirata.pavilon
CREATE TABLE IF NOT EXISTS `pavilon` (
                                         `ID_pavilon` int(11) NOT NULL AUTO_INCREMENT,
    `jmeno_pavilonu` varchar(50) DEFAULT NULL,
    `rozloha` bigint(20) DEFAULT NULL,
    `lokace` varchar(50) DEFAULT NULL,
    PRIMARY KEY (`ID_pavilon`)
    ) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Exportování dat pro tabulku zvirata.pavilon: ~5 rows (přibližně)
DELETE FROM `pavilon`;
INSERT INTO `pavilon` (`ID_pavilon`, `jmeno_pavilonu`, `rozloha`, `lokace`) VALUES
                                                                                (1, 'Pavilon šelem', 5000, 'Severní část'),
                                                                                (2, 'Tropický pavilon', 3500, 'Východní část'),
                                                                                (3, 'Pavilon primátů', 4200, 'Západní část'),
                                                                                (4, 'Akvarijní část zoo', 1500, 'Západní část'),
                                                                                (5, 'Pavilon ptáků', 2000, 'Severní část');

-- Exportování struktury pro tabulka zvirata.pece
CREATE TABLE IF NOT EXISTS `pece` (
                                      `ID_pece` int(11) NOT NULL AUTO_INCREMENT,
    `ID_zamestnance` int(11) NOT NULL,
    `ID_zvirata` int(11) NOT NULL,
    `datum_od` date DEFAULT NULL,
    `datum_do` date DEFAULT NULL,
    `typ_pece` int(11) DEFAULT NULL,
    PRIMARY KEY (`ID_pece`),
    KEY `ID_zamestnance` (`ID_zamestnance`),
    KEY `ID_zvirata` (`ID_zvirata`),
    KEY `typ_pece` (`typ_pece`),
    CONSTRAINT `fk_pece_uzivatel` FOREIGN KEY (`ID_zamestnance`) REFERENCES `uzivatele` (`id_uzivatele`) ON UPDATE CASCADE,
    CONSTRAINT `pece_ibfk_2` FOREIGN KEY (`ID_zvirata`) REFERENCES `zvirata` (`id_zvirata`),
    CONSTRAINT `pece_ibfk_3` FOREIGN KEY (`typ_pece`) REFERENCES `typ_pece` (`ID_typ_pece`)
    ) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Exportování dat pro tabulku zvirata.pece: ~5 rows (přibližně)
DELETE FROM `pece`;
INSERT INTO `pece` (`ID_pece`, `ID_zamestnance`, `ID_zvirata`, `datum_od`, `datum_do`, `typ_pece`) VALUES
                                                                                                       (1, 1, 1, '2025-01-01', NULL, 1),
                                                                                                       (3, 3, 3, '2023-06-15', NULL, 3),
                                                                                                       (5, 5, 10, '2024-02-01', NULL, 5),
                                                                                                       (6, 1, 11, '2025-03-01', '2026-11-16', 4),
                                                                                                       (8, 3, 3, '2026-11-16', '2026-11-16', 4);

-- Exportování struktury pro tabulka zvirata.potrava
CREATE TABLE IF NOT EXISTS `potrava` (
                                         `ID_potrava` int(11) NOT NULL AUTO_INCREMENT,
    `typ_potravy` varchar(50) NOT NULL,
    PRIMARY KEY (`ID_potrava`)
    ) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Exportování dat pro tabulku zvirata.potrava: ~4 rows (přibližně)
DELETE FROM `potrava`;
INSERT INTO `potrava` (`ID_potrava`, `typ_potravy`) VALUES
                                                        (1, 'Maso'),
                                                        (2, 'Ovoce a zelenina'),
                                                        (3, 'Tráva'),
                                                        (4, 'Smíšená');

-- Exportování struktury pro tabulka zvirata.problem_zvirete
CREATE TABLE IF NOT EXISTS `problem_zvirete` (
                                                 `id_problemu` int(11) NOT NULL AUTO_INCREMENT,
    `id_zvirata` int(11) NOT NULL,
    `id_typ_problemu` int(11) NOT NULL,
    `popis` varchar(255) DEFAULT NULL,
    `foto` varchar(64) DEFAULT NULL,
    `id_zamestnance` int(11) DEFAULT NULL,
    `nahlaseno` timestamp NOT NULL DEFAULT current_timestamp(),
    `vyreseno` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id_problemu`),
    KEY `id_zvirata` (`id_zvirata`),
    KEY `id_typ_problemu` (`id_typ_problemu`),
    KEY `id_zamestnance` (`id_zamestnance`),
    CONSTRAINT `fk_problem_typ` FOREIGN KEY (`id_typ_problemu`) REFERENCES `typ_problemu` (`id_typ_problemu`) ON UPDATE CASCADE,
    CONSTRAINT `fk_problem_uzivatel` FOREIGN KEY (`id_zamestnance`) REFERENCES `uzivatele` (`id_uzivatele`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_problem_zvire` FOREIGN KEY (`id_zvirata`) REFERENCES `zvirata` (`id_zvirata`) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Exportování dat pro tabulku zvirata.problem_zvirete: ~14 rows (přibližně)
DELETE FROM `problem_zvirete`;
INSERT INTO `problem_zvirete` (`id_problemu`, `id_zvirata`, `id_typ_problemu`, `popis`, `foto`, `id_zamestnance`, `nahlaseno`, `vyreseno`) VALUES
                                                                                                                                               (1, 2, 1, NULL, NULL, 1, '2026-11-17 14:29:22', '2026-11-17 14:29:28'),
                                                                                                                                               (2, 2, 4, NULL, NULL, 1, '2026-11-17 14:29:26', '2026-11-17 14:29:33'),
                                                                                                                                               (3, 2, 2, NULL, NULL, 1, '2026-11-17 14:29:44', '2026-11-17 14:39:09'),
                                                                                                                                               (4, 16, 1, NULL, NULL, 1, '2026-11-17 14:38:40', NULL),
                                                                                                                                               (5, 16, 2, NULL, NULL, 1, '2026-11-17 14:38:47', NULL),
                                                                                                                                               (6, 2, 1, NULL, NULL, NULL, '2026-11-17 14:39:06', '2026-11-17 14:39:08'),
                                                                                                                                               (7, 2, 2, NULL, NULL, NULL, '2026-11-18 15:46:25', NULL),
                                                                                                                                               (8, 1, 2, NULL, NULL, NULL, '2026-11-19 14:46:07', NULL),
                                                                                                                                               (9, 1, 1, NULL, NULL, NULL, '2026-11-19 14:49:24', NULL),
                                                                                                                                               (10, 1, 1, NULL, NULL, NULL, '2026-11-19 14:49:40', NULL),
                                                                                                                                               (11, 1, 8, NULL, NULL, NULL, '2026-11-19 14:56:27', '2026-11-19 15:00:04'),
                                                                                                                                               (12, 1, 8, 'Nevím fakt', NULL, 1, '2026-11-19 15:00:10', '2026-11-19 15:00:13'),
                                                                                                                                               (13, 2, 5, NULL, '9c953c5e384f8cd361f0658793f76d94.png', 3, '2026-12-06 20:49:29', '2026-12-06 20:49:32'),
                                                                                                                                               (14, 2, 4, NULL, 'ae02ed1d27a1d69731c552641035001f.jpg', 1, '2026-12-06 20:55:44', NULL);

-- Exportování struktury pro tabulka zvirata.rezervace
CREATE TABLE IF NOT EXISTS `rezervace` (
                                           `id_rezervace` int(11) NOT NULL AUTO_INCREMENT,
    `id_uzivatele` int(11) NOT NULL,
    `datum` date NOT NULL,
    `cas` time NOT NULL,
    `pocet_osob` int(11) NOT NULL,
    `id_stav` int(11) NOT NULL DEFAULT 1,
    `duvod_zamitnuti` varchar(255) DEFAULT NULL,
    `id_schvalovatele` int(11) DEFAULT NULL,
    `vytvoreno` timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id_rezervace`),
    KEY `idx_rezervace_termin` (`datum`,`cas`),
    KEY `idx_rezervace_uzivatel` (`id_uzivatele`),
    KEY `fk_rezervace_stav` (`id_stav`),
    KEY `fk_rezervace_schvalovatel` (`id_schvalovatele`),
    CONSTRAINT `fk_rezervace_schvalovatel` FOREIGN KEY (`id_schvalovatele`) REFERENCES `uzivatele` (`id_uzivatele`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_rezervace_stav` FOREIGN KEY (`id_stav`) REFERENCES `stav_rezervace` (`id_stav`),
    CONSTRAINT `fk_rezervace_uzivatel` FOREIGN KEY (`id_uzivatele`) REFERENCES `uzivatele` (`id_uzivatele`) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Exportování dat pro tabulku zvirata.rezervace: ~3 rows (přibližně)
DELETE FROM `rezervace`;
INSERT INTO `rezervace` (`id_rezervace`, `id_uzivatele`, `datum`, `cas`, `pocet_osob`, `id_stav`, `duvod_zamitnuti`, `id_schvalovatele`, `vytvoreno`) VALUES
                                                                                                                                                          (5, 20, '2026-12-06', '10:00:00', 2, 4, NULL, 1, '2026-11-30 13:36:59'),
                                                                                                                                                          (6, 20, '2026-12-08', '16:00:00', 2, 2, NULL, 1, '2026-12-06 21:41:15'),
                                                                                                                                                          (7, 20, '2026-12-06', '10:00:00', 2, 2, NULL, 1, '2026-12-06 21:42:34');

-- Exportování struktury pro tabulka zvirata.role_zam
CREATE TABLE IF NOT EXISTS `role_zam` (
                                          `id_role` int(11) NOT NULL AUTO_INCREMENT,
    `role_zam` varchar(50) DEFAULT NULL,
    PRIMARY KEY (`id_role`) USING BTREE
    ) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Exportování dat pro tabulku zvirata.role_zam: ~5 rows (přibližně)
DELETE FROM `role_zam`;
INSERT INTO `role_zam` (`id_role`, `role_zam`) VALUES
                                                   (1, 'superadmin'),
                                                   (2, 'admin'),
                                                   (3, 'zamestnanec'),
                                                   (4, 'brigadnik'),
                                                   (5, 'navstevnik');

-- Exportování struktury pro tabulka zvirata.stav_rezervace
CREATE TABLE IF NOT EXISTS `stav_rezervace` (
                                                `id_stav` int(11) NOT NULL,
    `nazev` varchar(30) NOT NULL,
    PRIMARY KEY (`id_stav`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Exportování dat pro tabulku zvirata.stav_rezervace: ~5 rows (přibližně)
DELETE FROM `stav_rezervace`;
INSERT INTO `stav_rezervace` (`id_stav`, `nazev`) VALUES
                                                      (1, 'Čeká na schválení'),
                                                      (2, 'Schválená'),
                                                      (3, 'Probíhá'),
                                                      (4, 'Dokončená'),
                                                      (5, 'Zamítnutá');

-- Exportování struktury pro tabulka zvirata.typ_pece
CREATE TABLE IF NOT EXISTS `typ_pece` (
                                          `ID_typ_pece` int(11) NOT NULL AUTO_INCREMENT,
    `nazev_typu` varchar(50) NOT NULL,
    PRIMARY KEY (`ID_typ_pece`)
    ) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Exportování dat pro tabulku zvirata.typ_pece: ~6 rows (přibližně)
DELETE FROM `typ_pece`;
INSERT INTO `typ_pece` (`ID_typ_pece`, `nazev_typu`) VALUES
                                                         (1, 'Krmení a kontrola'),
                                                         (2, 'Veterinární dohled'),
                                                         (3, 'Denní péče'),
                                                         (4, 'Krmení'),
                                                         (5, 'Údržba terária'),
                                                         (6, 'Zdravotní kontrola');

-- Exportování struktury pro tabulka zvirata.typ_problemu
CREATE TABLE IF NOT EXISTS `typ_problemu` (
                                              `id_typ_problemu` int(11) NOT NULL AUTO_INCREMENT,
    `nazev` varchar(60) NOT NULL,
    PRIMARY KEY (`id_typ_problemu`),
    UNIQUE KEY `uq_typ_problemu_nazev` (`nazev`)
    ) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Exportování dat pro tabulku zvirata.typ_problemu: ~7 rows (přibližně)
DELETE FROM `typ_problemu`;
INSERT INTO `typ_problemu` (`id_typ_problemu`, `nazev`) VALUES
                                                            (6, 'Došlo krmivo'),
                                                            (2, 'Nechce jíst'),
                                                            (1, 'Nemocné zvíře'),
                                                            (3, 'Neobvyklé chování'),
                                                            (8, 'Ostatní'),
                                                            (5, 'Poškozený výběh'),
                                                            (4, 'Zranění');

-- Exportování struktury pro tabulka zvirata.typ_zvirete
CREATE TABLE IF NOT EXISTS `typ_zvirete` (
                                             `ID_typ_zvirete` int(11) NOT NULL AUTO_INCREMENT,
    `typ_zvirete` varchar(50) NOT NULL,
    PRIMARY KEY (`ID_typ_zvirete`)
    ) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Exportování dat pro tabulku zvirata.typ_zvirete: ~7 rows (přibližně)
DELETE FROM `typ_zvirete`;
INSERT INTO `typ_zvirete` (`ID_typ_zvirete`, `typ_zvirete`) VALUES
                                                                (1, 'Savec'),
                                                                (2, 'Plaz'),
                                                                (3, 'Obojživelník'),
                                                                (4, 'Ryba'),
                                                                (5, 'Pták'),
                                                                (6, 'Hmyz'),
                                                                (7, 'Pavoukovec');

-- Exportování struktury pro tabulka zvirata.uzivatele
CREATE TABLE IF NOT EXISTS `uzivatele` (
                                           `id_uzivatele` int(11) NOT NULL AUTO_INCREMENT,
    `jmeno` varchar(50) NOT NULL,
    `prijmeni` varchar(50) DEFAULT NULL,
    `vek` int(11) DEFAULT NULL,
    `email` varchar(100) NOT NULL,
    `login` varchar(50) NOT NULL,
    `heslo` varchar(255) NOT NULL,
    `id_role` int(11) NOT NULL,
    `blokovany` tinyint(1) NOT NULL DEFAULT 0,
    `vytvoreno` timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id_uzivatele`),
    UNIQUE KEY `uq_uzivatele_email` (`email`),
    UNIQUE KEY `uq_uzivatele_login` (`login`),
    KEY `id_role` (`id_role`),
    CONSTRAINT `fk_uzivatele_role` FOREIGN KEY (`id_role`) REFERENCES `role_zam` (`id_role`) ON UPDATE CASCADE
    ) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Exportování dat pro tabulku zvirata.uzivatele: ~8 rows (přibližně)
DELETE FROM `uzivatele`;
INSERT INTO `uzivatele` (`id_uzivatele`, `jmeno`, `prijmeni`, `vek`, `email`, `login`, `heslo`, `id_role`, `blokovany`, `vytvoreno`) VALUES
                                                                                                                                         (1, 'Nam', 'Hoang', 20, 'nam@123.cz', 'nam', '$2y$10$olGe9iuoDXkuE5J/6Cr51uNabeWvWcXziDSnNeMji2o4weQbsKoSC', 1, 0, '2026-11-17 14:50:28'),
                                                                                                                                         (2, 'Jan', 'Pythagoras', 28, 'jan@123.cz', 'jan', '$2y$10$olGe9iuoDXkuE5J/6Cr51uNabeWvWcXziDSnNeMji2o4weQbsKoSC', 2, 0, '2026-11-17 14:50:28'),
                                                                                                                                         (3, 'Petr', 'Dvořák', 42, 'petr@123.cz', 'petr', '$2y$10$BpLgnpyH98FsIH4YXh4H6O.1FTobtbkyoG293v5hmm9cqQmkkZn1S', 3, 0, '2026-11-17 14:50:28'),
                                                                                                                                         (4, 'Ondřej', 'Novák', 35, 'ondrej@123.cz', 'ondrej', '$2y$10$olGe9iuoDXkuE5J/6Cr51uNabeWvWcXziDSnNeMji2o4weQbsKoSC', 4, 0, '2026-11-17 14:50:28'),
                                                                                                                                         (5, 'Marie', 'Svobodová', 28, 'marie@123.cz', 'marie', '$2y$10$olGe9iuoDXkuE5J/6Cr51uNabeWvWcXziDSnNeMji2o4weQbsKoSC', 4, 0, '2026-11-17 14:50:28'),
                                                                                                                                         (11, 'ahoj', NULL, NULL, '1@1.cz', 'navstevnik4', '$2y$10$uwTaWwpCx88v/cuEB2gXZeLJbFcst5bPPWWv.RoYWEG5AEi3rH0oe', 5, 0, '2026-11-10 12:08:34'),
                                                                                                                                         (15, 'Míša', 'as', 15, 'dbnamco@outlook.cz', 'Misa', '$2y$10$z76v88ZwvDCppDIPmZ/5WuiZdmMbN4EDtWblrTnJNkR6p7IvobpSO', 4, 0, '2026-11-17 15:00:34'),
                                                                                                                                         (20, 'nam hoang', NULL, NULL, 'hoangn@students.zcu.cz', 'hoangn', '$2y$10$eF9YAxv/6VwwxtpZIG0Bb.c3M6PKRB8qxXnGGEVhAjLr.H9mI3xyq', 5, 0, '2026-11-30 13:35:17');

-- Exportování struktury pro pohled zvirata.v_aktualni_pece
-- Vytváření dočasné tabulky Pohledu pro omezení dopadu chyb
CREATE TABLE `v_aktualni_pece` (
                                   `ID_pece` INT(11) NOT NULL,
                                   `ID_zamestnance` INT(11) NOT NULL,
                                   `zamestnanec` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci',
                                   `role_zam` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci',
                                   `id_zvirata` INT(11) NOT NULL,
                                   `jmeno_zvirete` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
                                   `jmeno_pavilonu` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci',
                                   `typ_pece` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
                                   `datum_od` DATE NULL,
                                   `datum_do` DATE NULL
) ENGINE=MyISAM;

-- Exportování struktury pro pohled zvirata.v_statistika_pece
-- Vytváření dočasné tabulky Pohledu pro omezení dopadu chyb
CREATE TABLE `v_statistika_pece` (
                                     `ID_zamestnance` INT(11) NOT NULL,
                                     `zamestnanec` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci',
                                     `role_zam` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci',
                                     `pocet_zaznamu` BIGINT(21) NOT NULL,
                                     `pocet_zvirat` BIGINT(21) NOT NULL,
                                     `dnu_pece` DECIMAL(30,0) NOT NULL
) ENGINE=MyISAM;

-- Exportování struktury pro pohled zvirata.v_zvirata_prehled
-- Vytváření dočasné tabulky Pohledu pro omezení dopadu chyb
CREATE TABLE `v_zvirata_prehled` (
                                     `id_zvirata` INT(11) NOT NULL,
                                     `jmeno_zvirete` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
                                     `typ_zvirete` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci',
                                     `typ_potravy` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci',
                                     `jmeno_pavilonu` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci',
                                     `origin_kontinent` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci'
) ENGINE=MyISAM;

-- Exportování struktury pro tabulka zvirata.zvirata
CREATE TABLE IF NOT EXISTS `zvirata` (
                                         `id_zvirata` int(11) NOT NULL AUTO_INCREMENT,
    `jmeno_zvirete` varchar(50) NOT NULL,
    `typ_zvirete` int(11) DEFAULT NULL,
    `potrava` int(11) DEFAULT NULL,
    `pavilon` int(11) DEFAULT NULL,
    `origin_kontinent` int(11) DEFAULT NULL,
    PRIMARY KEY (`id_zvirata`),
    KEY `typ_zvirete` (`typ_zvirete`),
    KEY `potrava` (`potrava`),
    KEY `pavilon` (`pavilon`),
    KEY `origin_kontinent` (`origin_kontinent`),
    CONSTRAINT `zvirata_ibfk_1` FOREIGN KEY (`typ_zvirete`) REFERENCES `typ_zvirete` (`ID_typ_zvirete`),
    CONSTRAINT `zvirata_ibfk_2` FOREIGN KEY (`potrava`) REFERENCES `potrava` (`ID_potrava`),
    CONSTRAINT `zvirata_ibfk_3` FOREIGN KEY (`pavilon`) REFERENCES `pavilon` (`ID_pavilon`),
    CONSTRAINT `zvirata_ibfk_4` FOREIGN KEY (`origin_kontinent`) REFERENCES `kontinent` (`ID_kontinentu`)
    ) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Exportování dat pro tabulku zvirata.zvirata: ~17 rows (přibližně)
DELETE FROM `zvirata`;
INSERT INTO `zvirata` (`id_zvirata`, `jmeno_zvirete`, `typ_zvirete`, `potrava`, `pavilon`, `origin_kontinent`) VALUES
                                                                                                                   (1, 'Lev pustinný', 1, 1, 1, 1),
                                                                                                                   (2, 'Klaun očkatý', 4, 4, 4, 6),
                                                                                                                   (3, 'Gorila nížinná', 1, 2, 3, 1),
                                                                                                                   (4, 'Plameňák růžový', 5, 4, 5, 1),
                                                                                                                   (5, 'Zebra stepní', 1, 3, 2, 1),
                                                                                                                   (6, 'Chřestýš lesní', 2, 1, 2, 4),
                                                                                                                   (7, 'Kudlanka malajská', 6, 3, 2, 2),
                                                                                                                   (8, 'Sklípkan Smithův', 7, 3, 2, 4),
                                                                                                                   (9, 'Želva sloní', 2, NULL, 2, 5),
                                                                                                                   (10, 'Rosnice siná', 3, NULL, 2, 6),
                                                                                                                   (11, 'Tygr indický', 1, 1, 1, 2),
                                                                                                                   (12, 'Slon africký', 1, 3, 2, 1),
                                                                                                                   (13, 'Žirafa Rothschildova', 1, 3, 2, 1),
                                                                                                                   (14, 'Mlok skvrnitý', 3, 4, 2, 3),
                                                                                                                   (15, 'Trnucha', 4, 4, 4, 5),
                                                                                                                   (16, 'Papoušek ', 5, 4, 5, 3),
                                                                                                                   (17, 'Krokodýl mořský', NULL, 1, 4, NULL);

-- Odebírání dočasné tabulky a vytváření struktury Pohledu
DROP TABLE IF EXISTS `v_aktualni_pece`;
CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `v_aktualni_pece` AS SELECT pe.ID_pece, u.id_uzivatele AS ID_zamestnance,
                                                                                 CONCAT_WS(' ', u.jmeno, u.prijmeni) AS zamestnanec, r.role_zam,
                                                                                 zv.id_zvirata, zv.jmeno_zvirete, pav.jmeno_pavilonu,
                                                                                 t.nazev_typu AS typ_pece, pe.datum_od, pe.datum_do
                                                                          FROM pece pe
                                                                                   JOIN uzivatele u ON u.id_uzivatele = pe.ID_zamestnance
                                                                                   JOIN role_zam r ON r.id_role = u.id_role
                                                                                   JOIN zvirata zv ON zv.id_zvirata = pe.ID_zvirata
                                                                                   LEFT JOIN pavilon pav ON pav.ID_pavilon = zv.pavilon
                                                                                   JOIN typ_pece t ON t.ID_typ_pece = pe.typ_pece
                                                                          WHERE (pe.datum_od IS NULL OR pe.datum_od <= CURDATE())
                                                                            AND (pe.datum_do IS NULL OR pe.datum_do >= CURDATE()) ;

-- Odebírání dočasné tabulky a vytváření struktury Pohledu
DROP TABLE IF EXISTS `v_statistika_pece`;
CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `v_statistika_pece` AS SELECT u.id_uzivatele AS ID_zamestnance, CONCAT_WS(' ', u.jmeno, u.prijmeni) AS zamestnanec, r.role_zam,
                                                                                   COUNT(pe.ID_pece) AS pocet_zaznamu,
                                                                                   COUNT(DISTINCT pe.ID_zvirata) AS pocet_zvirat,
                                                                                   COALESCE(SUM(DATEDIFF(COALESCE(pe.datum_do, CURDATE()), pe.datum_od) + 1), 0) AS dnu_pece
                                                                            FROM uzivatele u
                                                                                     JOIN role_zam r ON r.id_role = u.id_role
                                                                                     LEFT JOIN pece pe ON pe.ID_zamestnance = u.id_uzivatele
                                                                            WHERE r.role_zam <> 'navstevnik'
                                                                            GROUP BY u.id_uzivatele, u.jmeno, u.prijmeni, r.role_zam ;

-- Odebírání dočasné tabulky a vytváření struktury Pohledu
DROP TABLE IF EXISTS `v_zvirata_prehled`;
CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `v_zvirata_prehled` AS select `z`.`id_zvirata` AS `id_zvirata`,`z`.`jmeno_zvirete` AS `jmeno_zvirete`,`tz`.`typ_zvirete` AS `typ_zvirete`,`p`.`typ_potravy` AS `typ_potravy`,`pav`.`jmeno_pavilonu` AS `jmeno_pavilonu`,`k`.`kontinent` AS `origin_kontinent` from ((((`zvirata` `z` left join `typ_zvirete` `tz` on((`z`.`typ_zvirete` = `tz`.`ID_typ_zvirete`))) left join `potrava` `p` on((`z`.`potrava` = `p`.`ID_potrava`))) left join `pavilon` `pav` on((`z`.`pavilon` = `pav`.`ID_pavilon`))) left join `kontinent` `k` on((`z`.`origin_kontinent` = `k`.`ID_kontinentu`))) ;

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
