<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>

<?php
$addr = $defaultAddress ?? [];
$errors = session()->getFlashdata('errors') ?? [];
// name, label, type, autocomplete, default, required, width
$fields = [
    ['customer_name', 'Full name', 'text', 'name', $addr['full_name'] ?? ($customerUser['name'] ?? ''), true, 'half'],
    ['customer_phone', 'Phone number', 'tel', 'tel', $addr['phone'] ?? ($customerUser['phone'] ?? ''), true, 'half'],
    ['customer_email', 'Email address', 'email', 'email', $customerUser['email'] ?? '', true, 'full'],
    ['shipping_address_line1', 'Address line 1', 'text', 'address-line1', $addr['address_line1'] ?? '', true, 'full'],
    ['shipping_address_line2', 'Address line 2 (optional)', 'text', 'address-line2', $addr['address_line2'] ?? '', false, 'full'],
    ['shipping_city', 'City', 'text', 'address-level2', $addr['city'] ?? '', true, 'third'],
    ['shipping_state', 'State', 'text', 'address-level1', $addr['state'] ?? '', true, 'third'],
    ['shipping_pin_code', 'PIN code', 'text', 'postal-code', $addr['pin_code'] ?? '', true, 'third'],
];
?>

<section class="page">
    <div class="container">
        <header class="page-head">
            <h1 class="display">Delivery details</h1>
            <p>Send us your order and our team will confirm it with you. No payment is collected on this website.</p>
        </header>

        <?php if ($errors): ?>
            <div class="notice is-error" role="alert"><?php foreach ($errors as $err): ?><div><?= esc($err) ?></div><?php endforeach; ?></div>
        <?php endif; ?>

        <form action="/checkout/submit" method="post" class="split">
            <?= csrf_field() ?>

            <div class="form-grid">
                <?php foreach ($fields as [$name, $label, $type, $auto, $default, $required, $width]): ?>
                    <label class="field is-<?= $width ?>">
                        <span><?= $label ?></span>
                        <input type="<?= $type ?>" name="<?= $name ?>" autocomplete="<?= $auto ?>" value="<?= esc(old($name, $default)) ?>" <?= $required ? 'required' : '' ?>>
                    </label>
                <?php endforeach; ?>
                <label class="field">
                    <span>Order note (optional)</span>
                    <textarea name="customer_note" rows="3" placeholder="Fit preferences or delivery instructions"><?= esc(old('customer_note')) ?></textarea>
                </label>
            </div>

            <aside class="panel">
                <h2>Your order</h2>
                <ul class="mini-lines">
                    <?php foreach ($cartSummary['items'] as $it): ?>
                        <li>
                            <img src="<?= esc($it['image_path']) ?>" alt="">
                            <div><?= esc($it['product_name']) ?><small><?= esc($it['colour_name']) ?>, <?= esc($it['size_name']) ?> &times; <?= (int) $it['quantity'] ?></small></div>
                            <span><?= fox_price($it['line_total']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <dl class="totals">
                    <div><dt>Subtotal</dt><dd><?= fox_price($cartSummary['subtotal']) ?></dd></div>
                    <?php if ($cartSummary['discount'] > 0): ?>
                        <div><dt>Discount</dt><dd>−<?= fox_price($cartSummary['discount']) ?></dd></div>
                    <?php endif; ?>
                    <div><dt>Shipping</dt><dd><?= $cartSummary['shipping'] > 0 ? fox_price($cartSummary['shipping']) : 'Complimentary' ?></dd></div>
                    <div class="is-total"><dt>Order total</dt><dd><?= fox_price($cartSummary['total']) ?></dd></div>
                </dl>
                <button type="submit" class="fox-btn is-block">Submit &amp; Send via WhatsApp</button>
                <p class="fine">Saves your order and opens WhatsApp directly to confirm with our team.</p>
            </aside>
        </form>
    </div>
</section>

<?= $this->endSection() ?>
