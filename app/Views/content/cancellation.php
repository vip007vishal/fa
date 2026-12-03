<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>
<article class="page ed">
    <div class="container ed-wrap is-narrow">
        <?= view('content/head', [
            'eyebrow' => 'Order changes',
            'heading' => 'Cancellations',
            'lead'    => 'An order can be cancelled before it is shipped.',
        ]) ?>

        <div class="prose">
            <h2 class="sub">When</h2>
            <p>Ask while the order is Pending Confirmation or Confirmed, and in any case before it is shipped. You can check the current status on <a href="/track-order">Track order</a>.</p>

            <h2 class="sub is-spaced">How</h2>
            <p>Cancellation is handled by our team: <a href="/contact">contact the concierge</a> with your order reference and the email address or phone number on the order. When an order is cancelled, its reserved stock is released.</p>

            <h2 class="sub is-spaced">Already shipped</h2>
            <p>See <a href="/return-policy">returns and exchanges</a>.</p>
        </div>

        <?= view('content/related', ['links' => ['track', 'returns', 'shipping', 'contact']]) ?>
    </div>
</article>
<?= $this->endSection() ?>
