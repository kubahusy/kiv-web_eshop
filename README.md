# Webový e-shop s obuví (KIV/WEB)

Semestrální práce z předmětu **KIV/WEB (Webové aplikace)** na Fakultě aplikovaných věd Západočeské univerzity v Plzni. Téma vychází ze standardního zadání předmětu (varianta **Objednávkový systém**), aplikovaného na katalog, objednávání a správu sortimentu obuvi.

- **Repozitář:** https://github.com/kubahusy/kiv-web_eshop

## Hlavní funkce aplikace

- **Nepřihlášený uživatel:** Prohlížení a živé filtrování katalogu obuvi (podle kategorie, cílové skupiny a maximální ceny), práce s nákupním košíkem s volbou velikosti, odeslání objednávky bez registrace, registrace nového účtu (s možností požádat o roli dodavatele).
- **Zákazník (konzument):** Předvyplnění doručovacích údajů v košíku, úprava a smazání vlastního profilu, přehled historie objednávek (včetně položek, zvolených velikostí a data objednání), hodnocení zakoupeného zboží (1–5 hvězdiček + komentář) a hlasování o užitečnosti recenzí (*like* / *dislike*).
- **Dodavatel:** Kompletní správa produktů (přidávání, úprava a mazání obuvi, nahrávání fotografií, formátovaný popis přes WYSIWYG editor), přehled počtu prodaných kusů u jednotlivých produktů a správa objednávek včetně změny jejich stavu.
- **Administrátor:** Moderování zákaznických recenzí (mazání nevhodných příspěvků), schvalování či zamítání žádostí o roli dodavatele, změna rolí a mazání účtů zákazníků i dodavatelů.
- **Superadmin:** Plná správa uživatelských účtů včetně zakládání nových účtů s libovolnou přiřaditelnou rolí, změny rolí a mazání účtů.

## Použité technologie a zabezpečení

- **Backend:** PHP 8.2+ (vlastní MVC architektura, autoloader podle standardu PSR-4, správa relací přes `session`).
- **Databáze:** MySQL / MariaDB (kódování `utf8_czech_ci`, úložiště InnoDB), komunikace přes rozhraní **PDO** s připravenými dotazy (`ATTR_EMULATE_PREPARES => false`) a databázovými transakcemi.
- **Frontend a responzivita:** HTML5, CSS3, **Bootstrap 5.3** (responzivní mřížka karet v katalogu, sbalitelná navigace, modální okna, responzivní tabulky `table-responsive`).
- **Asynchronní komunikace (AJAX):** JavaScript ES6 + **Fetch API** pro živé filtrování katalogu včetně dynamického přepočtu cenového rozsahu a pro okamžité hlasování o recenzích.
- **WYSIWYG editor:** **Quill.js 1.3** v rozhraní dodavatele pro úpravu popisu obuvi.
- **Zabezpečení:** Hashování hesel algoritmem **Bcrypt** (`password_hash()`), ochrana proti SQL Injection (PDO prepared statements) a XSS (`htmlspecialchars()` + serverová sanitizace HTML z Quill.js), validace nahrávaných obrázků pomocí `fileinfo` (kontrola MIME typu JPG/PNG/WEBP a limit velikosti 5 MB).

## Adresářová struktura

```text
kiv-web_eshop/
├── assets/
│   └── style.css          # Vlastní kaskádové styly doplňující Bootstrap
├── controllers/           # Aplikační kontrolery (Product, Cart, User, Supplier, Admin, SuperAdmin)
├── db/
│   ├── create_db.sql      # Inicializační SQL skript (vytvoření DB, tabulek a testovacích dat)
│   └── drop_db.sql        # SQL skript pro kompletní odstranění databáze
├── doc/
│   ├── dokumentace.pdf    # Finální technická dokumentace v PDF
│   ├── dokumentace.tex    # Zdrojový kód dokumentace v LaTeXu
│   ├── er_diagram.pdf     # ER diagram relační databáze
│   └── FAV_cmyk.pdf       # Logo fakulty pro titulní stranu
├── models/                # Databázové modely (Database, Product, Order, User, Review)
├── uploads/               # Úložiště nahraných fotografií produktů a loga e-shopu
├── views/                 # Prezentační šablony (layouts/, admin/, supplier/, superadmin/ a veřejné stránky)
├── index.php              # Jednotný vstupní bod aplikace (Front Controller) a PSR-4 autoloader
└── README.md              # Základní dokumentace repozitáře
```

## Požadavky a instalace

### Požadavky na prostředí
- Webový server s podporou **PHP 8.2+** (např. XAMPP) a povolenými rozšířeními **`pdo_mysql`** a **`fileinfo`**.
- Databázový server **MySQL** nebo **MariaDB**.
- Aplikace běží lokálně a **nevyužívá žádné externí služby ani API třetích stran** vyžadující přístupové údaje (knihovny Bootstrap 5.3 a Quill.js 1.3 jsou načítány z veřejných CDN).

### Postup zprovoznění
1. Nakopírujte obsah repozitáře do kořenového adresáře webového serveru (např. `htdocs/kiv-web_eshop/`) a ověřte práva zápisu pro složku `uploads/`.
2. Importujte skript `db/create_db.sql` (např. přes phpMyAdmin). Skript sám vytvoří databázi `eshop`, vygeneruje všech 10 tabulek včetně cizích klíčů a vloží výchozí testovací data (databázi není nutné předem zakládat ručně; pro její smazání slouží `db/drop_db.sql`).
3. V případě potřeby upravte přihlašovací údaje k databázi v souboru `models/DatabaseModel.php` (výchozí nastavení pro lokální vývoj v XAMPP: hostitel `localhost`, databáze `eshop`, uživatel `root`, prázdné heslo).
4. Otevřete aplikaci v prohlížeči na adrese: `http://localhost/kiv-web_eshop/`

## Výchozí testovací účty

Všechny výchozí účty vytvořené skriptem `db/create_db.sql` mají nastaveno heslo **`Heslo123`**:

| Role | Uživatelské jméno | E-mail | Heslo |
| :--- | :--- | :--- | :--- |
| **Superadmin** | `husakjak` | `jakub.husak@eshop.cz` | `Heslo123` |
| **Administrátor** | `admin_novak` | `petr.novak@eshop.cz` | `Heslo123` |
| **Dodavatel** | `klara_svobodova` | `klara.svobodova@seznam.cz` | `Heslo123` |
| **Zákazník** | `tomas_dvorak` | `tomas.dvorak@seznam.cz` | `Heslo123` |
| **Zákazník** | `lucie_kralova` | `lucie.kralova@gmail.com` | `Heslo123` |