SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS `administratorzy` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `imie` varchar(20) NOT NULL,
  `nazwisko` varchar(60) NOT NULL,
  `login` varchar(50) NOT NULL,
  `haslo` varchar(255) NOT NULL,
  `telefon` varchar(20) NOT NULL,
  `czy_aktywny` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `login` (`login`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `gry` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nazwa_gry` varchar(255) NOT NULL,
  `czy_aktywna` tinyint(1) NOT NULL DEFAULT 1,
  `czy_zapisy` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rejestracje_adminow` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `imie` varchar(20) NOT NULL,
  `nazwisko` varchar(60) NOT NULL,
  `login` varchar(50) NOT NULL,
  `haslo` varchar(255) NOT NULL,
  `telefon` varchar(20) NOT NULL,
  `uzasadnienie` text NOT NULL,
  `data_utworzenia` timestamp NOT NULL DEFAULT current_timestamp(),
  `czy_zatwierdzone` tinyint(1) DEFAULT 0,
  `czy_ukryte` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `uczestnicy` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `imie` varchar(20) NOT NULL,
  `nazwisko` varchar(60) NOT NULL,
  `klasa` varchar(10) NOT NULL,
  `gra` varchar(50) NOT NULL,
  `nazwa_druzyny` varchar(100) NOT NULL,
  `czy_bierze_udzial` tinyint(1) NOT NULL DEFAULT 1,
  `czy_pomaga` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;