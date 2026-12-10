<?php
/**
 * Pagination ShopEase. Tautan mempertahankan parameter GET lain (q, kategori, status).
 *
 * @var \CodeIgniter\Pager\PagerRenderer $pager
 */
$pager->setSurroundCount(2);
?>
<nav class="se-pager" aria-label="Halaman daftar">
    <?php if ($pager->hasPreviousPage()): ?>
        <a class="se-pager__step" href="<?= $pager->getPreviousPage() ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Sebelumnya</a>
    <?php else: ?>
        <span class="se-pager__step is-off" aria-hidden="true"><i class="bi bi-arrow-left"></i> Sebelumnya</span>
    <?php endif ?>
    <ol class="se-pager__list">
        <?php foreach ($pager->links() as $link): ?>
            <li><a class="se-pager__no<?= $link['active'] ? ' active' : '' ?>" href="<?= $link['uri'] ?>"<?= $link['active'] ? ' aria-current="page"' : '' ?>><?= $link['title'] ?></a></li>
        <?php endforeach ?>
    </ol>
    <?php if ($pager->hasNextPage()): ?>
        <a class="se-pager__step" href="<?= $pager->getNextPage() ?>">Berikutnya <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    <?php else: ?>
        <span class="se-pager__step is-off" aria-hidden="true">Berikutnya <i class="bi bi-arrow-right"></i></span>
    <?php endif ?>
</nav>
