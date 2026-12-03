<?php
$hasStudio = ! empty($showStudio) && ! empty($studioData);
$q      = (string) ($filters['q'] ?? '');
$colour = (string) ($filters['colour'] ?? '');
$size   = (string) ($filters['size'] ?? '');
$sort   = (string) ($filters['sort'] ?? 'featured');
$cat    = (string) ($filters['cat'] ?? '');
$sorts  = ['featured' => 'Featured', 'newest' => 'Newest', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'best_sellers' => 'Best sellers'];
$isNew  = $mode === 'new-arrivals';
$tag    = $hasStudio || $isNew ? 'h2' : 'h1';
$activeCat = $category['slug'] ?? $cat;
?>
<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>

<?php if ($hasStudio): ?>
    <h1 class="fox-sr"><?= esc($heading) ?></h1>
    <?= view('style-studio/widget', ['studioData' => $studioData, 'isLoggedIn' => ! empty($customerUser), 'context' => 'shop'], ['saveData' => false]) ?>
<?php endif; ?>

<?php if ($isNew && ! empty($arrivalsHero)): ?>
    <?php
    $ah      = $arrivalsHeroSection ?? [];
    $ahImg   = ! empty($ah['image_desktop']) ? $ah['image_desktop'] : ($arrivalsImage ?? '/assets/images/homepage/new-arrivals-campaign.jpg');
    $ahMob   = ! empty($ah['image_mobile']) ? $ah['image_mobile'] : $ahImg;
    $ahAlt   = ! empty($ah['image_alt']) ? $ah['image_alt'] : 'FOX APPARELS New Season Campaign';
    $ahPos   = ! empty($ah['image_position']) ? $ah['image_position'] : '65% 18%';
    $ahEye   = ! empty($ah['eyebrow']) ? $ah['eyebrow'] : 'THE NEW SEASON / FOX EDIT 01';
    $ahTitle = ! empty($ah['title']) ? $ah['title'] : 'A fresh point of view.';
    $ahWords = preg_split('/\s+/', trim($ahTitle));
    $ahSplit = max(1, (int) floor(count($ahWords) / 2));
    $ahLine1 = implode(' ', array_slice($ahWords, 0, $ahSplit));
    $ahLine2 = implode(' ', array_slice($ahWords, $ahSplit));
    $ahBody  = ! empty($ah['body_text']) ? $ah['body_text'] : 'New pieces. New ways to wear them.';
    $ahCta   = ! empty($ah['cta_primary_text']) ? $ah['cta_primary_text'] : 'Explore the latest';
    $ahUrl   = ! empty($ah['cta_primary_url']) ? $ah['cta_primary_url'] : '#catalogue';
    ?>
    <section class="arrivals" id="arrivals-hero" aria-labelledby="arrivals-title">
        <figure class="arrivals-media">
            <picture>
                <source media="(max-width: 768px)" srcset="<?= esc($ahMob, 'attr') ?>">
                <img src="<?= esc($ahImg, 'attr') ?>" alt="<?= esc($ahAlt, 'attr') ?>" style="object-position: <?= esc($ahPos, 'attr') ?>;" fetchpriority="high">
            </picture>
        </figure>
        <div class="arrivals-overlay">
            <div class="arrivals-copy">
                <p class="arrivals-eyebrow"><?= esc($ahEye) ?></p>
                <h1 id="arrivals-title" class="arrivals-title"><?= esc($ahLine1) ?> <em><?= esc($ahLine2) ?></em></h1>
                <p class="arrivals-line"><?= esc($ahBody) ?></p>
                <div class="arrivals-actions">
                    <a class="arrivals-cta" href="<?= esc($ahUrl, 'attr') ?>"><?= esc($ahCta) ?> <span aria-hidden="true">&rarr;</span></a>
                    <span class="arrivals-count"><?= (int) $totalCount ?> <?= (int) $totalCount === 1 ? 'PIECE' : 'PIECES' ?> IN THE NEW EDIT</span>
                </div>
            </div>
            <span class="arrivals-season" aria-hidden="true">SEASON EDIT &middot; <?= date('Y') ?></span>
        </div>
    </section>
<?php endif; ?>

<section class="page catalogue" id="catalogue" data-mode="<?= esc($mode, 'attr') ?>" data-category="<?= esc($activeCat, 'attr') ?>">
    <div class="container">
        <header class="page-head">
            <<?= $tag ?> class="display" id="fox-catalogue-heading"><?= esc($mode === 'shop' ? 'Every piece' : $heading) ?></<?= $tag ?>>
            <p role="status"><strong id="fox-catalogue-count"><?= (int) $totalCount ?></strong> <span id="fox-catalogue-noun"><?= (int) $totalCount === 1 ? 'piece' : 'pieces' ?></span></p>
        </header>

        <nav class="cat-tabs" aria-label="Categories">
            <a href="/shop#catalogue" data-cat="" class="<?= $mode === 'shop' && $activeCat === '' ? 'is-active' : '' ?>">All</a>
            <?php foreach ($navCategories as $c): ?>
                <a href="/category/<?= esc($c['slug']) ?>#catalogue" data-cat="<?= esc($c['slug'], 'attr') ?>" class="<?= $activeCat === $c['slug'] ? 'is-active' : '' ?>"><?= esc($c['name']) ?></a>
            <?php endforeach; ?>
        </nav>

        <form id="fox-filter-form" class="filters" method="get" role="search" autocomplete="off">
            <?php if ($cat !== ''): ?><input type="hidden" name="cat" value="<?= esc($cat) ?>"><?php endif; ?>

            <input type="search" id="catalogue-search" name="q" placeholder="Search pieces" aria-label="Search pieces" value="<?= esc($q) ?>">

            <select name="size" aria-label="Size" data-fox-select>
                <option value="">All sizes</option>
                <?php foreach ($sizes as $sz): ?>
                    <option value="<?= esc($sz['code']) ?>" <?= $size === $sz['code'] ? 'selected' : '' ?>><?= esc($sz['name']) ?></option>
                <?php endforeach; ?>
            </select>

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

        <div id="fox-catalogue-results" class="results" aria-busy="false">
            <i class="results-bar" aria-hidden="true"></i>
            <p id="fox-catalogue-error" class="notice is-error" role="alert" hidden>The catalogue could not be updated. <button type="button">Try again</button></p>
            <div id="fox-catalogue-grid" class="fox-grid">
                <?php foreach ($products as $product): ?>
                    <?= view('components/product_card', ['product' => $product, 'wishlistProductIds' => $wishlistProductIds], ['saveData' => false]) ?>
                <?php endforeach; ?>
            </div>
            <p id="fox-catalogue-empty" class="fox-empty" <?= empty($products) ? '' : 'hidden' ?>>No pieces match these filters.</p>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
