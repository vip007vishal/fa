<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>
<section class="fox-section surface-obsidian">
    <div class="container">
        <span class="eyebrow">SAVED PIECES</span>
        <h1 class="section-title">Your Wishlist</h1>
        <?php if (empty($products)): ?>
            <p style="color:var(--fox-grey);margin-bottom:2rem;">Your wishlist is currently empty.</p>
            <a href="/shop" class="btn-fox btn-fox-gold">Explore FOX Style Studio</a>
        <?php else: ?>
            <div class="fox-product-grid">
                <?php foreach ($products as $product): ?>
                    <?= view('components/product_card', ['product' => $product, 'wishlistProductIds' => $wishlistProductIds]) ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?= $this->endSection() ?>
