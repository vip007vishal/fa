<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>
<section class="page">
    <div class="container">
        <header class="page-head"><h1 class="display">Wishlist</h1></header>
        <?php if (empty($products)): ?>
            <div class="blank"><p>Nothing saved yet.</p><a href="/shop" class="fox-btn">Browse the shop</a></div>
        <?php else: ?>
            <div class="fox-grid">
                <?php foreach ($products as $product): ?>
                    <?= view('components/product_card', ['product' => $product, 'wishlistProductIds' => $wishlistProductIds], ['saveData' => false]) ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?= $this->endSection() ?>
