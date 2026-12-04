<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>

<section class="page">
    <div class="container page-narrow">
        <header class="page-head">
            <p class="fox-label">Order <?= esc($order['order_reference']) ?></p>
            <h1 class="display">We have your order.</h1>
            <p>Your order is saved and pending confirmation. Send it directly to our concierge on WhatsApp to confirm.</p>
        </header>

        <div class="two-up">
            <div>
                <h2 class="sub">Deliver to</h2>
                <p><?= esc($order['customer_name']) ?><br><?= esc($order['shipping_address_line1']) ?><br>
                <?= esc($order['shipping_city']) ?>, <?= esc($order['shipping_state']) ?> <?= esc($order['shipping_pin_code']) ?><br><?= esc($order['customer_phone']) ?></p>
            </div>
            <div>
                <h2 class="sub">Order</h2>
                <p><?= esc(date('d M Y, h:i A', strtotime($order['created_at']))) ?><br>Total <strong><?= fox_price($order['total_amount']) ?></strong></p>
            </div>
        </div>

        <ul class="rows">
            <?php foreach ($items as $it): ?>
                <li><span><?= esc($it['product_name']) ?><small><?= esc($it['colour_name']) ?>, <?= esc($it['size_name']) ?> &times; <?= (int) $it['quantity'] ?></small></span><strong><?= fox_price($it['line_total']) ?></strong></li>
            <?php endforeach; ?>
        </ul>

        <div class="actions">
            <a href="<?= esc($whatsappUrl, 'attr') ?>" target="_blank" rel="noopener noreferrer" class="fox-btn" data-whatsapp-order>Send Order on WhatsApp</a>
            <a href="/track-order?ref=<?= esc($order['order_reference'], 'url') ?>" class="fox-btn is-ghost">Track order</a>
            <a href="/shop" class="fox-btn is-ghost">Continue browsing</a>
        </div>
    </div>
</section>

<?php if (! empty($autoOpenWhatsApp) && ! empty($whatsappUrl)): ?>
<script>
window.addEventListener('DOMContentLoaded', function () {
    window.open(<?= json_encode($whatsappUrl, JSON_UNESCAPED_SLASHES) ?>, '_blank', 'noopener');
});
</script>
<?php endif; ?>

<?= $this->endSection() ?>
