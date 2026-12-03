<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>

<?php if (! empty($showStudio) && ! empty($studioData)): ?>
    <!-- FOX STYLE STUDIO AS SHOP / CATEGORY HERO -->
    <?= view('style-studio/widget', [
        'studioData'       => $studioData,
        'studioHeading'    => $heading === 'FOX Style Studio & Shop' ? 'FOX STYLE STUDIO' : ('STYLE WITH ' . strtoupper($heading)),
        'studioSubheading' => 'Combine Tops, Bottoms, and Footwear with intelligent luxury backdrops, or scroll below to browse the full catalogue.',
    ]) ?>
<?php else: ?>
    <section class="fox-section surface-charcoal" style="padding:4.5rem 0 3rem;">
        <div class="container">
            <span class="eyebrow">FOX APPARELS CATALOGUE</span>
            <h1 class="section-title" style="margin-bottom:0;"><?= esc($heading) ?></h1>
        </div>
    </section>
<?php endif; ?>

<section class="fox-section surface-obsidian" style="padding-top:3.5rem;">
    <div class="container">
        <!-- Category Pills + Filter Bar -->
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:1.25rem;padding-bottom:1.75rem;border-bottom:1px solid var(--fox-border-dark);margin-bottom:2.5rem;">
            <div style="display:flex;flex-wrap:wrap;gap:0.5rem;">
                <a href="/shop" class="fox-mood-pill <?= ($mode === 'shop') ? 'is-active' : '' ?>">All Pieces</a>
                <?php foreach ($navCategories as $c): ?>
                    <a href="/category/<?= esc($c['slug']) ?>" class="fox-mood-pill <?= ($category && $category['slug'] === $c['slug']) ? 'is-active' : '' ?>">
                        <?= esc($c['name']) ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <form id="fox-filter-form" style="display:flex;flex-wrap:wrap;gap:0.75rem;align-items:center;">
                <input type="hidden" name="mode" value="<?= esc($mode) ?>">
                <?php if ($category): ?>
                    <input type="hidden" name="category" value="<?= esc($category['slug']) ?>">
                <?php endif; ?>

                <select name="colour" class="fox-select" style="width:auto;padding:0.55rem 0.9rem;font-size:0.8rem;">
                    <option value="">All Colours</option>
                    <?php foreach ($colours as $cl): ?>
                        <option value="<?= esc($cl['slug']) ?>" <?= (($filters['colour'] ?? '') === $cl['slug']) ? 'selected' : '' ?>><?= esc($cl['name']) ?></option>
                    <?php endforeach; ?>
                </select>

                <select name="size" class="fox-select" style="width:auto;padding:0.55rem 0.9rem;font-size:0.8rem;">
                    <option value="">All Sizes</option>
                    <?php foreach ($sizes as $sz): ?>
                        <option value="<?= esc($sz['code']) ?>" <?= (($filters['size'] ?? '') === $sz['code']) ? 'selected' : '' ?>><?= esc($sz['name']) ?></option>
                    <?php endforeach; ?>
                </select>

                <select name="sort" class="fox-select" style="width:auto;padding:0.55rem 0.9rem;font-size:0.8rem;">
                    <option value="featured">Featured</option>
                    <option value="newest">Newest</option>
                    <option value="price_asc">Price: Low to High</option>
                    <option value="price_desc">Price: High to Low</option>
                    <option value="best_sellers">Best Sellers</option>
                </select>
            </form>
        </div>

        <div style="margin-bottom:1.5rem;font-size:0.8rem;color:var(--fox-grey);">
            Showing <strong id="fox-catalogue-count" style="color:var(--fox-ivory);"><?= (int) $totalCount ?></strong> refined pieces
        </div>

        <div id="fox-catalogue-grid" class="fox-product-grid">
            <?php if (empty($products)): ?>
                <p style="color:var(--fox-grey);">No garments match your current filter selection.</p>
            <?php else: ?>
                <?php foreach ($products as $product): ?>
                    <?= view('components/product_card', ['product' => $product, 'wishlistProductIds' => $wishlistProductIds]) ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var $form = jQuery('#fox-filter-form');
    $form.on('change', 'select', function () {
        jQuery.get('/api/products/filter', $form.serialize()).done(function (res) {
            if (res.success && res.data) {
                jQuery('#fox-catalogue-grid').html(res.data.html || '<p style="color:var(--fox-grey);">No matching garments found.</p>');
                jQuery('#fox-catalogue-count').text(res.data.total || 0);
            }
        });
    });
});
</script>

<?= $this->endSection() ?>
