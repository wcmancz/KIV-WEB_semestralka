<?php
/*
 * VIEW – Můj profil: dva formuláře (osobní údaje, změna hesla). Od ProfilController: $ja, $old, $chybyUdaje, $chybyHeslo, $uspech, $csrf, $jeZamestnanec.
 */
if (!defined('ROOT')) {
    header('Location: ../../index.php?page=profil');
    exit;
}
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Můj profil – Zoo</title>
    <link rel="stylesheet" href="assets/vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="d-flex flex-column min-vh-100">

<?php $aktivni = 'profil'; require ROOT . 'app/view/components/navbar.php'; ?>

<main class="container py-4 flex-grow-1" style="max-width: 44rem;">
    <h1 class="mb-1">Můj profil</h1>
    <p class="text-body-secondary mb-4">
        Přihlášen jako <strong><?= htmlspecialchars($ja['login']) ?></strong> (role: <?= htmlspecialchars($ja['role_zam']) ?>).
        Přihlašovací jméno a roli mění správce.
    </p>

    <?php if ($uspech): ?>
        <div class="alert alert-success" role="alert"><?= htmlspecialchars($uspech) ?></div>
    <?php endif; ?>

    <form method="post" action="index.php?page=profil" class="card shadow-sm mb-4" novalidate>
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
        <input type="hidden" name="akce" value="udaje">
        <div class="card-header"><h2 class="h5 mb-0"><i class="fa-solid fa-user me-2"></i>Osobní údaje</h2></div>
        <div class="card-body">
            <?php if ($chybyUdaje): ?>
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0"><?php foreach ($chybyUdaje as $ch): ?><li><?= htmlspecialchars($ch) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>
            <div class="row g-3">
                <div class="col-sm-6">
                    <label for="jmeno" class="form-label">Jméno</label>
                    <input type="text" class="form-control<?= isset($chybyUdaje['jmeno']) ? ' is-invalid' : '' ?>" id="jmeno" name="jmeno" maxlength="50" required value="<?= htmlspecialchars($old['jmeno']) ?>">
                </div>
                <div class="col-sm-6">
                    <label for="prijmeni" class="form-label">Příjmení<?= $jeZamestnanec ? '' : ' (nepovinné)' ?></label>
                    <input type="text" class="form-control<?= isset($chybyUdaje['prijmeni']) ? ' is-invalid' : '' ?>" id="prijmeni" name="prijmeni" maxlength="50"<?= $jeZamestnanec ? ' required' : '' ?> value="<?= htmlspecialchars($old['prijmeni']) ?>">
                </div>
                <div class="col-12">
                    <label for="email" class="form-label">E-mail</label>
                    <input type="email" class="form-control<?= isset($chybyUdaje['email']) ? ' is-invalid' : '' ?>" id="email" name="email" maxlength="100" required value="<?= htmlspecialchars($old['email']) ?>">
                </div>
            </div>
        </div>
        <div class="card-footer text-end">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i>Uložit údaje</button>
        </div>
    </form>

    <form method="post" action="index.php?page=profil" class="card shadow-sm" novalidate>
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
        <input type="hidden" name="akce" value="heslo">
        <div class="card-header"><h2 class="h5 mb-0"><i class="fa-solid fa-key me-2"></i>Změna hesla</h2></div>
        <div class="card-body">
            <?php if ($chybyHeslo): ?>
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0"><?php foreach ($chybyHeslo as $ch): ?><li><?= htmlspecialchars($ch) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>
            <div class="row g-3">
                <div class="col-12">
                    <label for="stare_heslo" class="form-label">Současné heslo</label>
                    <input type="password" class="form-control<?= isset($chybyHeslo['stare_heslo']) ? ' is-invalid' : '' ?>" id="stare_heslo" name="stare_heslo" autocomplete="current-password" required>
                </div>
                <div class="col-sm-6">
                    <label for="nove_heslo" class="form-label">Nové heslo</label>
                    <input type="password" class="form-control<?= isset($chybyHeslo['nove_heslo']) ? ' is-invalid' : '' ?>" id="nove_heslo" name="nove_heslo" minlength="8" autocomplete="new-password" required>
                    <div class="form-text">Alespoň 8 znaků.</div>
                </div>
                <div class="col-sm-6">
                    <label for="nove_heslo2" class="form-label">Nové heslo znovu</label>
                    <input type="password" class="form-control<?= isset($chybyHeslo['nove_heslo2']) ? ' is-invalid' : '' ?>" id="nove_heslo2" name="nove_heslo2" minlength="8" autocomplete="new-password" required>
                </div>
            </div>
        </div>
        <div class="card-footer text-end">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-key me-1"></i>Změnit heslo</button>
        </div>
    </form>
</main>

<?php require ROOT . 'app/view/components/footer.php'; ?>
</body>
</html>