<?php
/*
 * FRONT Controller - jediný vstupní bod aplikace. Každý požadavek projde tudy.
 * Načte autoloader, nastaví chyby a bezpečné cookies session, spustí session a podle ?page= zavolá metodu příslušnho controlleru
 * controller pak použije modely (SQL) a na konci vloží view
 */

// kořen projektu; controllery přes něj vkládají šablony

const ROOT = __DIR__ . '/';

// autoloader: třídu App\X\Y načte ze souboru app/x/y.class.php, takže se nikde nepíše require pro každou třídu
require ROOT . 'app/core/autoloader.inc.php';

use App\Config\Config;
use App\Controller\RegisterController;
use App\Controller\LoginController;
use App\Controller\UvodController;
use App\Controller\PeceController;
use App\Controller\ZvireController;
use App\Controller\DnesController;
use App\Controller\RezervaceController;
use App\Controller\StatistikyController;
use App\Controller\UzivateleController;
use App\Controller\ProfilController;

error_reporting(E_ALL);
ini_set('display_errors', Config::DEBUG ? 1 : 0);

// zabezpečení session: server nepřijme cizí vymyšlené ID, ID se bere jen z cookie, cookie není čitelná z JS, samesite proti CSRF
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);

session_start();   // musí být před jakýmkoli výstupem; pak je dostupné pole $_SESSION

$page = $_GET['page'] ?? 'uvod';

switch ($page) {
    case 'uvod':
        (new UvodController())->uvod();
        break;
    case 'login':
        (new LoginController())->login();
        break;
    case 'logout':
        (new LoginController())->logout();
        break;
    case 'register':
        (new RegisterController())->register();
        break;
    case 'admin':
        (new PeceController())->sprava();
        break;
    case 'zvirata':
        (new ZvireController())->sprava();
        break;
    case 'statistiky':
        (new StatistikyController())->statistiky();
        break;
    case 'rezervace':
        (new RezervaceController())->rezervace();
        break;
    case 'dnes':
        (new DnesController())->dnes();
        break;
    case 'uzivatele':
        (new UzivateleController())->sprava();
        break;
    case 'profil':
        (new ProfilController())->profil();
        break;
    case 'zvire':
        (new ZvireController())->detail();
        break;
    default:
        http_response_code(404);
        echo 'Stránka nenalezena.';
}