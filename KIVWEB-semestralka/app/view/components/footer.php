<?php
/*
 * komponenta - patička s otevírací dobou. podle aktuálního dne a času
 */
if (!defined('ROOT')) {
    exit;
}

$otviraci = [
        1 => ['od' => '09:00', 'do' => '18:00'],
        2 => ['od' => '09:00', 'do' => '18:00'],
        3 => ['od' => '09:00', 'do' => '18:00'],
        4 => ['od' => '09:00', 'do' => '18:00'],
        5 => ['od' => '09:00', 'do' => '18:00'],
        6 => ['od' => '09:00', 'do' => '19:00'],
        7 => ['od' => '09:00', 'do' => '19:00'],
];
$nazvyDnu = [1 => 'Pondělí', 2 => 'Úterý', 3 => 'Středa', 4 => 'Čtvrtek', 5 => 'Pátek', 6 => 'Sobota', 7 => 'Neděle'];

$ted     = new DateTime('now', new DateTimeZone('Europe/Prague'));
$dnes    = (int) $ted->format('N');
$cas     = $ted->format('H:i');
$dnesni  = $otviraci[$dnes] ?? null;

if ($dnesni === null) {
    $stav = ['zavřeno', 'danger', 'Dnes máme zavřeno.'];
} elseif ($cas < $dnesni['od']) {
    $stav = ['zavřeno', 'warning', 'Dnes otevíráme v ' . $dnesni['od'] . '.'];
} elseif ($cas < $dnesni['do']) {
    $stav = ['otevřeno', 'success', 'Dnes zavíráme v ' . $dnesni['do'] . '.'];
} else {
    $stav = ['zavřeno', 'danger', 'Dnes už je zavřeno (zavíralo se v ' . $dnesni['do'] . ').'];
}
?>
<footer class="bg-primary text-white mt-auto py-4" data-bs-theme="dark">
    <div class="container">
        <div class="row g-4 align-items-start">
            <div class="col-md-6">
                <h2 class="h6 text-uppercase mb-3"><i class="fa-solid fa-clock me-2"></i>Otevírací doba</h2>
                <ul class="list-unstyled mb-0" style="max-width: 18rem;">
                    <?php foreach ($nazvyDnu as $cislo => $nazev): ?>
                        <?php $h = $otviraci[$cislo] ?? null; ?>
                        <li class="d-flex justify-content-between py-1<?= $cislo === $dnes ? ' fw-bold' : '' ?>">
                            <span><?= htmlspecialchars($nazev) ?></span>
                            <span><?= $h ? htmlspecialchars($h['od'] . ' – ' . $h['do']) : 'zavřeno' ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="col-md-6">
                <h2 class="h6 text-uppercase mb-3">Právě teď</h2>
                <?php /* Živé hodiny: serverový čas je jen výchozí hodnota, JavaScript dole je každou sekundu přepisuje (pražský čas). */ ?>
                <p class="fs-3 fw-semibold mb-1" id="cas-ted" aria-live="off"><?= htmlspecialchars($ted->format('H:i:s')) ?></p>
                <p class="mb-1"><span class="badge text-bg-<?= $stav[1] ?>" id="stav-badge"><?= htmlspecialchars($stav[0]) ?></span></p>
                <p class="mb-0 text-white-50" id="stav-text"><?= htmlspecialchars($stav[2]) ?></p>
                <p class="mb-1">Autor: Petr Nam Hoang</p>
                <p class="mb-1">Zoologická zahrada Domažlice</p>
            </div>
        </div>
    </div>
</footer>

<script>
    // Živé hodiny v patičce (pražský čas bez ohledu na pásmo prohlížeče) + přepnutí otevřeno/zavřeno v okamžiku otevření nebo zavření.
    (function () {
        var hodiny = document.getElementById('cas-ted');
        if (!hodiny || !window.Intl) { return; }
        var badge = document.getElementById('stav-badge');
        var text = document.getElementById('stav-text');
        var otviraci = <?= json_encode($otviraci, JSON_UNESCAPED_UNICODE) ?>;
        var format = new Intl.DateTimeFormat('cs-CZ', {
            timeZone: 'Europe/Prague', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false, weekday: 'short'
        });
        var dny = { 'po': 1, 'út': 2, 'st': 3, 'čt': 4, 'pá': 5, 'so': 6, 'ne': 7 };

        function tik() {
            var casti = {};
            format.formatToParts(new Date()).forEach(function (c) { casti[c.type] = c.value; });
            var h = casti.hour === '24' ? '00' : casti.hour;   // některé prohlížeče vrací půlnoc jako 24
            hodiny.textContent = h + ':' + casti.minute + ':' + casti.second;

            if (!badge || !text) { return; }
            var den = otviraci[dny[casti.weekday.toLowerCase().replace('.', '')]];
            var ted = h + ':' + casti.minute;
            var stav;
            if (!den) { stav = ['zavřeno', 'danger', 'Dnes máme zavřeno.']; }
            else if (ted < den.od) { stav = ['zavřeno', 'warning', 'Dnes otevíráme v ' + den.od + '.']; }
            else if (ted < den.do) { stav = ['otevřeno', 'success', 'Dnes zavíráme v ' + den.do + '.']; }
            else { stav = ['zavřeno', 'danger', 'Dnes už je zavřeno (zavíralo se v ' + den.do + ').']; }
            badge.textContent = stav[0];
            badge.className = 'badge text-bg-' + stav[1];
            text.textContent = stav[2];
        }
        tik();
        setInterval(tik, 1000);
    })();
</script>