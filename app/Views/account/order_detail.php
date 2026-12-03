<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>
<section class="fox-section surface-obsidian">
    <div class="container" style="max-width:860px;">
        <a href="/account/orders" style="font-size:0.78rem;color:var(--fox-gold);">&larr; Back to Orders</a>
        <h1 class="section-title" style="margin-top:0.5rem;">Order <?= esc($order['order_reference']) ?></h1>
        <p style="color:var(--fox-stone);">Status: <strong><?= esc(strtoupper(str_replace('_', ' ', $order['status']))) ?></strong> &middot; Total: <?= fox_price($order['total_amount']) ?></p>

        <div style="border:1px solid var(--fox-border-dark);background:var(--fox-charcoal);padding:1.75rem;margin-top:1.5rem;">
            <?php foreach ($items as $it): ?>
                <div style="display:flex;justify-content:space-between;padding:0.75rem 0;border-bottom:1px solid var(--fox-border-dark);">
                    <span><?= esc($it['product_name']) ?> (<?= esc($it['colour_name']) ?> / <?= esc($it['size_name']) ?>) &times; <?= (int) $it['quantity'] ?></span>
                    <span><?= fox_price($it['line_total']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
