<?php
/*
 * hlavička sloupce s odkazem na řazení
 * očekává proměnnou $h
 */
?>
<th scope="col" aria-sort="<?= $h['aria'] ?>">
    <a href="<?= htmlspecialchars($h['url']) ?>" class="text-decoration-none text-reset text-nowrap">
        <?= htmlspecialchars($h['text']) ?>
        <i class="fa-solid <?= $h['ikona'] ?> ms-1 <?= $h['aktivni'] ? '' : 'text-body-tertiary' ?>"></i>
    </a>
</th>