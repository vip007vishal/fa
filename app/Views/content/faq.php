<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>
<?php
$fee  = $zone ? fox_price($zone['flat_rate']) : null;
$free = $zone ? fox_price($zone['free_shipping_threshold']) : null;
$days = $zone['estimated_days'] ?? '3-5 business days';

// Answers are trusted markup written here; database values are formatted or escaped.
$groups = [
    'products' => ['Products', [
        ['Where do I find fabric, fit and care details?', 'On each product page, wherever they have been recorded, together with the style code. See also <a href="/materials-care">Materials &amp; Care</a>.'],
        ['Is every colour and size always available?', 'No. The product page shows which combinations can be ordered right now.'],
        ['Can I save a piece for later?', 'Yes. Use the heart on a piece to add it to your <a href="/wishlist">wishlist</a>.'],
    ]],
    'sizing' => ['Sizing and fit', [
        ['Which sizes do you offer?', 'Letter sizes for tops, waist sizes for bottoms and UK sizes for footwear. The <a href="/size-guide">size guide</a> lists them all.'],
        ['Do you publish garment measurements?', 'Not yet. Ask the <a href="/contact">concierge</a> for the measurements of a specific piece.'],
        ['I am between sizes. What should I do?', 'Read <a href="/tailoring#size">choosing the right size</a>, then ask the concierge about that piece.'],
    ]],
    'studio' => ['Style Studio', [
        ['What is the Style Studio?', 'A place to combine three kinds of piece (a top, a bottom and footwear) and see them together. <a href="/style-studio">Open it</a>.'],
        ['How do I change the pieces?', 'Drag or swipe a row, or use the arrow keys. Shuffle changes the unlocked rows; lock a row to keep that piece. A mood narrows the suggestions.'],
        ['Can I buy a whole look?', 'Yes. Choose a size for each piece, then add the look to your bag.'],
        ['Do I need an account to save a look?', 'Yes. Saved looks appear in your account, and each has a link you can share. Anyone with that link can view the look.'],
        ['Does it show how clothes will fit me?', 'No. It shows how pieces look together, not how they fit your body.'],
    ]],
    'orders' => ['Orders', [
        ['Do I pay on the website?', 'No. No payment is collected on this website. You submit your order and our team confirms it with you.'],
        ['What happens after I submit an order?', 'It is marked Pending Confirmation and the stock is reserved. Our team reviews it and contacts you.'],
        ['Do I need an account to order?', 'No. An account lets you see your order history and saved addresses.'],
        ['Can I cancel?', 'Contact the concierge before the order is shipped. See <a href="/cancellation-policy">cancellations</a>.'],
    ]],
    'delivery' => ['Delivery', [
        ['How long does delivery take?', 'Confirmed orders are usually processed within 24–48 business hours. Standard delivery is estimated at ' . esc($days) . '. These are estimates.'],
        ['What does delivery cost?', $free ? 'Complimentary when your order after discounts is ' . $free . ' or more; otherwise ' . $fee . '. Your bag shows the amount before you submit.' : 'Your bag shows any delivery charge before you submit.'],
    ]],
    'returns' => ['Returns and exchanges', [
        ['What is the return window?', '14 days, for unworn and unwashed pieces with all original tags.'],
        ['Can I exchange for another size?', 'Yes, within the same window, subject to that size being available.'],
        ['How do I start a return or exchange?', 'Contact the <a href="/contact">concierge</a> with your order reference. See <a href="/return-policy">returns</a>.'],
    ]],
    'accounts' => ['Accounts', [
        ['What can I do in my account?', 'See orders and saved looks, manage delivery addresses, edit your name and phone number, and change your password. <a href="/account">Open your account</a>.'],
        ['Can I change my email address?', 'Not online. Contact the concierge.'],
        ['I have forgotten my password.', 'There is no online reset at present. Contact the concierge for help.'],
    ]],
    'tracking' => ['Order tracking', [
        ['How do I track an order?', 'Use <a href="/track-order">Track order</a> with your order reference and the email address or phone number on the order.'],
        ['What do the statuses mean?', 'They follow the order from Pending Confirmation through Confirmed, Processing, Packed, Shipped, Out for Delivery and Delivered. Courier details appear once they are added to the order.'],
    ]],
];
?>
<article class="page ed">
    <div class="container ed-wrap">
        <?= view('content/head', [
            'eyebrow' => 'Information',
            'heading' => 'Questions, <em>answered</em>',
            'lead'    => 'Short answers about our pieces, the Style Studio and your orders.',
        ]) ?>

        <div class="ed-cols">
            <nav class="ed-index" aria-label="Question topics">
                <?php foreach ($groups as $id => [$title]): ?><a href="#<?= $id ?>"><?= esc($title) ?></a><?php endforeach; ?>
            </nav>
            <div>
                <?php foreach ($groups as $id => [$title, $questions]): ?>
                    <section class="ed-faq" id="<?= $id ?>">
                        <h2 class="sub"><?= esc($title) ?></h2>
                        <?php foreach ($questions as [$q, $a]): ?>
                            <details>
                                <summary><?= esc($q) ?></summary>
                                <p><?= $a ?></p>
                            </details>
                        <?php endforeach; ?>
                    </section>
                <?php endforeach; ?>
                <?= view('content/concierge', ['text' => 'Did not find your answer?']) ?>
            </div>
        </div>

        <?= view('content/related', ['links' => ['shipping', 'returns', 'size', 'track']]) ?>
    </div>
</article>
<?= $this->endSection() ?>
