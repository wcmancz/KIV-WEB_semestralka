<?php

namespace App\Core;

use App\Model\UzivatelModel;

/**
 * Společný předek všech controllerů: přihlášený uživatel, kontrola rolí, CSRF ochrana, řazení a stránkování
 * co potřebuje víc než jeden controller, je tady na jednom místě
 */
abstract class BaseController{
    // aby se databáze na ověření účtu ptala jen jednou za požadavek, i když se user() volá víckrát
    private static bool $overeno = false;

    /**
     * Přihlášený uživatel ze session (nebo null). Při prvním volání v požadavku ověří v databázi, že účet pořád existuje a že není zablokovaný a obnoví roli
     * díky tomu se změna role či blokace projeví hned, ne až po novém přihlášení
     */
    protected function user(): ?array {
        if (!isset($_SESSION['user'])) {
            return null;
        }
        if (!self::$overeno) {
            self::$overeno = true;
            $stav = (new UzivatelModel())->stav((int) $_SESSION['user']['id']);
            if ($stav === null) {
                unset($_SESSION['user']);
                $_SESSION['flash_chyba'] = 'Váš účet už neexistuje.';
                header('Location: index.php?page=login');
                exit;
            }
            if ((int) $stav['blokovany'] === 1) {
                unset($_SESSION['user']);
                $_SESSION['flash_chyba'] = 'Váš účet byl zablokován. Obraťte se na správce.';
                header('Location: index.php?page=login');
                exit;
            }
            $_SESSION['user']['role'] = $stav['role_zam'];
        }
        return $_SESSION['user'];
    }

    // je přihlášený a má jinou roli než návštěvník?
    protected function jeZamestnanec(): bool {
        $user = $this->user();
        return $user !== null && $user['role'] !== 'navstevnik';
    }

    // pustí dál jen uvedené role; nepřihlášeného pošle na přihlášení, přihlášeného bez práva na chybovou stránku
    protected function vyzadatRoli(array $povoleneRole): void {
        $user = $this->user();

        if ($user === null) {
            header("location: index.php?page=login");
            exit;
        }

        if (!in_array($user['role'], $povoleneRole, true)) {
            http_response_code(403);
            require ROOT . 'app/view/error/403.php';
            exit;
        }
    }

    // CSRF token: náhodný řetězec v session, který musí přijít zpět s každým formulářem (hidden pole csrf). Cizí web ho nezná
    protected function csrfToken(): string {
        if(empty($_SESSION['csrf'])){
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    // vrací true/false, zda poslaný token odpovídá (hash_equals porovnává v konstatním čase)
    protected function csrfPlatny(): bool {
        $token = $_POST["csrf"] ?? '';
        return is_string($token) && hash_equals($this->csrfToken(), $token);
    }

    // jako csrfPlatny, ale při neplatném tokenu rovnou skočí na chybovou stránku
    protected function overCsrf(): void {
        $token = $_POST["csrf"] ?? '';
        if (!is_string($token) || !hash_equals($this->csrfToken(), $token)) {
            http_response_code(400);
            exit('Neplatný požadavek (chybí bezpečnostní token). Načtěte stránku znovu');
        }
    }

    // jen admin/superadmin
    protected function vyzadatAdmina(): void {
        $this->vyzadatRoli(['admin', 'superadmin']);
    }

    /**
     * Společná validace osobních údajů (profil i úprava adminem). $d = jmeno, prijmeni, email a případně login.
     * $loginSeKontroluje = true jen když se login mění (admin). Vrací pole chyb podle políček; e-mail a login musí být unikátní
     * mezi ostatními uživateli.
     */
    protected function chybyUdaju(array $d, int $idUzivatele, bool $loginSeKontroluje, bool $prijmeniPovinne): array {
        $chyby = [];
        $model = new UzivatelModel();

        if ($d['jmeno'] === '' || mb_strlen($d['jmeno']) > 50) {
            $chyby['jmeno'] = 'Jméno musí mít 1 až 50 znaků.';
        }
        if (mb_strlen($d['prijmeni']) > 50 || ($prijmeniPovinne && $d['prijmeni'] === '')) {
            $chyby['prijmeni'] = $prijmeniPovinne ? 'Příjmení musí mít 1 až 50 znaků.' : 'Příjmení smí mít nejvýše 50 znaků.';
        }
        if ($d['email'] === '' || mb_strlen($d['email']) > 100 || !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            $chyby['email'] = 'Zadejte platný e-mail (nejvýše 100 znaků).';
        } elseif ($model->emailPouzivaJiny($d['email'], $idUzivatele)) {
            $chyby['email'] = 'Tento e-mail už používá jiný účet.';
        }
        if ($loginSeKontroluje) {
            if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $d['login'])) {
                $chyby['login'] = 'Přihlašovací jméno má mít 3 až 50 znaků (písmena bez diakritiky, čísla, tečka, pomlčka a podtržítko).';
            } elseif ($model->loginPouzivaJiny($d['login'], $idUzivatele)) {
                $chyby['login'] = 'Toto přihlašovací jméno je už obsazené.';
            }
        }
        return $chyby;
    }

    // řazení z adresy: sloupec vezme jen z $povolene, směr je asc nebo dsc
    // vrací sloubec nebo ''
    protected function razeniZAdresy(array $povolene): array {
        $razeni = is_string($_GET['razeni'] ?? null) ? $_GET['razeni'] : '';
        $smer = ($_GET['smer'] ?? '') === 'desc' ? 'desc' : 'asc';
        return [isset($povolene[$razeni]) ? $razeni : '', $smer];
    }

    // hlavičky tabulky s odkazy na řazení
    // $adresa(strana, razeni, smer) slozi odkaz
    protected function hlavickyRazeni(array $sloupce, string $razeni, string $smer, callable $adresa): array {
        $hlavicky = [];
        foreach ($sloupce as $klic => $text) {
            $razenoTed = $razeni === $klic;
            $dalsiSmer = ($razenoTed && $smer === 'asc') ? 'desc' : 'asc';
            $hlavicky[$klic] = [
                'text'    => $text,
                'url'     => $adresa(1, $klic, $dalsiSmer),
                'ikona'   => $razenoTed ? ($smer === 'asc' ? 'fa-sort-up' : 'fa-sort-down') : 'fa-sort',
                'aria'    => $razenoTed ? ($smer === 'asc' ? 'ascending' : 'descending') : 'none',
                'aktivni' => $razenoTed,
            ];
        }
        return $hlavicky;
    }

    // pro komponentu strankovani.php
    protected function strankovani(int $celkem, int $naStranu, int $pozadovana, callable $adresa): array {
        $stran = max(1, (int) ceil($celkem / $naStranu));
        $strana = min(max(1, $pozadovana), $stran);
        $stranky = [];
        $minule = 0;
        for ($i = 1; $i <= $stran; $i++) {
            if ($i === 1 || $i === $stran || abs($i - $strana) <= 2) {
                if ($i - $minule > 1) {
                    $stranky[] = ['cislo' => null, 'url' => '', 'aktualni' => false];   // mezera „…“
                }
                $stranky[] = ['cislo' => $i, 'url' => $adresa($i), 'aktualni' => $i === $strana];
                $minule = $i;
            }
        }
        return [
            'celkem'    => $celkem,
            'stran'     => $stran,
            'strana'    => $strana,
            'offset'    => ($strana - 1) * $naStranu,
            'od'        => $celkem > 0 ? ($strana - 1) * $naStranu + 1 : 0,
            'do'        => min($strana * $naStranu, $celkem),
            'stranky'   => $stranky,
            'predchozi' => $strana > 1 ? $adresa($strana - 1) : null,
            'dalsi'     => $strana < $stran ? $adresa($strana + 1) : null,
        ];
    }
}