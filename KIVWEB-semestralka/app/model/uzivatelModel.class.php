<?php
/*
 * Model zná databázi a nic jiného: obsahuje SQL dotazy a vrací data
 */
namespace App\Model;

use App\Core\Database;

class UzivatelModel
{
    private Database $db;

    public function __construct()
    {
        $this->db = new Database();
    }

    public function podleLoginuNeboEmailu(string $identifikator): ?array
    {
        $radky = $this->db->select(
            'SELECT u.id_uzivatele, u.jmeno, u.prijmeni, u.heslo, u.blokovany, r.role_zam
             FROM uzivatele u JOIN role_zam r ON r.id_role = u.id_role
             WHERE u.login = :login OR u.email = :email
             LIMIT 1',
            [':login' => $identifikator, ':email' => $identifikator]
        );
        return $radky[0] ?? null;
    }

    /** Existuje už účet s tímto e-mailem? */
    public function existujeEmail(string $email): bool
    {
        $radky = $this->db->select('SELECT 1 FROM uzivatele WHERE email = :email', [':email' => $email]);
        return count($radky) > 0;
    }

    public function existujeLogin(string $login): bool
    {
        return $this->db->select('SELECT 1 FROM uzivatele WHERE login = :login', [':login' => $login]) !== [];
    }

    public function vytvorNavstevnika(string $jmeno, string $email, string $login, string $heslo): void
    {
        $this->db->execute(
            'INSERT INTO uzivatele (jmeno, email, login, heslo, id_role)
             VALUES (:jmeno, :email, :login, :heslo, (SELECT id_role FROM role_zam WHERE role_zam = \'navstevnik\' LIMIT 1))',
            [
                ':jmeno' => $jmeno,
                ':email' => $email,
                ':login' => $login,
                ':heslo' => password_hash($heslo, PASSWORD_DEFAULT),
            ]
        );
    }

    public function stav(int $id): ?array
    {
        $radky = $this->db->select(
            'SELECT r.role_zam, u.blokovany FROM uzivatele u JOIN role_zam r ON r.id_role = u.id_role WHERE u.id_uzivatele = :id',
            [':id' => $id]
        );
        return $radky[0] ?? null;
    }

    /** Všechny role (pro výběr role u uživatele). */
    public function role(): array
    {
        return $this->db->select('SELECT id_role, role_zam FROM role_zam ORDER BY id_role');
    }

    private const VYBER = 'SELECT u.id_uzivatele, u.jmeno, u.prijmeni, u.login, u.email, u.id_role, u.blokovany, u.vytvoreno, r.role_zam,
                    (SELECT COUNT(*) FROM pece pe WHERE pe.ID_zamestnance = u.id_uzivatele) AS pocet_pece
             FROM uzivatele u JOIN role_zam r ON r.id_role = u.id_role';

    /** Sloupce, podle kterých se smí řadit správa uživatelů (klíč z adresy => SQL výraz). Do SQL se nikdy nedává text z adresy. */
    public const RAZENI = [
        'uzivatel' => "CONCAT_WS(' ', u.prijmeni, u.jmeno)",
        'role'     => 'r.id_role',
    ];

    /** Podmínka WHERE a parametry pro hledání (společné pro výpis i počet). */
    private function podminky(string $q): array
    {
        if ($q === '') {
            return ['', []];
        }
        $like = '%' . addcslashes($q, '%_\\') . '%';
        return [
            " WHERE CONCAT_WS(' ', u.jmeno, u.prijmeni) LIKE :q1 OR u.login LIKE :q2 OR u.email LIKE :q3 OR r.role_zam LIKE :q4",
            [':q1' => $like, ':q2' => $like, ':q3' => $like, ':q4' => $like],
        ];
    }

    /** Počet uživatelů, kteří vyhovují hledání (pro stránkování). */
    public function pocet(string $q = ''): int
    {
        [$kde, $params] = $this->podminky($q);
        $radky = $this->db->select('SELECT COUNT(*) AS pocet FROM uzivatele u JOIN role_zam r ON r.id_role = u.id_role' . $kde, $params);
        return (int) $radky[0]['pocet'];
    }

    /**
     * Jedna stránka uživatelů včetně návštěvníků; $q hledá ve jménu, loginu, e-mailu a roli, $razeni je klíč z RAZENI
     * (prázdný = podle role a jména), $smer asc nebo desc.
     */
    public function hledat(string $q = '', string $razeni = '', string $smer = 'asc', int $limit = 10, int $offset = 0): array
    {
        [$kde, $params] = $this->podminky($q);
        $dir = $smer === 'desc' ? 'DESC' : 'ASC';
        $porad = isset(self::RAZENI[$razeni])
            ? self::RAZENI[$razeni] . ' ' . $dir . ', u.id_uzivatele'
            : 'r.id_role, u.prijmeni, u.jmeno, u.id_uzivatele';
        return $this->db->select(
            self::VYBER . $kde . ' ORDER BY ' . $porad . ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset,
            $params
        );
    }

    public function podleId(int $id): ?array
    {
        $radky = $this->db->select(self::VYBER . ' WHERE u.id_uzivatele = :id', [':id' => $id]);
        return $radky[0] ?? null;
    }

    public function zmenRoli(int $id, int $idRole): void
    {
        $this->db->execute('UPDATE uzivatele SET id_role = :role WHERE id_uzivatele = :id', [':role' => $idRole, ':id' => $id]);
    }

    public function nastavBlokovani(int $id, bool $blokovany): void
    {
        $this->db->execute('UPDATE uzivatele SET blokovany = :b WHERE id_uzivatele = :id', [':b' => $blokovany ? 1 : 0, ':id' => $id]);
    }

    public function smazat(int $id): bool
    {
        return $this->db->execute('DELETE FROM uzivatele WHERE id_uzivatele = :id', [':id' => $id]) > 0;
    }

    /** Je e-mail zabraný JINÝM uživatelem než $idUzivatele? (kontrola při úpravě údajů) */
    public function emailPouzivaJiny(string $email, int $idUzivatele): bool
    {
        return $this->db->select(
                'SELECT 1 FROM uzivatele WHERE email = :email AND id_uzivatele <> :id LIMIT 1',
                [':email' => $email, ':id' => $idUzivatele]
            ) !== [];
    }

    /** Je login zabraný JINÝM uživatelem než $idUzivatele? */
    public function loginPouzivaJiny(string $login, int $idUzivatele): bool
    {
        return $this->db->select(
                'SELECT 1 FROM uzivatele WHERE login = :login AND id_uzivatele <> :id LIMIT 1',
                [':login' => $login, ':id' => $idUzivatele]
            ) !== [];
    }

    /** Přepíše jméno, příjmení a e-mail. Login se mění jen když je zadaný (ho smí měnit jen admin). */
    public function upravitUdaje(int $id, string $jmeno, ?string $prijmeni, string $email, ?string $login = null): void
    {
        $sql = 'UPDATE uzivatele SET jmeno = :jmeno, prijmeni = :prijmeni, email = :email';
        $params = [':jmeno' => $jmeno, ':prijmeni' => $prijmeni, ':email' => $email, ':id' => $id];
        if ($login !== null) {
            $sql .= ', login = :login';
            $params[':login'] = $login;
        }
        $this->db->execute($sql . ' WHERE id_uzivatele = :id', $params);
    }

    /** Hash hesla uživatele (pro ověření starého hesla při změně), nebo null. */
    public function hesloHash(int $id): ?string
    {
        $r = $this->db->select('SELECT heslo FROM uzivatele WHERE id_uzivatele = :id', [':id' => $id]);
        return $r[0]['heslo'] ?? null;
    }

    /** Uloží nové heslo; předává se už zahashované (password_hash). */
    public function zmenHeslo(int $id, string $hash): void
    {
        $this->db->execute('UPDATE uzivatele SET heslo = :h WHERE id_uzivatele = :id', [':h' => $hash, ':id' => $id]);
    }
}