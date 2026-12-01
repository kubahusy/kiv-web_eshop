-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Počítač: 127.0.0.1
-- Vytvořeno: Úte 01. pro 2026, 15:15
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
-- Struktura tabulky `kategorie`
--

CREATE TABLE `kategorie` (
  `id` int(11) NOT NULL,
  `nazev` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;

--
-- Vypisuji data pro tabulku `kategorie`
--

INSERT INTO `kategorie` (`id`, `nazev`) VALUES
(1, 'Volnočasová'),
(2, 'Sportovní'),
(3, 'Outdoorová'),
(4, 'Společenská'),
(5, 'Letní');

-- --------------------------------------------------------

--
-- Struktura tabulky `objednavky`
--

CREATE TABLE `objednavky` (
  `id` int(11) NOT NULL,
  `id_uzivatele` int(11) DEFAULT NULL,
  `id_stav` int(11) NOT NULL,
  `jmeno` varchar(50) NOT NULL,
  `prijmeni` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `datum_a_cas` datetime NOT NULL DEFAULT current_timestamp(),
  `adresa_doruceni` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;

--
-- Vypisuji data pro tabulku `objednavky`
--

INSERT INTO `objednavky` (`id`, `id_uzivatele`, `id_stav`, `jmeno`, `prijmeni`, `email`, `datum_a_cas`, `adresa_doruceni`) VALUES
(1, 4, 4, 'Tomáš', 'Dvořák', 'tomas.dvorak@seznam.cz', '2026-11-15 14:20:00', 'Americká 24, 301 00 Plzeň'),
(2, 4, 3, 'Tomáš', 'Dvořák', 'tomas.dvorak@seznam.cz', '2026-11-21 18:45:00', 'Americká 24, 301 00 Plzeň'),
(3, 5, 4, 'Lucie', 'Králová', 'lucie.kralova@gmail.com', '2026-11-18 10:12:00', 'Nádražní 118, 266 01 Beroun'),
(4, 5, 2, 'Lucie', 'Králová', 'lucie.kralova@gmail.com', '2026-11-23 09:30:00', 'Nádražní 118, 266 01 Beroun'),
(8, 2, 1, 'Petr', 'Novák', 'petr.novak@eshop.cz', '2026-11-24 14:29:44', 'Klatovská 8, 332 02 Starý Plzenec');

-- --------------------------------------------------------

--
-- Struktura tabulky `pohlavi`
--

CREATE TABLE `pohlavi` (
  `id` int(11) NOT NULL,
  `nazev` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;

--
-- Vypisuji data pro tabulku `pohlavi`
--

INSERT INTO `pohlavi` (`id`, `nazev`) VALUES
(1, 'Pánské'),
(2, 'Dámské'),
(3, 'Dětské');

-- --------------------------------------------------------

--
-- Struktura tabulky `polozky_objednavky`
--

CREATE TABLE `polozky_objednavky` (
  `id` int(11) NOT NULL,
  `id_objednavky` int(11) NOT NULL,
  `id_produktu` int(11) NOT NULL,
  `pocet` int(11) NOT NULL,
  `velikost` decimal(4,1) NOT NULL,
  `cena_za_kus` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;

--
-- Vypisuji data pro tabulku `polozky_objednavky`
--

INSERT INTO `polozky_objednavky` (`id`, `id_objednavky`, `id_produktu`, `pocet`, `velikost`, `cena_za_kus`) VALUES
(9, 1, 1, 1, 43.0, 2541.50),
(10, 1, 4, 1, 43.0, 2632.00),
(11, 2, 7, 1, 44.0, 4490.00),
(12, 3, 5, 1, 39.0, 2317.50),
(13, 3, 8, 1, 39.0, 3646.50),
(14, 4, 12, 2, 38.5, 1251.00),
(15, 8, 1, 1, 40.0, 2541.50);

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
  `img` varchar(250) NOT NULL,
  `sleva` int(11) NOT NULL DEFAULT 0,
  `id_kategorie` int(11) NOT NULL,
  `id_pohlavi` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;

--
-- Vypisuji data pro tabulku `produkty`
--

INSERT INTO `produkty` (`id`, `nazev`, `popis`, `cena`, `pocet`, `img`, `sleva`, `id_kategorie`, `id_pohlavi`) VALUES
(1, 'Nike Air Force 1 Low', '<p>Ikonické kožené volnočasové tenisky v čistě bílém provedení pro každodenní nošení.</p>', 2990.00, 10, 'volnocasova-nike-af1-bila-panska.jpg', 15, 1, 1),
(2, 'Converse Chuck Taylor All Star', 'Klasické červené plátěné tenisky s gumovou špičkou pro volný čas.', 1790.00, 20, 'volnocasova-converse-allstar-cervena-damska.jpg', 10, 1, 2),
(3, 'Vans Old Skool Kids', 'Odolné dětské skate tenisky s semišovým svrškem a vaflovou podrážkou.', 1390.00, 14, 'volnocasova-vans-oldskool-cerna-detska.jpg', 0, 1, 3),
(4, 'Nike Zoom Pegasus Red', 'Lehká pánská běžecká obuv s citlivým odpružením na silnici i ovál.', 3290.00, 10, 'sportovni-nike-pegasus-cervena-panska.jpg', 20, 2, 1),
(5, 'Nike Air Zoom Pastel', 'Dámské tréninkové tenisky s prodyšným svrškem pro běh i fitness.', 3090.00, 12, 'sportovni-nike-airzoom-pastel-damska.jpg', 25, 2, 2),
(6, 'Nike Air Max Junior', 'Sportovní dětské tenisky se vzduchovou bublinou v patě pro maximální pohodlí.', 1890.00, 16, 'sportovni-nike-airmax-zluta-detska.jpg', 10, 2, 3),
(7, 'Timberland Premium 6-Inch', 'Nepromokavé kožené outdoorové boty s robustní podrážkou do podzimního i zimního terénu.', 4490.00, 8, 'outdoorova-timberland-6inch-hneda-panska.jpg', 0, 3, 1),
(8, 'Dr. Martens Jadon Leather', 'Odolné dámské kotníkové kožené boty s výrazným vzorkem podrážky do města i přírody.', 4290.00, 7, 'outdoorova-drmartens-cerna-damska.jpg', 15, 3, 2),
(9, 'Bata Oxford Classic', 'Pánské společenské polobotky z hladké hovězí usně vhodné k obleku.', 2590.00, 9, 'spolecenska-bata-oxford-hneda-panska.jpg', 0, 4, 1),
(10, 'Vagabond Stiletto Pumps', 'Elegantní dámské společenské lodičky na jehlovém podpatku pro slavnostní příležitosti.', 2890.00, 6, 'spolecenska-vagabond-lodicky-damska.jpg', 20, 4, 2),
(11, 'Birkenstock Arizona EVA', 'Pánské letní dvou-páskové pantofle s anatomicky tvarovanou korkovou stélkou.', 1490.00, 22, 'letni-birkenstock-arizona-panska.jpg', 0, 5, 1),
(12, 'Rieker Strappy Sandals', '<p>Lehké dámské páskové sandály s měkkou stélkou ideální na horké letní dny.</p>', 1390.00, 18, 'letni-rieker-sandaly-damska.jpg', 5, 5, 2);

-- --------------------------------------------------------

--
-- Struktura tabulky `recenze`
--

CREATE TABLE `recenze` (
  `id` int(11) NOT NULL,
  `id_produktu` int(11) NOT NULL,
  `id_uzivatele` int(11) NOT NULL,
  `hodnoceni` tinyint(1) NOT NULL,
  `komentar` text DEFAULT NULL,
  `datum_a_cas` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;

--
-- Vypisuji data pro tabulku `recenze`
--

INSERT INTO `recenze` (`id`, `id_produktu`, `id_uzivatele`, `hodnoceni`, `komentar`, `datum_a_cas`) VALUES
(2, 1, 4, 5, 'Klasika, která nezklame. Kůže je pevná a na noze sedí perfektně hned od prvního obutí.', '2026-11-17 16:05:00'),
(3, 4, 4, 4, 'Velmi lehké a pohodlné na běhání po silnici, jen doporučuji vzít o půl čísla větší velikost.', '2026-11-18 19:40:00'),
(4, 5, 5, 5, 'Nádherná barva a super tlumení při cvičení v posilovně. Určitě koupím znovu.', '2026-11-20 11:15:00'),
(5, 8, 5, 4, 'Kvalitní zpracování, ze začátku se musí trochu rozchodit, ale pak drží skvěle.', '2026-11-21 20:10:00'),
(6, 1, 2, 2, NULL, '2026-11-24 14:46:15');

-- --------------------------------------------------------

--
-- Struktura tabulky `recenze_hlasy`
--

CREATE TABLE `recenze_hlasy` (
  `id` int(11) NOT NULL,
  `id_recenze` int(11) NOT NULL,
  `id_uzivatele` int(11) NOT NULL,
  `hlas` enum('like','dislike') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;

--
-- Vypisuji data pro tabulku `recenze_hlasy`
--

INSERT INTO `recenze_hlasy` (`id`, `id_recenze`, `id_uzivatele`, `hlas`) VALUES
(2, 2, 5, 'like'),
(3, 2, 3, 'like'),
(4, 4, 2, 'like'),
(5, 3, 3, 'dislike');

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
  `zadost_dodavatel` tinyint(1) NOT NULL DEFAULT 0,
  `uzivatelske_jmeno` varchar(50) NOT NULL,
  `jmeno` varchar(50) NOT NULL,
  `prijmeni` varchar(50) NOT NULL,
  `heslo` varchar(250) NOT NULL,
  `email` varchar(100) NOT NULL,
  `adresa` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_czech_ci;

--
-- Vypisuji data pro tabulku `uzivatele`
--

INSERT INTO `uzivatele` (`id`, `id_role`, `zadost_dodavatel`, `uzivatelske_jmeno`, `jmeno`, `prijmeni`, `heslo`, `email`, `adresa`) VALUES
(1, 5, 0, 'husakjak', 'Jakub', 'Husák', '$2y$10$.LD5eeeskbs7Sr3NWMCZ9.5qR.MPZZavMrSFSth5a62cdoLHCeTm2', 'jakub.husak@eshop.cz', NULL),
(2, 4, 0, 'admin_novak', 'Petr', 'Novák', '$2y$10$ef2g9zAr8/Nz0LKAgQzPfe8./cZP2WPs1ZHWHnTZmjmDHXjsADM5q', 'petr.novak@eshop.cz', NULL),
(3, 3, 0, 'klara_svobodova', 'Klára', 'Svobodová', '$2y$10$rtFgRbwIz61PpjL4yr4riuvGzyV/tQjQycYGpSyBkNIQ6T/AIlR0m', 'klara.svobodova@seznam.cz', NULL),
(4, 2, 0, 'tomas_dvorak', 'Tomáš', 'Dvořák', '$2y$10$zvBZlu38SNCsDW1daEYniO5ctpeA8oZuofdic2b72iQzswVwR0CgS', 'tomas.dvorak@seznam.cz', 'Americká 24, 301 00 Plzeň'),
(5, 2, 0, 'lucie_kralova', 'Lucie', 'Králová', '$2y$10$0jdEVd5AXOuSX/3lZy/zbOdVR2BiR2JZrAYU/n6Hc4rmWjhGOXQ.O', 'lucie.kralova@gmail.com', 'Nádražní 118, 266 01 Beroun');

--
-- Indexy pro exportované tabulky
--

--
-- Indexy pro tabulku `kategorie`
--
ALTER TABLE `kategorie`
  ADD PRIMARY KEY (`id`);

--
-- Indexy pro tabulku `objednavky`
--
ALTER TABLE `objednavky`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_uzivatele` (`id_uzivatele`),
  ADD KEY `id_stav` (`id_stav`);

--
-- Indexy pro tabulku `pohlavi`
--
ALTER TABLE `pohlavi`
  ADD PRIMARY KEY (`id`);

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
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_kategorie` (`id_kategorie`),
  ADD KEY `id_pohlavi` (`id_pohlavi`);

--
-- Indexy pro tabulku `recenze`
--
ALTER TABLE `recenze`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unikatni_recenze` (`id_produktu`,`id_uzivatele`),
  ADD KEY `id_uzivatele` (`id_uzivatele`);

--
-- Indexy pro tabulku `recenze_hlasy`
--
ALTER TABLE `recenze_hlasy`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unikatni_hlas` (`id_recenze`,`id_uzivatele`),
  ADD KEY `id_uzivatele` (`id_uzivatele`);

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
-- AUTO_INCREMENT pro tabulku `kategorie`
--
ALTER TABLE `kategorie`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pro tabulku `objednavky`
--
ALTER TABLE `objednavky`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT pro tabulku `pohlavi`
--
ALTER TABLE `pohlavi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pro tabulku `polozky_objednavky`
--
ALTER TABLE `polozky_objednavky`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT pro tabulku `produkty`
--
ALTER TABLE `produkty`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT pro tabulku `recenze`
--
ALTER TABLE `recenze`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT pro tabulku `recenze_hlasy`
--
ALTER TABLE `recenze_hlasy`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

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
-- Omezení pro tabulku `produkty`
--
ALTER TABLE `produkty`
  ADD CONSTRAINT `produkty_ibfk_1` FOREIGN KEY (`id_kategorie`) REFERENCES `kategorie` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `produkty_ibfk_2` FOREIGN KEY (`id_pohlavi`) REFERENCES `pohlavi` (`id`) ON UPDATE CASCADE;

--
-- Omezení pro tabulku `recenze`
--
ALTER TABLE `recenze`
  ADD CONSTRAINT `recenze_ibfk_1` FOREIGN KEY (`id_produktu`) REFERENCES `produkty` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `recenze_ibfk_2` FOREIGN KEY (`id_uzivatele`) REFERENCES `uzivatele` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Omezení pro tabulku `recenze_hlasy`
--
ALTER TABLE `recenze_hlasy`
  ADD CONSTRAINT `recenze_hlasy_ibfk_1` FOREIGN KEY (`id_recenze`) REFERENCES `recenze` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `recenze_hlasy_ibfk_2` FOREIGN KEY (`id_uzivatele`) REFERENCES `uzivatele` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Omezení pro tabulku `uzivatele`
--
ALTER TABLE `uzivatele`
  ADD CONSTRAINT `uzivatele_ibfk_1` FOREIGN KEY (`id_role`) REFERENCES `role` (`id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
