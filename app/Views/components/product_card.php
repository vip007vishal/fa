<?php
$p = $product;
$inWishlist = in_array((int) $p['id'], $wishlistProductIds ?? [], true);
$firstAvailVar = null;
foreach ($p['variants'] as $v) {
    if ($v['available_stock'] > 0) {
        $firstAvailVar = $v['id'];
        break;
    }
}
?>
<article class="fox-card will-unfold" data-product-id="<?= (int) $p['id'] ?>" data-selected-variant="<?= (int) ($firstAvailVar ?? 0) ?>">
    <div class="fox-card-media">
        <a href="/product/<?= esc($p['slug']) ?>">
            <img src="<?= esc($p['main_image']) ?>" alt="<?= esc($p['name']) ?>" class="fox-card-img-main" loading="lazy">
            <img src="<?= esc($p['alt_image']) ?>" alt="" class="fox-card-img-alt" loading="lazy">
        </a>

        <div class="fox-card-badges">
            <?php if (! empty($p['is_new_arrival'])): ?>
                <span class="fox-pill">New</span>
            <?php endif; ?>
            <?php if (! empty($p['has_discount'])): ?>
                <span class="fox-pill fox-pill-sale">Price Edit</span>
            <?php endif; ?>
        </div>

        <button type="button" class="fox-card-fav <?= $inWishlist ? 'is-active' : '' ?>" data-wishlist-toggle data-product-id="<?= (int) $p['id'] ?>" aria-label="Save to Wishlist">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
        </button>

        <?php if (! empty($p['variants'])): ?>
        <div class="fox-card-quick">
            <div class="fox-card-sizes">
                <?php foreach ($p['variants'] as $v): ?>
                    <button type="button"
                            class="fox-size-chip <?= (int) $v['id'] === (int) $firstAvailVar ? 'is-selected' : '' ?>"
                            data-variant-id="<?= (int) $v['id'] ?>"
                            <?= $v['available_stock'] <= 0 ? 'disabled' : '' ?>>
                        <?= esc($v['size_name']) ?>
                    </button>
                <?php endforeach; ?>
            </div>
            <button type="button" class="btn-fox btn-fox-gold fox-card-quick-add" style="width:100%;padding:0.55rem 0.75rem;font-size:0.68rem;">
                Quick Add to Bag
            </button>
        </div>
        <?php endif; ?>
    </div>

    <div class="fox-card-meta"><?= esc($p['category_name']) ?></div>
    <h3 class="fox-card-title">
        <a href="/product/<?= esc($p['slug']) ?>"><?= esc($p['name']) ?></a>
    </h3>
    <div class="fox-card-price">
        <span><?= fox_price($p['effective_price']) ?></span>
        <?php if (! empty($p['has_discount'])): ?>
            <span class="fox-price-old"><?= fox_price($p['regular_price']) ?></span>
        <?php endif; ?>
    </div>

    <?php if (! empty($p['colours'])): ?>
    <div class="fox-card-swatches">
        <?php foreach ($p['colours'] as $idx => $cl): ?>
            <span class="fox-swatch <?= $idx === 0 ? 'is-selected' : '' ?>" style="background-color:<?= esc($cl['hex'], 'attr') ?>;" title="<?= esc($cl['name']) ?>"></span>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</article>
