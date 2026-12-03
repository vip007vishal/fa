<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>
<?php $days = $zone['estimated_days'] ?? '3-5 business days'; ?>
<article class="page ed">
    <div class="container ed-wrap is-narrow">
        <?= view('content/head', [
            'eyebrow' => 'Dispatch & delivery',
            'heading' => 'Shipping',
            'lead'    => $zone ? 'Complimentary shipping across India on orders of ' . fox_price($zone['free_shipping_threshold']) . ' or more.' : 'How your order reaches you.',
        ]) ?>

        <dl class="ed-facts">
            <div><dt>Processing</dt><dd>24–48 business hours</dd></div>
            <div><dt>Standard delivery</dt><dd><?= esc($days) ?></dd></div>
            <?php if ($zone): ?>
                <div><dt>Charge below <?= fox_price($zone['free_shipping_threshold']) ?></dt><dd><?= fox_price($zone['flat_rate']) ?></dd></div>
            <?php endif; ?>
        </dl>

        <div class="prose">
            <h2 class="sub">How an order moves</h2>
            <ol>
                <li><strong>Submit.</strong> Send your order from the bag. No payment is collected on this website.</li>
                <li><strong>Confirm.</strong> The order is Pending Confirmation until our team reviews it and contacts you.</li>
                <li><strong>Prepare.</strong> Confirmed orders are processed and packed, usually within 24–48 business hours.</li>
                <li><strong>Deliver.</strong> Once shipped, standard delivery is estimated at <?= esc($days) ?>.</li>
            </ol>
            <p>These times are estimates.</p>

            <h2 class="sub is-spaced">Charges</h2>
            <p>The threshold applies to your order value after any discount. The bag and checkout show the shipping amount before you submit.</p>

            <h2 class="sub is-spaced">Following your parcel</h2>
            <p><a href="/track-order">Track your order</a> with its reference and your email or phone number. Courier and tracking details appear there once added.</p>
        </div>

        <?= view('content/related', ['links' => ['track', 'returns', 'cancel', 'contact']]) ?>
    </div>
</article>
<?= $this->endSection() ?>
