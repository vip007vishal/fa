<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>

<section class="page">
    <div class="container page-narrow">
        <header class="page-head"><h1 class="display">Track your order</h1><p>Enter your order reference with the email address or phone number on the order.</p></header>

        <form method="post" action="/track-order" class="form-grid track-form">
            <?= csrf_field() ?>
            <label class="field is-half"><span>Order reference</span><input type="text" name="order_reference" value="<?= esc($refInput ?? '') ?>" required></label>
            <label class="field is-half"><span>Email or phone number</span><input type="text" name="contact" required></label>
            <div class="field"><button type="submit" class="fox-btn">Track</button></div>
        </form>

        <?php if (! empty($errorMsg)): ?>
            <div class="notice is-error" role="alert"><?= esc($errorMsg) ?></div>
        <?php endif; ?>

        <?php if (! empty($order)): ?>
            <div class="panel">
                <div class="fox-line">
                    <h2><?= esc($order['order_reference']) ?></h2>
                    <span class="status"><?= esc(ucwords(str_replace('_', ' ', $order['status']))) ?></span>
                </div>
                <?php if (! empty($order['courier_name']) || ! empty($order['tracking_number'])): ?>
                    <p class="notice">
                        Courier: <?= esc($order['courier_name']) ?> &middot; Tracking: <?= esc($order['tracking_number']) ?>
                        <?php if (! empty($order['tracking_url']) && preg_match('#^https?://#i', $order['tracking_url'])): ?>
                            &middot; <a href="<?= esc($order['tracking_url']) ?>" target="_blank" rel="noopener">Open courier page</a>
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
                <ol class="timeline">
                    <?php foreach ($history as $h): ?>
                        <li>
                            <strong><?= esc(ucwords(str_replace('_', ' ', $h['to_status']))) ?></strong>
                            <span><?= esc($h['note']) ?></span>
                            <small><?= esc(date('d M Y, h:i A', strtotime($h['created_at']))) ?></small>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        <?php endif; ?>
    </div>
</section>

<?= $this->endSection() ?>
