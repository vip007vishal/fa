<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>
<section class="page">
    <div class="container">
        <nav class="crumbs"><a href="/collections">Collections</a><span><?= esc($collection['name']) ?></span></nav>
        <header class="page-head">
            <h1 class="display"><?= esc($collection['name']) ?></h1>
            <p><?= esc($collection['subtitle']) ?></p>
        </header>
        <div class="fox-grid">
            <?php foreach ($products as $product): ?>
                <?= view('components/product_card', ['product' => $product, 'wishlistProductIds' => $wishlistProductIds], ['saveData' => false]) ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
