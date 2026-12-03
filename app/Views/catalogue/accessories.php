<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>

<?php
$ah      = $heroSection ?? [];
$ahActive = (int) ($ah['is_active'] ?? 1) === 1;
$ahImg   = ! empty($ah['image_desktop']) ? $ah['image_desktop'] : '/assets/images/homepage/accessories-campaign.jpg';
$ahMob   = ! empty($ah['image_mobile']) ? $ah['image_mobile'] : $ahImg;
$ahAlt   = ! empty($ah['image_alt']) ? $ah['image_alt'] : 'FOX APPARELS Luxury Accessories Campaign';
$ahPos   = ! empty($ah['image_position']) ? $ah['image_position'] : '50% 45%';
$ahEye   = ! empty($ah['eyebrow']) ? $ah['eyebrow'] : 'FOX APPARELS / OBJECTS & DETAIL';
$ahTitle = ! empty($ah['title']) ? $ah['title'] : 'Finished by the details.';
$ahWords = preg_split('/\s+/', trim($ahTitle));
$ahSplit = max(1, (int) ceil(count($ahWords) / 2));
$ahLine1 = implode(' ', array_slice($ahWords, 0, $ahSplit));
$ahLine2 = implode(' ', array_slice($ahWords, $ahSplit));
$ahBody  = ! empty($ah['body_text']) ? $ah['body_text'] : 'Eyewear, horology, full-grain leather goods and cashmere accents crafted to complete the wardrobe.';
$ahCta1  = ! empty($ah['cta_primary_text']) ? $ah['cta_primary_text'] : 'Explore accessories';
$ahUrl1  = ! empty($ah['cta_primary_url']) ? $ah['cta_primary_url'] : '#catalogue';

$q      = (string) ($filters['q'] ?? '');
$colour = (string) ($filters['colour'] ?? '');
$size   = (string) ($filters['size'] ?? '');
$sort   = (string) ($filters['sort'] ?? 'featured');
$sorts  = ['featured' => 'Featured', 'newest' => 'Newest', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'best_sellers' => 'Best sellers'];
$card   = static fn (array $product) => view('components/product_card', ['product' => $product, 'wishlistProductIds' => $wishlistProductIds], ['saveData' => false]);
?>

<?php if ($ahActive): ?>
<section class="campaign-hero" aria-labelledby="accessories-hero-title">
    <figure class="campaign-hero-media">
        <picture>
            <source media="(max-width: 768px)" srcset="<?= esc($ahMob, 'attr') ?>">
            <img src="<?= esc($ahImg, 'attr') ?>" alt="<?= esc($ahAlt, 'attr') ?>" style="object-position: <?= esc($ahPos, 'attr') ?>;" fetchpriority="high">
        </picture>
    </figure>
    <div class="campaign-hero-center">
        <p class="campaign-hero-eyebrow"><?= esc($ahEye) ?></p>
        <h1 id="accessories-hero-title" class="campaign-hero-title">
            <span class="campaign-hero-line"><?= esc($ahLine1) ?></span>
            <?php if ($ahLine2 !== ''): ?>
                <span class="campaign-hero-line is-italic"><?= esc($ahLine2) ?></span>
            <?php endif; ?>
        </h1>
        <p class="campaign-hero-sub"><?= esc($ahBody) ?></p>
        <div class="campaign-hero-actions">
            <a class="campaign-hero-cta" href="<?= esc($ahUrl1, 'attr') ?>"><?= esc($ahCta1) ?> <span aria-hidden="true">&rarr;</span></a>
            <a class="campaign-hero-link" href="/collections">View Collections</a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- EDITORIAL INTRO & SUBCATEGORY NAV -->
<section class="page">
    <div class="container">
        <div class="acc-intro">
            <div>
                <p class="fox-label">THE ACCESSORIES EDIT</p>
                <h2 class="display">Considered objects for <em>everyday</em> ritual.</h2>
            </div>
            <p>Each piece is photographed cleanly and paired with transparent craftsmanship details — from acetate &amp; gold eyewear to minimalist dress watches and full-grain leather goods.</p>
        </div>

        <nav class="acc-subnav" aria-label="Accessory sections">
            <?php if (! empty($sunglasses)): ?><a href="#acc-sunglasses">Sunglasses (<?= count($sunglasses) ?>)</a><?php endif; ?>
            <?php if (! empty($watches)): ?><a href="#acc-watches">Watches (<?= count($watches) ?>)</a><?php endif; ?>
            <?php if (! empty($leatherGoods)): ?><a href="#acc-leather">Leather Goods &amp; Belts (<?= count($leatherGoods) ?>)</a><?php endif; ?>
            <?php if (! empty($otherAcc)): ?><a href="#acc-other">Scarves &amp; Headwear (<?= count($otherAcc) ?>)</a><?php endif; ?>
            <a href="#catalogue">All Accessories (<?= (int) $totalCount ?>)</a>
        </nav>
    </div>
</section>

<!-- SUNGLASSES COLLECTION -->
<?php if (! empty($sunglasses)): ?>
<section id="acc-sunglasses" class="page acc-showcase">
    <div class="container">
        <header class="page-head">
            <span class="fox-label">EYEWEAR</span>
            <h2 class="display">Sunglasses <em>Collection</em></h2>
            <p>Sculpted frames with tinted UV lenses and warm gold hardware.</p>
        </header>
        <div class="acc-rail">
            <?php foreach ($sunglasses as $p): ?><?= $card($p) ?><?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- WATCHES COLLECTION (ESPRESSO ATELIER SHOWCASE) -->
<?php if (! empty($watches)): ?>
<section id="acc-watches" class="page acc-showcase is-espresso">
    <div class="container">
        <header class="page-head">
            <span class="fox-label">HOROLOGY</span>
            <h2 class="display">Timepieces &amp; <em>Watches</em></h2>
            <p>Minimalist dials, two-tone bracelets and architectural skeleton movements.</p>
        </header>
        <div class="acc-rail">
            <?php foreach ($watches as $p): ?><?= $card($p) ?><?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- LEATHER GOODS & OTHER ACCESSORIES -->
<?php if (! empty($leatherGoods) || ! empty($otherAcc)): ?>
<section id="acc-leather" class="page">
    <div class="container">
        <header class="page-head">
            <span class="fox-label">SMALL LEATHER GOODS &amp; TEXTILES</span>
            <h2 class="display">Belts, Wallets &amp; <em>Finishing Touches</em></h2>
        </header>
        <div id="acc-other" class="fox-grid">
            <?php foreach (array_merge($leatherGoods, $otherAcc) as $p): ?><?= $card($p) ?><?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- COMPLETE FILTERABLE ACCESSORIES CATALOGUE -->
<section class="page catalogue" id="catalogue" data-mode="accessories" data-category="accessories">
    <div class="container">
        <header class="page-head">
            <h2 class="display" id="fox-catalogue-heading">All Accessories</h2>
            <p role="status"><strong id="fox-catalogue-count"><?= (int) $totalCount ?></strong> <span id="fox-catalogue-noun"><?= (int) $totalCount === 1 ? 'piece' : 'pieces' ?></span></p>
        </header>

        <form id="fox-filter-form" class="filters" method="get" role="search" autocomplete="off">
            <input type="search" id="catalogue-search" name="q" placeholder="Search accessories" aria-label="Search accessories" value="<?= esc($q) ?>">

            <select name="colour" aria-label="Colour" data-fox-select>
                <option value="">All colours</option>
                <?php foreach ($colours as $cl): ?>
                    <option value="<?= esc($cl['slug']) ?>" <?= $colour === $cl['slug'] ? 'selected' : '' ?>><?= esc($cl['name']) ?></option>
                <?php endforeach; ?>
            </select>

            <label class="filters-check">
                <input type="checkbox" name="in_stock" value="1" <?= ! empty($filters['in_stock']) ? 'checked' : '' ?>> In stock only
            </label>

            <select name="sort" aria-label="Sort by" class="filters-sort" data-fox-select>
                <?php foreach ($sorts as $value => $label): ?>
                    <option value="<?= $value ?>" <?= $sort === $value ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
            <noscript><button type="submit" class="fox-btn">Apply</button></noscript>
        </form>

        <div id="fox-catalogue-results" class="results">
            <div class="results-bar" aria-hidden="true"></div>
            <div id="fox-catalogue-grid" class="fox-grid">
                <?php foreach ($products as $p): ?><?= $card($p) ?><?php endforeach; ?>
            </div>
            <p id="fox-catalogue-empty" class="blank"<?= $products ? ' hidden' : '' ?>>No accessories match those filters.</p>
            <p id="fox-catalogue-error" class="blank" hidden>Unable to refresh accessories right now. <button type="button" data-catalogue-retry>Try again</button></p>
        </div>
    </div>
</section>

<!-- FINAL EDITORIAL CTA -->
<section class="page collections-cta-band">
    <div class="container collections-cta-inner">
        <p class="fox-label">COMPLETE THE WARDROBE</p>
        <h2 class="display">Pair with our <em>Collections</em> &amp; Style Studio.</h2>
        <p>Explore three-piece curated looks or compose your own silhouette in the Style Studio.</p>
        <div style="display:flex;gap:1rem;flex-wrap:wrap;justify-content:center;">
            <a href="/collections" class="fox-btn">Explore Collections</a>
            <a href="/style-studio" class="fox-btn" style="background:transparent;color:var(--ivory);border-color:rgba(250,249,245,.45);">Open Style Studio</a>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
