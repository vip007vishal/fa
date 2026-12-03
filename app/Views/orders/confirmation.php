<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>

<section class="fox-section surface-obsidian">
    <div class="container" style="max-width:860px;">
        <div style="border:1px solid var(--fox-gold);background:var(--fox-charcoal);padding:3rem;">
            <span class="eyebrow">ORDER REFERENCE: <?= esc($order['order_reference']) ?></span>
            <h1 class="section-title">YOUR ORDER HAS BEEN RECEIVED.</h1>
            <p style="color:var(--fox-stone);margin-bottom:2rem;">
                Current Status: <strong style="color:var(--fox-gold-light);">PENDING CONFIRMATION</strong>. Our atelier team will review and confirm your order shortly.
            </p>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;padding:1.5rem 0;border-top:1px solid var(--fox-border-dark);border-bottom:1px solid var(--fox-border-dark);margin-bottom:2rem;font-size:0.9rem;">
                <div>
                    <div class="fox-card-meta">Deliver To</div>
                    <div><?= esc($order['customer_name']) ?></div>
                    <div><?= esc($order['shipping_address_line1']) ?></div>
                    <div><?= esc($order['shipping_city']) ?>, <?= esc($order['shipping_state']) ?> — <?= esc($order['shipping_pin_code']) ?></div>
                    <div><?= esc($order['customer_phone']) ?></div>
                </div>
                <div>
                    <div class="fox-card-meta">Order Summary</div>
                    <div>Date: <?= esc(date('d M Y, h:i A', strtotime($order['created_at']))) ?></div>
                    <div>Total Value: <strong style="color:var(--fox-gold-light);"><?= fox_price($order['total_amount']) ?></strong></div>
                </div>
            </div>

            <h3 style="font-family:var(--font-display);font-size:1.5rem;margin-bottom:1rem;">Items Submitted</h3>
            <?php foreach ($items as $it): ?>
                <div style="display:flex;justify-content:space-between;padding:0.75rem 0;border-bottom:1px solid var(--fox-border-dark);font-size:0.92rem;">
                    <span><?= esc($it['product_name']) ?> (<?= esc($it['colour_name']) ?> / <?= esc($it['size_name']) ?>) &times; <?= (int) $it['quantity'] ?></span>
                    <span><?= fox_price($it['line_total']) ?></span>
                </div>
            <?php endforeach; ?>

            <div style="display:flex;flex-wrap:wrap;gap:1rem;margin-top:2rem;">
                <a href="/track-order?ref=<?= esc($order['order_reference']) ?>" class="btn-fox btn-fox-gold">Track Order</a>
                <a href="/shop" class="btn-fox btn-fox-outline">Continue Browsing</a>
            </div>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
