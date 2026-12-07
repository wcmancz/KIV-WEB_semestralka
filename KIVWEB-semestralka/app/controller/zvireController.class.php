<?php

namespace App\Controller;

use App\Core\BaseController;
use App\Model\ProblemModel;
use App\Model\ZvireModel;

/**
 * Dvě stránky o zvířatech:
 *  detail()  – index.php?page=zvire&id=...  detail zvířete, hlášení a řešení problémů (všichni zaměstnanci),
 *  sprava()  – index.php?page=zvirata       přidání, úprava a odebrání zvířat (zaměstnanec a výš).
 */
class ZvireController extends BaseController
{
    /** Detail zvířete + akce pridat_problem (i brigádník) a vyresit_problem (brigádník ne). */
    public function detail(): void
    {
        $this->vyzadatRoli(['superadmin', 'admin', 'zamestnanec', 'brigadnik']);
        $user = $this->user();

        $id = (int) ($_GET['id'] ?? 0);
        $zvire = (new ZvireModel())->detail($id);
        if ($zvire === null) {
            http_response_code(404);
            exit('Zvíře nenalezeno.');
        }

        $problemy = new ProblemModel();

        $uspech = $_SESSION['flash'] ?? '';
        $chybaAkce = $_SESSION['flash_chyba'] ?? '';
        unset($_SESSION['flash'], $_SESSION['flash_chyba']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->overCsrf();

            switch ($_POST['akce'] ?? '') {
                case 'pridat_problem':
                    $typ = (int) ($_POST['id_typ_problemu'] ?? 0);
                    $nazevTypu = $problemy->nazevTypu($typ);
                    if ($nazevTypu === null) {
                        $this->presmerujNaDetail($id, null, 'Vyberte typ problému ze seznamu.');
                    }
                    // U typu „Ostatní“ je popis povinný, u ostatních typů se ignoruje.
                    $popis = null;
                    if ($nazevTypu === 'Ostatní') {
                        $popis = trim((string) ($_POST['popis'] ?? ''));
                        if ($popis === '' || mb_strlen($popis) > 255) {
                            $this->presmerujNaDetail($id, null, 'U typu „Ostatní“ popište problém (1 až 255 znaků).');
                        }
                    }
                    // Stejný otevřený problém se nehlásí dvakrát.
                    if ($problemy->existujeOtevreny($id, $typ, $popis)) {
                        $this->presmerujNaDetail($id, null, 'Tento problém už je u zvířete nahlášen a zatím není vyřešený.');
                    }
                    // Volitelná fotka k problému: nejdřív se zkontroluje, teprve pak uloží na disk.
                    $foto = null;
                    $chybaFoto = null;
                    if (self::bylaVybranaFotka()) {
                        $foto = $this->ulozFotku($chybaFoto);
                        if ($foto === null) {
                            $this->presmerujNaDetail($id, null, $chybaFoto);
                        }
                    }
                    try {
                        $problemy->pridat($id, $typ, (int) $user['id'], $popis, $foto);
                    } catch (\Throwable $e) {
                        if ($foto !== null) {
                            @unlink(ROOT . self::SLOZKA_FOTEK . $foto);   // zápis do databáze selhal: soubor nenecháváme ležet
                        }
                        throw $e;
                    }
                    $this->presmerujNaDetail($id, 'Problém byl nahlášen.');
                    break;

                case 'vyresit_problem':
                    $this->vyzadatRoli(['superadmin', 'admin', 'zamestnanec']);   // brigádník problém jen nahlásí
                    $ok = $problemy->vyresit((int) ($_POST['id_problemu'] ?? 0), $id);
                    $this->presmerujNaDetail($id, $ok ? 'Problém byl označen jako vyřešený.' : null, $ok ? null : 'Problém se nepodařilo označit jako vyřešený.');
                    break;

                default:
                    http_response_code(400);
                    exit('Neznámá akce');
            }
        }

        $typyProblemu = $problemy->typy();
        $otevrene = $problemy->otevrene($id);
        $vyresene = $problemy->vyresene($id);

        // Brigádník problém jen nahlásí; vyřešit ho smí zaměstnanec a výš.
        $muzeVyresit = $user['role'] !== 'brigadnik';

        $csrf = $this->csrfToken();
        // Odkaz „Zpět“ vede tam, odkud uživatel přišel (správa péče, zvířata, dnes, statistiky).
        [$zpetUrl, $zpetText, $aktivni] = $this->kamZpet();
        require ROOT . 'app/view/zvire.php';
    }

    // Složka pro nahrané fotky problémů (relativně ke kořeni projektu) a pravidla pro upload.
    public const SLOZKA_FOTEK = 'uploads/problemy/';
    private const FOTO_MAX_BAJTU = 5 * 1024 * 1024;                                              // 5 MB
    private const FOTO_TYPY = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];   // povolené MIME typy => přípona

    /** Odeslal uživatel nějaký soubor? (pole je v $_FILES vždy, i když nic nevybral – pak má chybu UPLOAD_ERR_NO_FILE) */
    private static function bylaVybranaFotka(): bool
    {
        return isset($_FILES['foto']) && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    }

    /**
     * Zkontroluje a uloží nahranou fotku. Vrací název uloženého souboru, nebo null a v $chyba text chyby.
     * Kontroly: úspěšný upload, velikost, skutečný obsah je obrázek (typ se zjišťuje z obsahu souboru, ne z názvu ani z hlavičky
     * od prohlížeče, které jdou podvrhnout), povolený formát. Soubor dostane náhodný název, původní se nepoužije vůbec.
     */
    private function ulozFotku(?string &$chyba): ?string
    {
        $f = $_FILES['foto'];
        if (!is_array($f) || is_array($f['error'] ?? null)) {
            $chyba = 'Fotku se nepodařilo nahrát.';
            return null;
        }
        if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) {
            $chyba = 'Fotka je příliš velká (nejvýše 5 MB).';
            return null;
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            $chyba = 'Fotku se nepodařilo nahrát.';
            return null;
        }
        if ($f['size'] > self::FOTO_MAX_BAJTU) {
            $chyba = 'Fotka je příliš velká (nejvýše 5 MB).';
            return null;
        }
        $info = @getimagesize($f['tmp_name']);              // false, pokud to není obrázek
        $pripona = $info !== false ? (self::FOTO_TYPY[$info['mime']] ?? null) : null;
        if ($pripona === null) {
            $chyba = 'Povolené jsou jen obrázky JPG, PNG a WebP.';
            return null;
        }

        $slozka = ROOT . self::SLOZKA_FOTEK;
        if (!is_dir($slozka) && !mkdir($slozka, 0755, true) && !is_dir($slozka)) {
            $chyba = 'Fotku se nepodařilo uložit.';
            return null;
        }
        $nazev = bin2hex(random_bytes(16)) . '.' . $pripona;
        if (!move_uploaded_file($f['tmp_name'], $slozka . $nazev)) {
            $chyba = 'Fotku se nepodařilo uložit.';
            return null;
        }
        return $nazev;
    }

    /** Stránky, ze kterých se na detail chodí, a text odkazu „zpět“ pro každou z nich. */
    // Povolené zdrojové stránky: klíč = ?page=, hodnota = [text odkazu, aktivní položka navbaru].
    private const ODKUD = [
        'admin'      => ['Zpět na správu péče', 'sprava'],
        'zvirata'    => ['Zpět na zvířata', 'zvirata'],
        'dnes'       => ['Zpět na dnešní přehled', 'dnes'],
        'statistiky' => ['Zpět na statistiky', 'statistiky'],
    ];

    /**
     * Zjistí, kam má vést „Zpět“. Při otevření detailu (GET) se podívá na Referer: pokud je z našeho webu a z povolené stránky, uloží
     * celý odkaz (s filtrem a stránkou) do session. Po odeslání formuláře na detailu (POST) se zapamatovaná adresa jen znovu použije.
     * Vrací [adresa, text, klíč aktivní položky menu]; jinak výchozí návrat na přehled.
     */
    private function kamZpet(): array
    {
        $vychozi = ['index.php', 'Zpět na přehled', 'prehled'];

        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $ref = parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''));
            $mojeHost = $_SERVER['HTTP_HOST'] ?? '';
            $hostRef = ($ref['host'] ?? '') . (isset($ref['port']) ? ':' . $ref['port'] : '');

            if ($ref && $hostRef === $mojeHost) {
                parse_str($ref['query'] ?? '', $q);
                $stranka = is_string($q['page'] ?? null) ? $q['page'] : '';
                if (isset(self::ODKUD[$stranka])) {
                    $_SESSION['zpet_zvire'] = 'index.php?' . http_build_query($q);
                } elseif ($stranka !== 'zvire') {      // přišel odjinud (např. z přehledu): vrací se na přehled
                    unset($_SESSION['zpet_zvire']);
                }
            } else {
                unset($_SESSION['zpet_zvire']);
            }
        }

        $ulozeno = $_SESSION['zpet_zvire'] ?? '';
        if (is_string($ulozeno) && $ulozeno !== '') {
            parse_str((string) parse_url($ulozeno, PHP_URL_QUERY), $q);
            $stranka = is_string($q['page'] ?? null) ? $q['page'] : '';
            if (isset(self::ODKUD[$stranka])) {
                return [$ulozeno, self::ODKUD[$stranka][0], self::ODKUD[$stranka][1]];
            }
        }
        return $vychozi;
    }

    /** Zpráva do session a přesměrování zpět na detail zvířete. */
    private function presmerujNaDetail(int $id, ?string $uspech = null, ?string $chyba = null): void
    {
        if ($uspech !== null) {
            $_SESSION['flash'] = $uspech;
        }
        if ($chyba !== null) {
            $_SESSION['flash_chyba'] = $chyba;
        }
        header('Location: index.php?page=zvire&id=' . $id);
        exit;
    }

    /** Správa zvířat: hledání, filtr pavilonu, řazení, stránkování po 10 a formulář pro přidání/úpravu. */
    public function sprava(): void
    {
        $this->vyzadatRoli(['superadmin', 'admin', 'zamestnanec']);
        $user = $this->user();
        $model = new ZvireModel();

        $pavilony = $model->pavilonySPoctem();
        $potravy = $model->potravy();

        // Hledání, filtr pavilonu, řazení a stránka z adresy (zachovají se po každé akci).
        $q = $_GET['q'] ?? '';
        $q = is_string($q) ? mb_substr(trim($q), 0, 100) : '';
        $idPavilonuFiltr = (int) (is_string($_GET['pavilon'] ?? null) ? $_GET['pavilon'] : 0);
        if (!in_array($idPavilonuFiltr, array_map('intval', array_column($pavilony, 'ID_pavilon')), true)) {
            $idPavilonuFiltr = 0;
        }
        [$razeni, $smer] = $this->razeniZAdresy(ZvireModel::RAZENI);
        $strana = max(1, (int) (is_string($_GET['strana'] ?? null) ? $_GET['strana'] : 1));
        // Všechno, co určuje aktuální pohled; předává se dál, aby po akci uživatel zůstal na stejném místě.
        $stav = ['q' => $q, 'pavilon' => $idPavilonuFiltr, 'razeni' => $razeni, 'smer' => $smer, 'strana' => $strana];

        $chyby = [];
        $old = ['jmeno' => '', 'pavilon' => 0, 'potrava' => 0];
        // ID upravovaného zvířete (0 = formulář přidává nové).
        $upravovane = 0;     // ID zvířete, které se právě upravuje (0 = formulář přidává nové)

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->overCsrf();
            $akce = $_POST['akce'] ?? '';

            if ($akce === 'smazat_zvire') {
                $this->odeber($model, (int) ($_POST['id'] ?? 0), $stav);
            } elseif ($akce === 'nove_zvire' || $akce === 'upravit_zvire') {
                $upravovane = $akce === 'upravit_zvire' ? (int) ($_POST['id'] ?? 0) : 0;
                $old = [
                    'jmeno'   => trim((string) ($_POST['jmeno_zvirete'] ?? '')),
                    'pavilon' => (int) ($_POST['pavilon'] ?? 0),
                    'potrava' => (int) ($_POST['potrava'] ?? 0),     // 0 = neuvedeno
                ];
                // Server ověří, že pavilon a potrava opravdu existují (hodnoty z formuláře se nedají věřit).
                $chyby = $this->zkontroluj($old, $pavilony, $potravy);
                if ($akce === 'upravit_zvire' && $model->proUpravu($upravovane) === null) {
                    $chyby['id'] = 'Upravované zvíře už neexistuje.';
                }

                if (!$chyby) {
                    $potrava = $old['potrava'] > 0 ? $old['potrava'] : null;
                    if ($upravovane > 0) {
                        $model->upravit($upravovane, $old['jmeno'], $old['pavilon'], $potrava);
                        $this->presmerujNaSpravu('Zvíře „' . $old['jmeno'] . '“ bylo upraveno.', null, $stav);
                    }
                    $model->pridat($old['jmeno'], $old['pavilon'], $potrava);
                    $this->presmerujNaSpravu('Zvíře „' . $old['jmeno'] . '“ bylo přidáno.', null, $stav);
                }
            } else {
                http_response_code(400);
                exit('Neznámá akce');
            }
        } elseif (isset($_GET['upravit'])) {
            // Odkaz „Upravit“ v tabulce: formulář se předvyplní údaji zvířete.
            $zvire = $model->proUpravu((int) (is_string($_GET['upravit']) ? $_GET['upravit'] : 0));
            if ($zvire !== null) {
                $upravovane = (int) $zvire['id_zvirata'];
                $old = ['jmeno' => $zvire['jmeno_zvirete'], 'pavilon' => (int) $zvire['pavilon'], 'potrava' => (int) $zvire['potrava']];
            }
        }

        $uspech = $_SESSION['flash'] ?? '';
        $chybaAkce = $_SESSION['flash_chyba'] ?? '';
        unset($_SESSION['flash'], $_SESSION['flash_chyba']);

        // Stránkování: 10 zvířat na stránku. Stránka se omezí na existující (po smazání poslední položky se vrátí o jednu zpět).
        $naStranu = 10;
        $adresa = fn(int $s, ?string $r = null, ?string $d = null): string
        => $this->adresaSpravy([...$stav, 'strana' => $s, 'razeni' => $r ?? $razeni, 'smer' => $d ?? $smer]);
        $str = $this->strankovani($model->pocet($q, $idPavilonuFiltr), $naStranu, $strana, fn(int $s): string => $adresa($s));
        $stav['strana'] = $str['strana'];

        $seznam = $model->hledat($q, $idPavilonuFiltr, $razeni, $smer, $naStranu, $str['offset']);
        foreach ($seznam as &$z) {
            // Zvíře s přidělenou péčí odebrat nejde; šablona pak tlačítko zamkne a ukáže důvod.
            $z['duvod'] = $this->nelzeOdebrat($z);
        }
        unset($z);

        // Hlavičky tabulky: kliknutí řadí vzestupně, další kliknutí na stejný sloupec sestupně.
        $hlavicky = $this->hlavickyRazeni(
            ['zvire' => 'Zvíře', 'pavilon' => 'Pavilon', 'potrava' => 'Potrava', 'pece' => 'Péče'],
            $razeni, $smer, $adresa
        );

        // Adresa pro formuláře a odkazy (zachová hledání, filtr, řazení i stránku).
        $akceUrl = $this->adresaSpravy($stav);
        $zrusitFiltr = $this->adresaSpravy(['q' => '', 'pavilon' => 0, 'razeni' => $razeni, 'smer' => $smer, 'strana' => 1]);
        $jeFiltr = $q !== '' || $idPavilonuFiltr > 0;
        $strankovaniPopisek = 'Stránkování zvířat';
        $csrf = $this->csrfToken();

        require ROOT . 'app/view/admin/zvirata.php';
    }

    /** Smazání zvířete: nejdřív kontrola (existuje, nemá péči), pak DELETE; cizí klíč v databázi je druhá pojistka. */
    private function odeber(ZvireModel $model, int $id, array $stav): void
    {
        $cil = $model->podleId($id);
        $chyba = $cil === null ? 'Zvíře neexistuje.' : $this->nelzeOdebrat($cil);

        if ($chyba === null) {
            try {
                $chyba = $model->smazat($id) ? null : 'Zvíře se nepodařilo odebrat.';
            } catch (\PDOException $e) {
                if ($e->getCode() !== '23000') {
                    throw $e;
                }
                $chyba = 'Zvíře má navázané záznamy (péče), odebrat ho nelze.';
            }
        }
        $this->presmerujNaSpravu($chyba === null ? 'Zvíře „' . $cil['jmeno_zvirete'] . '“ bylo odebráno.' : null, $chyba, $stav);
    }

    /** Důvod, proč zvíře nejde odebrat (má péči), nebo null. */
    private function nelzeOdebrat(array $z): ?string
    {
        if ((int) $z['pocet_pece'] > 0) {
            return 'Má přidělenou péči (' . (int) $z['pocet_pece'] . '). Nejdřív ji smažte ve správě péče.';
        }
        return null;
    }

    /** Zpráva do session a přesměrování na stejný pohled správy. */
    private function presmerujNaSpravu(?string $uspech, ?string $chyba, array $stav): void
    {
        if ($chyba === null) {
            $_SESSION['flash'] = (string) $uspech;
        } else {
            $_SESSION['flash_chyba'] = $chyba;
        }
        header('Location: ' . $this->adresaSpravy($stav));
        exit;
    }

    /** Adresa správy zvířat se zachovaným hledáním, filtrem pavilonu, řazením a stránkou. */
    private function adresaSpravy(array $s): string
    {
        $params = ['page' => 'zvirata'];
        if ($s['q'] !== '') { $params['q'] = $s['q']; }
        if ($s['pavilon'] > 0) { $params['pavilon'] = $s['pavilon']; }
        if ($s['razeni'] !== '') { $params['razeni'] = $s['razeni']; $params['smer'] = $s['smer']; }
        if ($s['strana'] > 1) { $params['strana'] = $s['strana']; }
        return 'index.php?' . http_build_query($params);
    }

    /** Validace formuláře zvířete: název 1–50 znaků, existující pavilon, potrava volitelná. */
    private function zkontroluj(array $d, array $pavilony, array $potravy): array
    {
        $chyby = [];

        if ($d['jmeno'] === '' || mb_strlen($d['jmeno']) > 50) {
            $chyby['jmeno'] = 'Název zvířete musí mít 1 až 50 znaků.';
        }

        $idPavilonu = array_map('intval', array_column($pavilony, 'ID_pavilon'));
        if (!in_array($d['pavilon'], $idPavilonu, true)) {
            $chyby['pavilon'] = 'Vyberte pavilon.';
        }

        $idPotrav = array_map('intval', array_column($potravy, 'ID_potrava'));
        if ($d['potrava'] !== 0 && !in_array($d['potrava'], $idPotrav, true)) {
            $chyby['potrava'] = 'Vybraná potrava neexistuje.';
        }
        return $chyby;
    }
}