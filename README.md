# E-shop s obuví — Semestrální práce KIV/WEB

Webová aplikace internetového obchodu s obuví vytvořená jako semestrální práce z předmětu **KIV/WEB** na FAV ZČU v Plzni. Aplikace je napsána v objektovém PHP 8 podle architektury **MVC (Model-View-Controller)** bez použití externích backendových frameworků.

## Uživatelské role a funkce

* **Neregistrovaný návštěvník:** prohlížení katalogu obuvi, živé filtrování (podle kategorie, cílové skupiny a dynamického cenového rozptylu), detail produktu, nákupní košík a vytvoření objednávky.
* **Registrovaný zákazník:** správa profilu a adresy, přehled vlastních objednávek, hodnocení zakoupených produktů (1–5 hvězdiček + komentář) a hlasování o užitečnosti recenzí.
* **Dodavatel:** správa produktů (přidávání, úprava a mazání obuvi, WYSIWYG editor Quill, nahrávání fotografií) a správa objednávek včetně změny jejich stavů.
* **Administrátor:** moderování (mazání) recenzí a správa zákazníků a dodavatelů (schvalování žádostí o roli dodavatele).
* **Superadmin:** přehled všech uživatelů, zakládání nových účtů a změna uživatelských rolí.

## Použité technologie

* **Backend:** PHP 8.x (vlastní PSR-4 autoloader, PDO, transakce)
* **Databáze:** MySQL / MariaDB (`utf8mb4_czech_ci`)
* **Frontend:** HTML5, CSS3, Bootstrap 5.3, JavaScript (Fetch API / AJAX), Quill.js

## Struktura projektu

* `index.php` – vstupní bod aplikace (směrování požadavků)
* `models/` – datová vrstva a komunikace s databází (`DatabaseModel`, `ProductModel`, `OrderModel`, `ReviewModel`, `UserModel`)
* `controllers/` – aplikační logika a kontrola oprávnění (`ProductController`, `CartController`, `UserController`, `SupplierController`, `AdminController`, `SuperAdminController`)
* `views/` – HTML/PHP šablony rozdělené podle rolí a společný layout (`header.php`, `footer.php`)
* `assets/` – vlastní CSS styly (`style.css`)
* `uploads/` – obrázky produktů a logo e-shopu
* `create_db.sql` – SQL skript pro vytvoření struktury databáze a naplnění testovacími daty
* `drop_db.sql` – SQL skript pro odstranění databázových tabulek

## Instalace a spuštění

1. Nakopírujte projekt do kořenového adresáře webového serveru (např. `htdocs/eshop` v XAMPP).
2. V phpMyAdmin vytvořte databázi `eshop` (`utf8mb4_czech_ci`) a naimportujte soubor `create_db.sql` *(pro vyčištění a odstranění databáze lze použít `drop_db.sql`)*.
3. V případě potřeby upravte přístupové údaje k databázi v souboru `models/DatabaseModel.php`.
4. Ověřte, že složka `uploads/` má práva pro zápis.
5. Otevřete aplikaci v prohlížeči na adrese `http://localhost/eshop/index.php`.

## Testovací účty

Pro otestování jednotlivých uživatelských rolí jsou v databázi předpřipraveny následující účty:

| Role | Uživatelské jméno | E-mail | Heslo |
| :--- | :--- | :--- | :--- |
| **Superadmin** | `husakjak` | `jakub.husak@eshop.cz` | `Heslo123` |
| **Administrátor** | `admin_novak` | `petr.novak@eshop.cz` | `Heslo123` |
| **Dodavatel** | `klara_svobodova` | `klara.svobodova@seznam.cz` | `Heslo123` |
| **Zákazník** | `tomas_dvorak` | `tomas.dvorak@seznam.cz` | `Heslo123` |
| **Zákazník** | `lucie_kralova` | `lucie.kralova@gmail.com` | `Heslo123` |

## Autor

**Jakub Husák** — KIV/WEB (2026)