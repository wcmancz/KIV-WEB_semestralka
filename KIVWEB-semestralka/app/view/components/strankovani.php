<?php
/*
 * stránkování pod tabulkou. šablona jen vypisuje co je připaveno v BaseController
 * očekává proměnnou $str
 */
if ($str['celkem'] > 0): ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
        <small class="text-body-secondary">Zobrazeno <?= $str['od'] ?>–<?= $str['do'] ?> z <?= $str['celkem'] ?></small>
        <?php if ($str['stran'] > 1): ?>
            <nav aria-label="<?= htmlspecialchars($strankovaniPopisek ?? 'Stránkování') ?>">
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item<?= $str['predchozi'] === null ? ' disabled' : '' ?>">
                        <a class="page-link" href="<?= htmlspecialchars($str['predchozi'] ?? '#') ?>" aria-label="Předchozí"><i class="fa-solid fa-chevron-left"></i></a>
                    </li>
                    <?php foreach ($str['stranky'] as $s): ?>
                        <?php if ($s['cislo'] === null): ?>
                            <li class="page-item disabled"><span class="page-link">…</span></li>
                        <?php else: ?>
                            <li class="page-item<?= $s['aktualni'] ? ' active' : '' ?>"<?= $s['aktualni'] ? ' aria-current="page"' : '' ?>>
                                <a class="page-link" href="<?= htmlspecialchars($s['url']) ?>"><?= $s['cislo'] ?></a>
                            </li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <li class="page-item<?= $str['dalsi'] === null ? ' disabled' : '' ?>">
                        <a class="page-link" href="<?= htmlspecialchars($str['dalsi'] ?? '#') ?>" aria-label="Další"><i class="fa-solid fa-chevron-right"></i></a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
<?php endif; ?>