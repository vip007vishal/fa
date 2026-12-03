<?php
$hasStudio = ! empty($showStudio) && ! empty($studioData);
$q      = (string) ($filters['q'] ?? '');
$colour = (string) ($filters['colour'] ?? '');
$size   = (string) ($filters['size'] ?? '');
$sort   = (string) ($filters['sort'] ?? 'featured');
$cat    = (string) ($filters['cat'] ?? '');
$sorts  = ['featured' => 'Featured', 'newest' => 'Newest', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'best_sellers' => 'Best sellers'];
$tag    = $hasStudio ? 'h2' : 'h1';
?>
<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>

<?php if ($hasStudio): ?>
    <h1 class="fox-sr"><?= esc($heading) ?></h1>
    <?= view('style-studio/widget', ['studioData' => $studioData, 'isLoggedIn' => ! empty($customerUser)]) ?>
<?php endif; ?>

<section class="page catalogue" id="catalogue">
    <div class="container">
        <header class="page-head">
            <<?= $tag ?> class="display"><?= esc($mode === 'shop' ? 'Every piece' : $heading) ?></<?= $tag ?>>
            <p><strong id="fox-catalogue-count"><?= (int) $totalCount ?></strong> pieces</p>
        </header>

        <nav class="cat-tabs" aria-label="Categories">
            <a href="/shop#catalogue" class="<?= $mode === 'shop' && $cat === '' ? 'is-active' : '' ?>">All</a>
            <?php foreach ($navCategories as $c): ?>
                <a href="/category/<?= esc($c['slug']) ?>#catalogue" class="<?= ($category && $category['slug'] === $c['slug']) || $cat === $c['slug'] ? 'is-active' : '' ?>"><?= esc($c['name']) ?></a>
            <?php endforeach; ?>
        </nav>

        <form id="fox-filter-form" class="filters" method="get" role="search">
            <input type="hidden" name="mode" value="<?= esc($mode) ?>">
            <?php if ($category): ?><input type="hidden" name="category" value="<?= esc($category['slug']) ?>"><?php endif; ?>
            <?php if ($cat !== ''): ?><input type="hidden" name="cat" value="<?= esc($cat) ?>"><?php endif; ?>

            <input type="search" name="q" placeholder="Search pieces" aria-label="Search pieces" value="<?= esc($q) ?>">

            <select name="size" aria-label="Size">
                <option value="">All sizes</option>
                <?php foreach ($sizes as $sz): ?>
                    <option value="<?= esc($sz['code']) ?>" <?= $size === $sz['code'] ? 'selected' : '' ?>><?= esc($sz['name']) ?></option>
                <?php endforeach; ?>
            </select>

            <select name="colour" aria-label="Colour">
                <option value="">All colours</option>
                <?php foreach ($colours as $cl): ?>
                    <option value="<?= esc($cl['slug']) ?>" <?= $colour === $cl['slug'] ? 'selected' : '' ?>><?= esc($cl['name']) ?></option>
                <?php endforeach; ?>
            </select>

            <label class="filters-check">
                <input type="checkbox" name="in_stock" value="1" <?= ! empty($filters['in_stock']) ? 'checked' : '' ?>> In stock only
            </label>

            <select name="sort" aria-label="Sort by" class="filters-sort">
                <?php foreach ($sorts as $value => $label): ?>
                    <option value="<?= $value ?>" <?= $sort === $value ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
            <noscript><button type="submit" class="fox-btn">Apply</button></noscript>
        </form>

        <div id="fox-catalogue-grid" class="fox-grid" aria-live="polite">
            <?php foreach ($products as $product): ?>
                <?= view('components/product_card', ['product' => $product, 'wishlistProductIds' => $wishlistProductIds], ['saveData' => false]) ?>
            <?php endforeach; ?>
        </div>
        <p id="fox-catalogue-empty" class="fox-empty" <?= empty($products) ? '' : 'hidden' ?>>No pieces match these filters.</p>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var $form = jQuery('#fox-filter-form');
    var timer = null, request = null;

    function run() {
        if (request) request.abort();
        request = jQuery.get('/api/products/filter', $form.serialize()).done(function (res) {
            if (!res.success) return;
            jQuery('#fox-catalogue-grid').html(res.data.html);
            jQuery('#fox-catalogue-count').text(res.data.total);
            jQuery('#fox-catalogue-empty').prop('hidden', res.data.total > 0);
        }).fail(function (xhr) {
            if (xhr.statusText !== 'abort') window.FoxApp.toast('Could not filter the catalogue.', true);
        });
    }

    $form.on('change', 'select, input[type="checkbox"]', run);
    $form.on('input', 'input[name="q"]', function () {
        clearTimeout(timer);
        timer = setTimeout(run, 280);
    });
    $form.on('submit', function (e) { e.preventDefault(); run(); });
});
</script>

<?= $this->endSection() ?>
