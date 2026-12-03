<?php
/**
 * @var array $product hydrated product row
 */
$p = $product;
$inWishlist = in_array((int) $p['id'], $wishlistProductIds ?? [], true);
$soldOut = ! array_filter($p['variants'], static fn ($v) => $v['available_stock'] > 0);
// Transparent studio cutouts sit on a tonal plate; admin-uploaded photographs fill it.
$isCutout = str_starts_with($p['main_image'], '/assets/images/garments/') || str_starts_with($p['main_image'], '/assets/images/accessories/');
$sizes = array_map(static fn ($v) => ['id' => (int) $v['id'], 'name' => $v['size_name'], 'colour' => $v['colour_name'], 'stock' => $v['available_stock']], $p['variants']);
?>
<article class="fox-card<?= $isCutout ? ' is-cutout' : '' ?><?= $soldOut ? ' is-sold-out' : '' ?>" data-reveal
         data-name="<?= esc($p['name'], 'attr') ?>"
         data-price="<?= esc(fox_price($p['effective_price']), 'attr') ?>"
         data-url="/product/<?= esc($p['slug'], 'attr') ?>"
         data-image="<?= esc($p['main_image'], 'attr') ?>"
         data-category="<?= esc($p['category_name'], 'attr') ?>"
         data-sizes="<?= esc(json_encode($sizes), 'attr') ?>">
    <div class="fox-card-media">
        <a href="/product/<?= esc($p['slug']) ?>" tabindex="-1">
            <img src="<?= esc($p['main_image']) ?>" alt="<?= esc($p['name']) ?>" loading="lazy" decoding="async">
        </a>

        <?php if ($soldOut): ?>
            <span class="fox-card-flag">Sold out</span>
        <?php elseif (! empty($p['has_discount'])): ?>
            <span class="fox-card-flag">Reduced</span>
        <?php elseif (! empty($p['is_new_arrival'])): ?>
            <span class="fox-card-flag">New</span>
        <?php endif; ?>

        <button type="button" class="fox-card-fav<?= $inWishlist ? ' is-active' : '' ?>" data-wishlist-toggle data-product-id="<?= (int) $p['id'] ?>" data-product-name="<?= esc($p['name'], 'attr') ?>" aria-label="<?= $inWishlist ? 'Remove ' . esc($p['name'], 'attr') . ' from wishlist' : 'Save ' . esc($p['name'], 'attr') . ' to wishlist' ?>" aria-pressed="<?= $inWishlist ? 'true' : 'false' ?>">
            <svg width="17" height="17" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.4"><path d="M12 20s-8-4.9-8-11a4.6 4.6 0 0 1 8-3 4.6 4.6 0 0 1 8 3c0 6.1-8 11-8 11Z"/></svg>
        </button>

        <button type="button" class="fox-card-quick" data-quickview>Quick view</button>
    </div>

    <div class="fox-card-info">
        <h3 class="fox-card-title"><a href="/product/<?= esc($p['slug']) ?>"><?= esc($p['name']) ?></a></h3>
        <div class="fox-card-price">
            <?php if (! empty($p['has_discount'])): ?><s><?= fox_price($p['regular_price']) ?></s><?php endif; ?>
            <span><?= fox_price($p['effective_price']) ?></span>
        </div>
        <div class="fox-card-meta">
            <?php foreach ($p['colours'] as $cl): ?>
                <span class="fox-dot" style="background:<?= esc($cl['hex'], 'attr') ?>" title="<?= esc($cl['name'], 'attr') ?>"></span>
            <?php endforeach; ?>
            <span><?= esc($p['category_name']) ?></span>
        </div>
    </div>
</article>
