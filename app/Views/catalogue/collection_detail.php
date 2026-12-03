<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>
<section class="fox-section surface-obsidian">
    <div class="container">
        <span class="eyebrow">COLLECTION</span>
        <h1 class="section-title"><?= esc($collection['name']) ?></h1>
        <p style="color:var(--fox-stone);max-width:560px;margin-bottom:3rem;"><?= esc($collection['subtitle']) ?></p>

        <div class="fox-product-grid">
            <?php foreach ($products as $product): ?>
                <?= view('components/product_card', ['product' => $product, 'wishlistProductIds' => $wishlistProductIds]) ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
