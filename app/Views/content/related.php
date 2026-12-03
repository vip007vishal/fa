<?php
/* Related information closing every editorial page. $links: keys of $all. */
$all = [
    'tailoring' => ['/tailoring', 'Tailoring & Fit', 'Silhouettes, fits and choosing a size.'],
    'size'      => ['/size-guide', 'Size Guide', 'Available sizes and how to measure.'],
    'care'      => ['/materials-care', 'Materials & Care', 'Looking after your pieces.'],
    'faq'       => ['/faq', 'FAQ', 'Short answers, grouped by topic.'],
    'contact'   => ['/contact', 'Concierge', 'Ask about a piece or an order.'],
    'shipping'  => ['/shipping-policy', 'Shipping', 'Dispatch, delivery and charges.'],
    'returns'   => ['/return-policy', 'Returns & Exchanges', 'The 14-day window.'],
    'cancel'    => ['/cancellation-policy', 'Cancellations', 'Changing your mind before dispatch.'],
    'track'     => ['/track-order', 'Track Order', 'Follow an order by its reference.'],
    'studio'    => ['/style-studio', 'Style Studio', 'Compose a three-piece look.'],
    'shop'      => ['/shop', 'Shop', 'Every piece in the collection.'],
];
?>
<nav class="ed-related" aria-label="Related information">
    <h2 class="fox-label">Read next</h2>
    <ul>
        <?php foreach ($links as $key): [$href, $name, $note] = $all[$key]; ?>
            <li><a href="<?= $href ?>"><strong><?= esc($name) ?></strong><span><?= esc($note) ?></span></a></li>
        <?php endforeach; ?>
    </ul>
</nav>
