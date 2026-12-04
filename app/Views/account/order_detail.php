<?= $this->extend('account/shell') ?>
<?= $this->section('account') ?>

<nav class="crumbs"><a href="/account">Account</a><a href="/account/orders">Orders</a><span><?= esc($order['order_reference']) ?></span></nav>
<header class="page-head">
    <h1 class="display"><?= esc($order['order_reference']) ?></h1>
    <p><span class="status"><?= esc(ucfirst(str_replace('_', ' ', $order['status']))) ?></span> &middot; Placed <?= esc(date('d M Y', strtotime($order['created_at']))) ?></p>
</header>

<ul class="rows">
    <?php foreach ($items as $it): ?>
        <li><span><?= esc($it['product_name']) ?><small><?= esc($it['colour_name']) ?>, <?= esc($it['size_name']) ?> &times; <?= (int) $it['quantity'] ?></small></span><strong><?= fox_price($it['line_total']) ?></strong></li>
    <?php endforeach; ?>
</ul>

<dl class="totals">
    <div><dt>Subtotal</dt><dd><?= fox_price($order['subtotal']) ?></dd></div>
    <?php if ((float) $order['discount_amount'] > 0): ?><div><dt>Discount</dt><dd>&minus;<?= fox_price($order['discount_amount']) ?></dd></div><?php endif; ?>
    <div><dt>Delivery</dt><dd><?= (float) $order['shipping_amount'] > 0 ? fox_price($order['shipping_amount']) : 'Free' ?></dd></div>
    <div class="is-total"><dt>Total</dt><dd><?= fox_price($order['total_amount']) ?></dd></div>
</dl>

<dl class="acc-facts">
    <div><dt>Delivering to</dt><dd><?= esc($order['customer_name']) ?><br><?= esc(implode(', ', array_filter([$order['shipping_address_line1'], $order['shipping_address_line2'], $order['shipping_city'], $order['shipping_state']]))) ?> <?= esc($order['shipping_pin_code']) ?></dd></div>
    <?php if ($order['courier_name'] || $order['tracking_number'] || $order['tracking_url']): ?>
        <div><dt>Tracking</dt><dd>
            <?= esc(trim($order['courier_name'] . ' ' . $order['tracking_number'])) ?>
            <?php if (preg_match('#^https?://#i', (string) $order['tracking_url'])): ?>
                <br><a href="<?= esc($order['tracking_url'], 'attr') ?>" target="_blank" rel="noopener noreferrer">Track with the courier &#8599;</a>
            <?php endif; ?>
        </dd></div>
    <?php endif; ?>
</dl>

<div class="actions">
    <?php if (! empty($whatsappUrl)): ?>
        <a href="<?= esc($whatsappUrl, 'attr') ?>" target="_blank" rel="noopener noreferrer" class="fox-btn">Send Order on WhatsApp</a>
    <?php endif; ?>
    <a href="/track-order?ref=<?= esc($order['order_reference'], 'url') ?>" class="fox-btn is-ghost">Track order</a>
</div>

<?php if (! empty($history)): ?>
    <h2 class="sub is-spaced">Progress</h2>
    <ol class="timeline">
        <?php foreach ($history as $h): ?>
            <li><strong><?= esc(ucfirst(str_replace('_', ' ', $h['to_status']))) ?></strong><span><?= esc($h['note']) ?></span><small><?= esc(date('d M Y, h:i A', strtotime($h['created_at']))) ?></small></li>
        <?php endforeach; ?>
    </ol>
<?php endif; ?>

<?= $this->endSection() ?>
