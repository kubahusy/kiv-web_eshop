-- Destrukční skript pro databázi `eshop`
SET FOREIGN_KEY_CHECKS = 0;

USE `eshop`;

DROP TABLE IF EXISTS `recenze_hlasy`;
DROP TABLE IF EXISTS `recenze`;
DROP TABLE IF EXISTS `polozky_objednavky`;
DROP TABLE IF EXISTS `objednavky`;
DROP TABLE IF EXISTS `produkty`;
DROP TABLE IF EXISTS `uzivatele`;
DROP TABLE IF EXISTS `stav_objednavky`;
DROP TABLE IF EXISTS `role`;
DROP TABLE IF EXISTS `pohlavi`;
DROP TABLE IF EXISTS `kategorie`;

DROP DATABASE IF EXISTS `eshop`;

SET FOREIGN_KEY_CHECKS = 1;