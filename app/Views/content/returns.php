<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>
<article class="page ed">
    <div class="container ed-wrap is-narrow">
        <?= view('content/head', [
            'eyebrow' => 'Client services',
            'heading' => 'Returns &amp; <em>exchanges</em>',
            'lead'    => 'A 14-day window for returns and size exchanges of unworn pieces.',
        ]) ?>

        <dl class="ed-facts">
            <div><dt>Window</dt><dd>14 days</dd></div>
            <div><dt>Condition</dt><dd>Unworn and unwashed</dd></div>
            <div><dt>Tags</dt><dd>All original tags intact</dd></div>
        </dl>

        <div class="prose">
            <h2 class="sub">How to request one</h2>
            <ol>
                <li><a href="/contact">Contact the concierge</a> within the window.</li>
                <li>Give your order reference, the piece, and whether you want a return or another size.</li>
                <li>Wait for our instructions before sending anything back.</li>
            </ol>

            <h2 class="sub is-spaced">Size exchanges</h2>
            <p>An exchange depends on the size you want being available. Exchanges for another size are prioritised where stock allows.</p>

            <h2 class="sub is-spaced">Amounts already paid</h2>
            <p>No payment is collected on this website. If you have paid for an order by an arrangement made with our team, ask the concierge how it will be handled.</p>
        </div>

        <?= view('content/related', ['links' => ['size', 'shipping', 'cancel', 'contact']]) ?>
    </div>
</article>
<?= $this->endSection() ?>
