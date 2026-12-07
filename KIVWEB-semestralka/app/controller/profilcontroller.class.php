<?php
/*
 * Můj profil (index.php?page=profil): každý přihlášený uživatel si tu změní své osobní údaje a heslo.
 * Role, blokaci ani login tu měnit nejde (to smí jen admin ve správě uživatelů).
 */
namespace App\Controller;

use App\Core\BaseController;
use App\Model\UzivatelModel;

class ProfilController extends BaseController
{
    public function profil(): void
    {
        $this->vyzadatRoli(['superadmin', 'admin', 'zamestnanec', 'brigadnik', 'navstevnik']);
        $user = $this->user();
        $model = new UzivatelModel();
        $ja = $model->podleId((int) $user['id']);
        $jeZamestnanec = $user['role'] !== 'navstevnik';

        $chybyUdaje = [];
        $chybyHeslo = [];
        $old = ['jmeno' => (string) $ja['jmeno'], 'prijmeni' => (string) ($ja['prijmeni'] ?? ''), 'email' => (string) $ja['email']];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->overCsrf();
            $akce = $_POST['akce'] ?? '';

            if ($akce === 'udaje') {
                $old = [
                    'jmeno'    => trim((string) ($_POST['jmeno'] ?? '')),
                    'prijmeni' => trim((string) ($_POST['prijmeni'] ?? '')),
                    'email'    => trim((string) ($_POST['email'] ?? '')),
                ];
                $chybyUdaje = $this->chybyUdaju($old, (int) $user['id'], false, $jeZamestnanec);
                if (!$chybyUdaje) {
                    $model->upravitUdaje((int) $user['id'], $old['jmeno'], $old['prijmeni'] !== '' ? $old['prijmeni'] : null, $old['email']);
                    // Jméno v menu se bere ze session, takže se musí obnovit hned.
                    $_SESSION['user']['jmeno'] = trim($old['jmeno'] . ' ' . $old['prijmeni']);
                    $_SESSION['flash'] = 'Vaše údaje byly uloženy.';
                    header('Location: index.php?page=profil');
                    exit;
                }
            } elseif ($akce === 'heslo') {
                $chybyHeslo = $this->zkontrolujHeslo($model, (int) $user['id']);
                if (!$chybyHeslo) {
                    $model->zmenHeslo((int) $user['id'], password_hash((string) $_POST['nove_heslo'], PASSWORD_DEFAULT));
                    session_regenerate_id(true);   // po změně hesla nové ID session
                    $_SESSION['flash'] = 'Heslo bylo změněno.';
                    header('Location: index.php?page=profil');
                    exit;
                }
            } else {
                http_response_code(400);
                exit('Neznámá akce');
            }
        }

        $uspech = $_SESSION['flash'] ?? '';
        unset($_SESSION['flash']);
        $csrf = $this->csrfToken();

        require ROOT . 'app/view/profil.php';
    }

    /** Ověří staré heslo a nové heslo (8 až 72 znaků, dvakrát stejné). Vrací pole chyb podle políček. */
    private function zkontrolujHeslo(UzivatelModel $model, int $id): array
    {
        $stare = (string) ($_POST['stare_heslo'] ?? '');
        $nove  = (string) ($_POST['nove_heslo'] ?? '');
        $nove2 = (string) ($_POST['nove_heslo2'] ?? '');
        $chyby = [];

        $hash = $model->hesloHash($id);
        if ($hash === null || !password_verify($stare, $hash)) {
            $chyby['stare_heslo'] = 'Současné heslo není správné.';
        }
        if (mb_strlen($nove) < 8) {
            $chyby['nove_heslo'] = 'Nové heslo musí mít alespoň 8 znaků.';
        } elseif (strlen($nove) > 72) {
            $chyby['nove_heslo'] = 'Heslo je příliš dlouhé (nejvýše 72).';
        } elseif ($nove !== $nove2) {
            $chyby['nove_heslo2'] = 'Hesla se neshodují.';
        }
        return $chyby;
    }
}