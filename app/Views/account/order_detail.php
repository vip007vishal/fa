<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>
<section class="page">
    <div class="container page-narrow">
        <nav class="crumbs"><a href="/account">Account</a><a href="/account/orders">Orders</a><span><?= esc($order['order_reference']) ?></span></nav>
        <header class="page-head">
            <h1 class="display"><?= esc($order['order_reference']) ?></h1>
            <p><span class="status"><?= esc(ucwords(str_replace('_', ' ', $order['status']))) ?></span> &middot; Total <?= fox_price($order['total_amount']) ?></p>
        </header>

        <ul class="rows">
            <?php foreach ($items as $it): ?>
                <li><span><?= esc($it['product_name']) ?><small><?= esc($it['colour_name']) ?>, <?= esc($it['size_name']) ?> &times; <?= (int) $it['quantity'] ?></small></span><strong><?= fox_price($it['line_total']) ?></strong></li>
            <?php endforeach; ?>
        </ul>

        <?php if (! empty($history)): ?>
            <h2 class="sub is-spaced">Progress</h2>
            <ol class="timeline">
                <?php foreach ($history as $h): ?>
                    <li><strong><?= esc(ucwords(str_replace('_', ' ', $h['to_status']))) ?></strong><span><?= esc($h['note']) ?></span><small><?= esc(date('d M Y, h:i A', strtotime($h['created_at']))) ?></small></li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </div>
</section>
<?= $this->endSection() ?>
