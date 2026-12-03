<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>
<section class="page">
    <div class="container page-narrow">
        <header class="page-head"><h1 class="display">Your orders</h1></header>
        <?php if (empty($orders)): ?>
            <div class="blank"><p>No orders yet.</p><a href="/shop" class="fox-btn">Browse the shop</a></div>
        <?php else: ?>
            <ul class="rows">
                <?php foreach ($orders as $o): ?>
                    <li><a href="/account/orders/<?= esc($o['order_reference']) ?>">
                        <span><?= esc($o['order_reference']) ?><small><?= esc(date('d M Y, h:i A', strtotime($o['created_at']))) ?> &middot; <?= esc(ucwords(str_replace('_', ' ', $o['status']))) ?></small></span>
                        <strong><?= fox_price($o['total_amount']) ?></strong>
                    </a></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>
<?= $this->endSection() ?>
