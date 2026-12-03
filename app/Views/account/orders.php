<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>
<section class="fox-section surface-obsidian">
    <div class="container">
        <span class="eyebrow">ORDER HISTORY</span>
        <h1 class="section-title">My Orders</h1>
        <?php foreach ($orders as $o): ?>
            <a href="/account/orders/<?= esc($o['order_reference']) ?>" style="display:flex;justify-content:space-between;padding:1.25rem;border:1px solid var(--fox-border-dark);background:var(--fox-charcoal);margin-bottom:1rem;">
                <div>
                    <div style="font-weight:600;"><?= esc($o['order_reference']) ?></div>
                    <div style="font-size:0.8rem;color:var(--fox-grey);"><?= esc(date('d M Y, h:i A', strtotime($o['created_at']))) ?></div>
                </div>
                <div style="text-align:right;">
                    <div style="color:var(--fox-gold-light);font-weight:600;"><?= fox_price($o['total_amount']) ?></div>
                    <div style="font-size:0.75rem;text-transform:uppercase;"><?= esc(str_replace('_', ' ', $o['status'])) ?></div>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?= $this->endSection() ?>
