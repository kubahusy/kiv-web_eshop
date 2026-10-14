-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Počítač: 127.0.0.1
-- Vytvořeno: Stř 14. říj 2026, 18:45
-- Verze serveru: 10.4.32-MariaDB
-- Verze PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Databáze: `eshop`
--
CREATE DATABASE IF NOT EXISTS `eshop` DEFAULT CHARACTER SET utf8 COLLATE utf8_czech_ci;
USE `eshop`;

-- --------------------------------------------------------

--
-- Struktura tabulky `objednavky`
--

CREATE TABLE `objednavky` (
  `id` int(11) NOT NULL,
  `id_uzivatele` int(11) NOT NULL,
  `id_stav` int(11) NOT NULL,
  `datum_a_cas` datetime NOT NULL DEFAULT current_timestamp(),
  `adresa_doruceni` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;

-- --------------------------------------------------------

--
-- Struktura tabulky `polozky_objednavky`
--

CREATE TABLE `polozky_objednavky` (
  `id` int(11) NOT NULL,
  `id_objednavky` int(11) NOT NULL,
  `id_produktu` int(11) NOT NULL,
  `pocet` int(11) NOT NULL,
  `velikost` decimal(4,1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;

-- --------------------------------------------------------

--
-- Struktura tabulky `produkty`
--

CREATE TABLE `produkty` (
  `id` int(11) NOT NULL,
  `nazev` varchar(100) NOT NULL,
  `popis` text NOT NULL,
  `cena` decimal(10,2) NOT NULL,
  `pocet` int(11) NOT NULL DEFAULT 0,
  `img` varchar(250) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;

-- --------------------------------------------------------

--
-- Struktura tabulky `role`
--

CREATE TABLE `role` (
  `id` int(11) NOT NULL,
  `nazev` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;

--
-- Vypisuji data pro tabulku `role`
--

INSERT INTO `role` (`id`, `nazev`) VALUES
(1, 'Nepřihlášený uživatel'),
(2, 'Zákazník'),
(3, 'Dodavatel'),
(4, 'Administrátor'),
(5, 'Superadmin');

-- --------------------------------------------------------

--
-- Struktura tabulky `stav_objednavky`
--

CREATE TABLE `stav_objednavky` (
  `id` int(11) NOT NULL,
  `nazev` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;

--
-- Vypisuji data pro tabulku `stav_objednavky`
--

INSERT INTO `stav_objednavky` (`id`, `nazev`) VALUES
(1, 'Čeká na zpracování'),
(2, 'Vyřizuje se'),
(3, 'Odeslána'),
(4, 'Doručena'),
(5, 'Zrušena');

-- --------------------------------------------------------

--
-- Struktura tabulky `uzivatele`
--

CREATE TABLE `uzivatele` (
  `id` int(11) NOT NULL,
  `id_role` int(11) NOT NULL,
  `uzivatelske_jmeno` varchar(50) NOT NULL,
  `heslo` varchar(250) NOT NULL,
  `email` varchar(100) NOT NULL,
  `adresa` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;

--
-- Indexy pro exportované tabulky
--

--
-- Indexy pro tabulku `objednavky`
--
ALTER TABLE `objednavky`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_uzivatele` (`id_uzivatele`),
  ADD KEY `id_stav` (`id_stav`);

--
-- Indexy pro tabulku `polozky_objednavky`
--
ALTER TABLE `polozky_objednavky`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `id_objednavky` (`id_objednavky`,`id_produktu`,`velikost`),
  ADD KEY `id_produktu` (`id_produktu`);

--
-- Indexy pro tabulku `produkty`
--
ALTER TABLE `produkty`
  ADD PRIMARY KEY (`id`);

--
-- Indexy pro tabulku `role`
--
ALTER TABLE `role`
  ADD PRIMARY KEY (`id`);

--
-- Indexy pro tabulku `stav_objednavky`
--
ALTER TABLE `stav_objednavky`
  ADD PRIMARY KEY (`id`);

--
-- Indexy pro tabulku `uzivatele`
--
ALTER TABLE `uzivatele`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_role` (`id_role`);

--
-- AUTO_INCREMENT pro tabulky
--

--
-- AUTO_INCREMENT pro tabulku `objednavky`
--
ALTER TABLE `objednavky`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pro tabulku `polozky_objednavky`
--
ALTER TABLE `polozky_objednavky`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pro tabulku `produkty`
--
ALTER TABLE `produkty`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pro tabulku `role`
--
ALTER TABLE `role`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pro tabulku `stav_objednavky`
--
ALTER TABLE `stav_objednavky`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pro tabulku `uzivatele`
--
ALTER TABLE `uzivatele`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Omezení pro exportované tabulky
--

--
-- Omezení pro tabulku `objednavky`
--
ALTER TABLE `objednavky`
  ADD CONSTRAINT `objednavky_ibfk_1` FOREIGN KEY (`id_uzivatele`) REFERENCES `uzivatele` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `objednavky_ibfk_2` FOREIGN KEY (`id_stav`) REFERENCES `stav_objednavky` (`id`) ON UPDATE CASCADE;

--
-- Omezení pro tabulku `polozky_objednavky`
--
ALTER TABLE `polozky_objednavky`
  ADD CONSTRAINT `polozky_objednavky_ibfk_1` FOREIGN KEY (`id_produktu`) REFERENCES `produkty` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `polozky_objednavky_ibfk_2` FOREIGN KEY (`id_objednavky`) REFERENCES `objednavky` (`id`) ON UPDATE CASCADE;

--
-- Omezení pro tabulku `uzivatele`
--
ALTER TABLE `uzivatele`
  ADD CONSTRAINT `uzivatele_ibfk_1` FOREIGN KEY (`id_role`) REFERENCES `role` (`id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
