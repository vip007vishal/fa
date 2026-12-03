<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>
<section class="page">
    <div class="container">
        <?php if (! empty($customerUser)): ?><div class="acc"><?= view('account/nav', ['customerUser' => $customerUser, 'accountSection' => 'wishlist'], ['saveData' => false]) ?><div class="acc-main"><?php endif; ?>
        <header class="page-head"><h1 class="display">Wishlist</h1><p>The pieces you have marked to come back to.</p></header>
        <?php if (empty($products)): ?>
            <div class="blank"><p>Nothing saved yet.</p><a href="/shop" class="fox-btn">Browse the shop</a></div>
        <?php else: ?>
            <div class="fox-grid">
                <?php foreach ($products as $product): ?>
                    <?= view('components/product_card', ['product' => $product, 'wishlistProductIds' => $wishlistProductIds], ['saveData' => false]) ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if (! empty($customerUser)): ?></div></div><?php endif; ?>
    </div>
</section>
<?= $this->endSection() ?>
