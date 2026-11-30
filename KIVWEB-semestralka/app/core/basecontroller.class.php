<?php

namespace App\Core;

use App\Model\UzivatelModel;

abstract class BaseController{
    private static bool $overeno = false;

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

    protected function jeZamestnanec(): bool {
        $user = $this->user();
        return $user !== null && $user['role'] !== 'navstevnik';
    }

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

    protected function csrfToken(): string {
        if(empty($_SESSION['csrf'])){
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    protected function csrfPlatny(): bool {
        $token = $_POST["csrf"] ?? '';
        return is_string($token) && hash_equals($this->csrfToken(), $token);
    }

    protected function overCsrf(): void {
        $token = $_POST["csrf"] ?? '';
        if (!is_string($token) || !hash_equals($this->csrfToken(), $token)) {
            http_response_code(400);
            exit('Neplatný požadavek (chybí bezpečnostní token). Načtěte stránku znovu');
        }
    }

    protected function vyzadatAdmina(): void {
        $this->vyzadatRoli(['admin', 'superadmin']);
    }

    protected function razeniZAdresy(array $povolene): array {
        $razeni = is_string($_GET['razeni'] ?? null) ? $_GET['razeni'] : '';
        $smer = ($_GET['smer'] ?? '') === 'desc' ? 'desc' : 'asc';
        return [isset($povolene[$razeni]) ? $razeni : '', $smer];
    }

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