<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>

<?php
$p = $product;
$inWishlist = in_array((int) $p['id'], $wishlistProductIds, true);
$colourList = $p['colours'];
$firstVariant = null;
foreach ($p['variants'] as $v) {
    if ($v['available_stock'] > 0) { $firstVariant = $v; break; }
}
$activeColour = (int) ($firstVariant['colour_id'] ?? ($colourList[0]['id'] ?? 0));
$activeName = array_column($colourList, 'name', 'id')[$activeColour] ?? '';
$specs = ['Material' => $p['material'] ?? '', 'Fabric' => $p['fabric'] ?? '', 'Fit' => $p['fit'] ?? '', 'Occasion' => $p['occasion'] ?? '', 'Care' => $p['care_instructions'] ?? '', 'Style code' => $p['sku']];
?>

<div class="page page-pdp">
    <div class="container">
        <nav class="crumbs" aria-label="Breadcrumb">
            <a href="/">Home</a><a href="/category/<?= esc($p['category_slug']) ?>"><?= esc($p['category_name']) ?></a><span><?= esc($p['name']) ?></span>
        </nav>

        <div class="pdp">
            <div class="pdp-gallery <?= count($images) > 1 ? 'has-many' : '' ?>">
                <?php foreach ($images as $i => $img): ?>
                    <figure class="<?= str_contains($img['image_path'], '/garments/') ? 'is-cutout' : '' ?>">
                        <img src="<?= esc($img['image_path']) ?>" alt="<?= esc($img['alt_text'] ?: $p['name']) ?>" <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
                    </figure>
                <?php endforeach; ?>
            </div>

            <div class="pdp-info">
                <p class="fox-label"><?= esc($p['category_name']) ?></p>
                <h1 class="display"><?= esc($p['name']) ?></h1>
                <p class="pdp-price">
                    <?php if (! empty($p['has_discount'])): ?><s><?= fox_price($p['regular_price']) ?></s><?php endif; ?>
                    <?= fox_price($p['effective_price']) ?>
                </p>
                <p class="pdp-desc"><?= esc($p['description']) ?></p>

                <?php if ($colourList): ?>
                    <div class="pdp-option">
                        <div class="fox-line"><span>Colour: <strong data-colour-name><?= esc($activeName) ?></strong></span></div>
                        <div class="pdp-colours">
                            <?php foreach ($colourList as $c): ?>
                                <button type="button" data-colour="<?= (int) $c['id'] ?>" data-name="<?= esc($c['name']) ?>" style="--swatch:<?= esc($c['hex']) ?>" aria-pressed="<?= (int) $c['id'] === $activeColour ? 'true' : 'false' ?>" aria-label="<?= esc($c['name']) ?>"></button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="pdp-option">
                    <div class="fox-line"><span>Size</span><a href="/size-guide">Size guide</a></div>
                    <div class="fox-sizes" id="pdp-size-list">
                        <?php foreach ($p['variants'] as $v): ?>
                            <button type="button" data-variant="<?= (int) $v['id'] ?>" data-colour-id="<?= (int) $v['colour_id'] ?>" data-stock="<?= (int) $v['available_stock'] ?>"
                                    aria-pressed="<?= $firstVariant && (int) $v['id'] === (int) $firstVariant['id'] ? 'true' : 'false' ?>"
                                    <?= $v['available_stock'] <= 0 ? 'disabled' : '' ?> <?= (int) $v['colour_id'] === $activeColour ? '' : 'hidden' ?>><?= esc($v['size_name']) ?></button>
                        <?php endforeach; ?>
                    </div>
                    <p class="pdp-stock" id="pdp-stock" aria-live="polite"></p>
                </div>

                <div class="pdp-actions">
                    <button type="button" id="pdp-add-to-bag" class="fox-btn" <?= $firstVariant ? '' : 'disabled' ?>><?= $firstVariant ? 'Add to bag' : 'Sold out' ?></button>
                    <button type="button" class="fox-btn is-ghost pdp-wish <?= $inWishlist ? 'is-active' : '' ?>" data-wishlist-toggle data-product-id="<?= (int) $p['id'] ?>" aria-pressed="<?= $inWishlist ? 'true' : 'false' ?>">
                        <span class="when-off">Add to wishlist</span><span class="when-on">In your wishlist</span>
                    </button>
                </div>

                <?php if ($p['studio_slot'] !== 'none'): ?>
                    <a class="fox-link" href="/style-studio?lock_product=<?= (int) $p['id'] ?>">Style this in the Studio</a>
                <?php endif; ?>

                <div class="pdp-details">
                    <details open>
                        <summary>Details</summary>
                        <dl>
                            <?php foreach (array_filter($specs) as $label => $value): ?>
                                <div><dt><?= $label ?></dt><dd><?= esc($value) ?></dd></div>
                            <?php endforeach; ?>
                        </dl>
                    </details>
                    <details>
                        <summary>Delivery and returns</summary>
                        <p>Orders are confirmed by our team before dispatch. No payment is collected on this website. See our <a href="/shipping-policy">shipping</a> and <a href="/return-policy">return</a> policies, and <a href="/materials-care">materials and care</a>.</p>
                    </details>
                </div>
            </div>
        </div>

        <?php foreach ([['Complete the look', $completeLook ?? []], ['You may also like', $related ?? []]] as [$title, $list]): ?>
            <?php if (! empty($list)): ?>
                <section class="pdp-more">
                    <h2 class="display"><?= $title ?></h2>
                    <div class="fox-grid">
                        <?php foreach (array_slice($list, 0, 4) as $item): ?>
                            <?= view('components/product_card', ['product' => $item, 'wishlistProductIds' => $wishlistProductIds], ['saveData' => false]) ?>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var $sizes = jQuery('#pdp-size-list button');
    var $add = jQuery('#pdp-add-to-bag');

    function sync() {
        var $on = $sizes.filter('[aria-pressed="true"]');
        var stock = Number($on.data('stock') || 0);
        var any = $sizes.filter(':not([hidden]):not(:disabled)').length > 0;
        jQuery('#pdp-stock').text(!any ? 'This colour is sold out.' : (!$on.length ? 'Choose a size.' : (stock <= 3 ? 'Only ' + stock + ' left in this size.' : 'In stock.')));
        $add.prop('disabled', !$on.length).text(any ? 'Add to bag' : 'Sold out');
    }

    $sizes.on('click', function () {
        $sizes.attr('aria-pressed', 'false');
        jQuery(this).attr('aria-pressed', 'true');
        sync();
    });

    jQuery('.pdp-colours button').on('click', function () {
        var id = Number(this.dataset.colour);
        jQuery(this).attr('aria-pressed', 'true').siblings().attr('aria-pressed', 'false');
        jQuery('[data-colour-name]').text(this.dataset.name);
        var size = $sizes.filter('[aria-pressed="true"]').text();
        $sizes.attr('aria-pressed', 'false').each(function () {
            this.hidden = Number(this.dataset.colourId) !== id;
        });
        var $open = $sizes.filter(':not([hidden]):not(:disabled)');
        var $same = $open.filter(function () { return this.textContent === size; });
        ($same.length ? $same : $open).first().attr('aria-pressed', 'true');
        sync();
    });

    $add.on('click', function () {
        var variant = $sizes.filter('[aria-pressed="true"]').data('variant');
        if (!variant) {
            window.FoxApp.toast('Please choose a size.', true);
            return;
        }
        window.FoxApp.addToBag(variant, $add);
    });

    sync();
});
</script>

<?= $this->endSection() ?>
