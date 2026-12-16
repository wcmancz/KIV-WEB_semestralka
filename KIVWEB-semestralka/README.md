# Zoologická zahrada Domažlice

Semestrální práce z předmětu **KIV/WEB**.
Autor: Nam Hoang (A25B0245P), hoangn@students.zcu.cz

Webová aplikace zoologické zahrady: evidence zvířat a pavilonů, přidělování péče zaměstnancům,
hlášení problémů u zvířat (i s fotografií) a rezervace komentovaných prohlídek pro návštěvníky.
Aplikace je napsaná v čistém PHP 8.3 (bez frameworku) podle vzoru MVC, databáze je MySQL / MariaDB
(přístup přes PDO), vzhled zajišťuje Bootstrap 5.

Podrobný popis architektury, technologií a adresářů je v přiložené dokumentaci (PDF).

---

## Požadavky

- PHP 8.3 s rozšířením `pdo_mysql`
- MySQL 8 nebo MariaDB
- Apache (Laragon, XAMPP apod.), nebo Docker

## Instalace

### Varianta A: Laragon / XAMPP (localhost)

1. Složku projektu zkopíruj do kořene webserveru (u Laragonu `C:\laragon\www\`).
2. Vytvoř prázdnou databázi `zvirata` s kódováním `utf8mb4` (v HeidiSQL nebo phpMyAdminu).
3. Do ní naimportuj skript `sql/zvirata.sql` (obsahuje tabulky, pohledy i testovací data).
4. V souboru `app/config/config.class.php` nastav připojení k databázi
   (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`). Výchozí hodnoty jsou `127.0.0.1`,
   `zvirata`, `root` a heslo `root`.
5. Otevři v prohlížeči `http://localhost/<název složky projektu>/`.

Pokud import hlásí neznámou collation `utf8mb4_0900_ai_ci` (starší MariaDB), nahraď ji v souboru
`sql/zvirata.sql` za `utf8mb4_unicode_ci`.

### Varianta B: Docker

```
docker compose up --build
```

Aplikace poběží na `http://localhost:8080`. Databázi (MySQL 8.4) vytvoří kontejner sám a při prvním
spuštění do ní naimportuje `sql/zvirata.sql`. Připojení pro kontejner je v `docker/config.class.php`
(uživatel `zoo`, heslo `zoo_heslo`). Reset databáze: `docker compose down -v`.

---

## Výchozí uživatelé

| Role | Login | Heslo |
| --- | --- | --- |
| Superadmin | `nam` | heslo1234 |
| Admin | `jan` | [doplnit] |
| Zaměstnanec | `petr` | [doplnit] |
| Brigádník | `ondrej`, `marie` | [doplnit] |
| Návštěvník | `navstevnik4`, `hoangn` | [doplnit] |

Nepřihlášený návštěvník si může vytvořit vlastní účet přes **Registrace**.

## Role a oprávnění

| Role | Co smí |
| --- | --- |
| Nepřihlášený | prohlíží zvířata, registruje se |
| Návštěvník | vytváří a ruší vlastní rezervace prohlídek, upravuje svůj profil |
| Brigádník | stránka Dnes, hlášení problémů, schvalování, zahajování a dokončování rezervací |
| Zaměstnanec | navíc zamítá rezervace, spravuje zvířata, vidí statistiky, řeší problémy |
| Admin | navíc spravuje péči a uživatele (role, blokování, úprava údajů, mazání) |
| Superadmin | totéž co admin a navíc spravuje adminy |

---

## Adresářová struktura

| Cesta | Obsah |
| --- | --- |
| `index.php` | jediný vstupní soubor (front controller): podle parametru `?page=` zavolá controller |
| `app/config/` | konfigurace: připojení k databázi, příznak `DEBUG` |
| `app/core/` | jádro: `autoloader.inc.php`, `database.class.php` (obal nad PDO), `basecontroller.class.php` |
| `app/controller/` | controllery: úvod, přihlášení, registrace, profil, Dnes, péče, zvířata, rezervace, statistiky, uživatelé |
| `app/model/` | modely: jediné místo, kde se píše SQL (uživatelé, zaměstnanci, zvířata, péče, problémy, rezervace, statistiky) |
| `app/view/` | šablony stránek; `admin/` (správa), `components/` (menu, patička, řazení, stránkování), `error/` (chyba 403) |
| `assets/css/` | `style.css`: vlastní styly, tabulky na mobilu jako karty |
| `assets/vendor/` | knihovny Bootstrap 5 a Font Awesome |
| `sql/` | `zvirata.sql`: skript pro vytvoření databáze včetně testovacích dat |
| `uploads/problemy/` | nahrané fotografie k problémům u zvířat; `uploads/.htaccess` zakazuje spouštění skriptů |
| `docker/` | konfigurace pro Docker: `apache.conf`, `php.ini`, `config.class.php` |
| `Dockerfile`, `docker-compose.yml` | sestavení a spuštění aplikace a databáze v Dockeru |
| `package.json` | seznam front-end knihoven (Bootstrap, Font Awesome) |

## Poznámky

- Hesla jsou v databázi uložena jako hash (bcrypt, `password_hash`).
- Nahrávání fotografií (JPG, PNG, WebP do 5 MB) je u detailu zvířete při hlášení problému.
- Pro ostrý provoz je v `app/config/config.class.php` nastaven `DEBUG = false`.
