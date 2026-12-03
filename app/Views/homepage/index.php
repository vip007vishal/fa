<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>

<?php
$hero      = $sections['hero'] ?? [];
$editorial = $sections['editorial_intro'] ?? [];
$studioSec = $sections['style_studio_intro'] ?? [];
$shopLook  = $sections['shop_the_look'] ?? [];
$story     = $sections['brand_story'] ?? [];
$card      = static fn (array $product) => view('components/product_card', ['product' => $product, 'wishlistProductIds' => $wishlistProductIds], ['saveData' => false]);

// Headline: the last word is set in italic.
$words = explode(' ', trim($hero['title'] ?? 'Wear your own story'));
$last  = array_pop($words);
$lead  = array_chunk($words, max(1, (int) ceil(count($words) / 2)));
?>

<!-- HERO -->
<section class="hero" aria-labelledby="hero-title">
    <div class="hero-rail is-left" aria-hidden="true">
        <span>FOX Apparels</span><i></i><span><?= esc($hero['eyebrow'] ?? 'The new collection') ?></span><i></i><span>N&ordm; 04</span>
    </div>

    <div class="hero-copy">
        <p class="hero-kicker"><?= esc($hero['eyebrow'] ?? 'The new collection') ?> <span>Autumn / Winter <?= date('y') ?></span></p>

        <h1 id="hero-title" class="hero-title">
            <?php foreach ($lead as $i => $line): ?>
                <span class="hero-line is-<?= $i + 1 ?>"><span><?= esc(implode(' ', $line)) ?></span></span>
            <?php endforeach; ?>
            <span class="hero-line is-last"><span><em><?= esc($last) ?></em></span></span>
        </h1>

        <figure class="hero-inset" data-parallax="-0.05">
            <img src="/assets/images/homepage/hero-editorial.jpg" alt="A man in a black shirt and pleated trousers" decoding="async">
            <figcaption>After dark<br><a href="/collections/obsidian-edit">The Obsidian Edit</a></figcaption>
        </figure>
    </div>

    <figure class="hero-photo">
        <img src="<?= esc($hero['image_desktop'] ?? '/assets/images/homepage/collection-intro.jpg') ?>" alt="A woman in an ivory overshirt and dark tailored trousers against a travertine wall" fetchpriority="high" data-parallax="0.08">
        <figcaption>Look 01 &mdash; Ivory overshirt, pleated trouser</figcaption>
    </figure>

    <div class="hero-rail is-right">
        <span aria-hidden="true">Made to be yours</span>
        <a href="#collection" class="hero-scroll"><span>Scroll</span><i></i></a>
    </div>

    <div class="hero-base">
        <p><?= esc($hero['body_text'] ?? 'Quiet tailoring, soft knitwear and pieces that move between your days.') ?></p>
        <a class="fox-link" href="<?= esc($hero['cta_primary_url'] ?? '/shop#catalogue') ?>"><?= esc($hero['cta_primary_text'] ?? 'Shop the collection') ?></a>
        <a class="fox-link" href="<?= esc($hero['cta_secondary_url'] ?? '#fox-style-studio') ?>"><?= esc($hero['cta_secondary_text'] ?? 'Build a look') ?></a>
    </div>
</section>

<!-- MARQUEE -->
<?php if ($marquee): ?>
<div class="marquee" aria-label="FOX APPARELS">
    <div class="marquee-track">
        <?php for ($rep = 0; $rep < 4; $rep++): ?>
            <div class="marquee-set"<?= $rep ? ' aria-hidden="true"' : '' ?>>
                <?php foreach ($marquee as $mq): ?><span><?= esc($mq['label']) ?></span><?php endforeach; ?>
            </div>
        <?php endfor; ?>
    </div>
</div>
<?php endif; ?>

<!-- COLLECTION INTRODUCTION -->
<section id="collection" class="intro">
    <div class="intro-photo" data-reveal="clip">
        <img src="<?= esc($editorial['image_desktop'] ?? '/assets/images/homepage/hero-editorial.jpg') ?>" alt="FOX APPARELS evening tailoring" loading="lazy">
    </div>
    <div class="intro-copy" data-reveal>
        <p class="fox-label"><?= esc($editorial['eyebrow'] ?? 'The collection') ?></p>
        <h2 class="display"><?= esc($editorial['title'] ?? 'A different kind of everyday') ?></h2>
        <p><?= esc($editorial['body_text'] ?? '') ?></p>
        <a class="fox-link" href="<?= esc($editorial['cta_primary_url'] ?? '/collections') ?>"><?= esc($editorial['cta_primary_text'] ?? 'Explore the collections') ?></a>
    </div>
</section>

<!-- NEW ARRIVALS: horizontal rail -->
<?php if ($newArrivals): ?>
<section class="section">
    <header class="section-head container">
        <h2 class="display">New <em>arrivals</em></h2>
        <div class="section-tools">
            <button type="button" class="fox-round" data-rail-prev="#rail-new" aria-label="Previous new arrivals">&larr;</button>
            <button type="button" class="fox-round" data-rail-next="#rail-new" aria-label="More new arrivals">&rarr;</button>
            <a class="fox-link" href="/new-arrivals">View all</a>
        </div>
    </header>
    <div id="rail-new" class="rail">
        <?php foreach ($newArrivals as $product): ?><?= $card($product) ?><?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- FEATURED: one large piece and four companions -->
<?php if ($featured): $star = $featured[0]; ?>
<section class="section featured">
    <div class="container featured-grid">
        <a class="featured-star" href="/product/<?= esc($star['slug']) ?>" data-reveal>
            <span class="featured-tag">The featured piece</span>
            <img src="<?= esc($star['main_image']) ?>" alt="<?= esc($star['name']) ?>" loading="lazy" decoding="async">
            <span class="featured-caption"><span class="display"><?= esc($star['name']) ?></span><span><?= fox_price($star['effective_price']) ?></span></span>
        </a>
        <div class="featured-side">
            <header>
                <h2 class="display">The <em>featured</em> edit</h2>
                <a class="fox-link" href="/collections">All collections</a>
            </header>
            <div class="featured-four">
                <?php foreach (array_slice($featured, 1, 4) as $product): ?><?= $card($product) ?><?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- STYLE STUDIO -->
<section class="studio-intro container" data-reveal>
    <p class="fox-label"><?= esc($studioSec['eyebrow'] ?? 'FOX Style Studio') ?></p>
    <h2 class="display"><?= esc($studioSec['title'] ?? 'Three pieces, your way') ?></h2>
    <p><?= esc($studioSec['body_text'] ?? '') ?></p>
</section>
<?= view('style-studio/widget', ['studioData' => $studioData, 'isLoggedIn' => (bool) $customerUser]) ?>

<!-- SHOP BY CATEGORY: expanding panels -->
<section class="section">
    <header class="section-head container">
        <h2 class="display">Shop by <em>category</em></h2>
        <a class="fox-link" href="/shop#catalogue">Everything</a>
    </header>
    <div class="cats container">
        <?php foreach ($navCategories as $cat): ?>
            <a class="cat" href="/category/<?= esc($cat['slug']) ?>">
                <img src="<?= esc($cat['image_path'] ?: '/assets/images/homepage/collection-intro.jpg') ?>" alt="" loading="lazy" decoding="async">
                <span class="cat-name"><?= esc($cat['name']) ?></span>
                <span class="cat-count"><?= (int) ($categoryCounts[$cat['id']] ?? 0) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- TRENDING: grid -->
<?php if ($trending): ?>
<section class="section is-tint">
    <header class="section-head container">
        <h2 class="display">Trending <em>now</em></h2>
        <a class="fox-link" href="/trending">View all</a>
    </header>
    <div class="container fox-grid">
        <?php foreach ($trending as $product): ?><?= $card($product) ?><?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- BEST SELLERS: numbered index -->
<?php if ($bestSellers): ?>
<section class="section">
    <div class="container ranked">
        <header>
            <p class="fox-label">Most chosen</p>
            <h2 class="display">Best <em>sellers</em></h2>
            <a class="fox-link" href="/best-sellers">View all</a>
        </header>
        <ol class="ranked-list">
            <?php foreach ($bestSellers as $i => $product): ?>
                <li data-reveal>
                    <a href="/product/<?= esc($product['slug']) ?>">
                        <span class="ranked-no"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
                        <span class="ranked-name"><?= esc($product['name']) ?><small><?= esc($product['category_name']) ?></small></span>
                        <span class="ranked-img"><img src="<?= esc($product['main_image']) ?>" alt="" loading="lazy" decoding="async"></span>
                        <span class="ranked-price"><?= fox_price($product['effective_price']) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>
<?php endif; ?>

<!-- SHOP THE LOOK -->
<?php if ($looks): ?>
<section class="section is-dark">
    <header class="section-head container">
        <div>
            <p class="fox-label"><?= esc($shopLook['eyebrow'] ?? 'Shop the look') ?></p>
            <h2 class="display"><?= esc($shopLook['title'] ?? 'Put together, not dressed up') ?></h2>
        </div>
        <p><?= esc($shopLook['body_text'] ?? '') ?></p>
    </header>
    <div class="container looks">
        <?php foreach ($looks as $i => $look): ?>
            <article class="look" data-reveal>
                <div class="look-stack">
                    <?php foreach ($look['pieces'] as $piece): ?>
                        <a class="look-piece is-<?= esc($piece['slot'], 'attr') ?>" href="/product/<?= esc($piece['product_slug']) ?>">
                            <img src="<?= esc($piece['transparent_image_path']) ?>" alt="<?= esc($piece['product_name']) ?>" loading="lazy" decoding="async">
                        </a>
                    <?php endforeach; ?>
                </div>
                <h3 class="display"><?= esc($look['title']) ?></h3>
                <p><?= esc($look['description']) ?></p>
                <div class="look-foot">
                    <span><?= fox_price(array_sum(array_column($look['pieces'], 'effective_price'))) ?></span>
                    <button type="button" class="fox-link" data-open-look="<?= esc(implode(',', array_column($look['pieces'], 'studio_item_id')), 'attr') ?>">Open in the Studio</button>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- PHILOSOPHY -->
<section class="philosophy">
    <div class="container">
        <p class="fox-label"><?= esc($story['eyebrow'] ?? 'Our way') ?></p>
        <h2 class="display" data-reveal><?= esc($story['title'] ?? 'Fewer pieces. Better company.') ?></h2>
        <div class="philosophy-foot" data-reveal>
            <p><?= esc($story['body_text'] ?? '') ?></p>
            <a class="fox-link" href="<?= esc($story['cta_primary_url'] ?? '/about') ?>"><?= esc($story['cta_primary_text'] ?? 'About the house') ?></a>
        </div>
    </div>
</section>

<!-- NEWSLETTER -->
<section class="subscribe">
    <div class="container subscribe-grid">
        <h2 class="display">Stay in the <em>loop</em></h2>
        <div>
            <p>Hear about new pieces and edits before they reach the rail.</p>
            <form class="fox-newsletter is-large" novalidate>
                <input type="email" name="email" placeholder="Your email address" aria-label="Email address" required>
                <button type="submit">Subscribe</button>
            </form>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
