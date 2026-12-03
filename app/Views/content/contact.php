<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>
<article class="page ed">
    <div class="container ed-wrap">
        <?= view('content/head', [
            'eyebrow' => 'Client services',
            'heading' => 'The FOX <em>concierge</em>',
            'lead'    => 'Ask about a piece before you order it, or get help with an order you have placed.',
        ]) ?>

        <div class="ed-contact">
            <?php if ($contactEmail !== ''): ?>
                <a href="mailto:<?= esc($contactEmail, 'attr') ?>"><span class="fox-label">Email</span><strong><?= esc($contactEmail) ?></strong></a>
            <?php endif; ?>
            <?php if ($contactPhone !== ''): ?>
                <a href="tel:<?= esc(preg_replace('/[^0-9+]/', '', $contactPhone), 'attr') ?>"><span class="fox-label">Phone</span><strong><?= esc($contactPhone) ?></strong></a>
            <?php endif; ?>
        </div>
        <?php if ($contactHours !== ''): ?>
            <p class="muted">Available <?= esc($contactHours) ?>.</p>
        <?php endif; ?>

        <section class="ed-section ed-pair prose">
            <div>
                <h2 class="sub">We can help with</h2>
                <ul>
                    <li>Sizing and fit of a specific piece</li>
                    <li>Material and care questions</li>
                    <li>Styling a piece you are considering</li>
                    <li>Confirming, changing or cancelling an order before dispatch</li>
                    <li>Returns and size exchanges</li>
                    <li>Account help, such as a forgotten password</li>
                </ul>
            </div>
            <div>
                <h2 class="sub">So we can help quickly</h2>
                <p>For an order, include your order reference and the email address or phone number used. For a piece, include its name or style code, your usual size and the question. Please never send passwords or card details.</p>
                <p><a class="fox-link" href="/track-order">Track an order</a></p>
            </div>
        </section>

        <?= view('content/related', ['links' => ['faq', 'returns', 'size', 'shipping']]) ?>
    </div>
</article>
<?= $this->endSection() ?>
