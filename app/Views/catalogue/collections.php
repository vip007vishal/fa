<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>

<?php
$ch      = $heroSection ?? [];
$chActive = (int) ($ch['is_active'] ?? 1) === 1;
$chImg   = ! empty($ch['image_desktop']) ? $ch['image_desktop'] : '/assets/images/homepage/collections-campaign.jpg';
$chMob   = ! empty($ch['image_mobile']) ? $ch['image_mobile'] : $chImg;
$chAlt   = ! empty($ch['image_alt']) ? $ch['image_alt'] : 'FOX APPARELS Seasonal Collections Campaign';
$chPos   = ! empty($ch['image_position']) ? $ch['image_position'] : '50% 25%';
$chEye   = ! empty($ch['eyebrow']) ? $ch['eyebrow'] : 'FOX APPARELS / SEASONAL EDITS';
$chTitle = ! empty($ch['title']) ? $ch['title'] : 'Dressing in complete harmony.';
$chWords = preg_split('/\s+/', trim($chTitle));
$chSplit = max(1, (int) ceil(count($chWords) / 2));
$chLine1 = implode(' ', array_slice($chWords, 0, $chSplit));
$chLine2 = implode(' ', array_slice($chWords, $chSplit));
$chBody  = ! empty($ch['body_text']) ? $ch['body_text'] : 'Three-piece pairings composed from the FOX catalogue, ready to wear together or restyle in the Studio.';
$chCta1  = ! empty($ch['cta_primary_text']) ? $ch['cta_primary_text'] : 'Explore the looks';
$chUrl1  = ! empty($ch['cta_primary_url']) ? $ch['cta_primary_url'] : '#curated-outfits';
$chCta2  = ! empty($ch['cta_secondary_text']) ? $ch['cta_secondary_text'] : 'Open Style Studio';
$chUrl2  = ! empty($ch['cta_secondary_url']) ? $ch['cta_secondary_url'] : '/style-studio';
?>

<?php if ($chActive): ?>
<section class="campaign-hero" aria-labelledby="collections-hero-title">
    <figure class="campaign-hero-media">
        <picture>
            <source media="(max-width: 768px)" srcset="<?= esc($chMob, 'attr') ?>">
            <img src="<?= esc($chImg, 'attr') ?>" alt="<?= esc($chAlt, 'attr') ?>" style="object-position: <?= esc($chPos, 'attr') ?>;" fetchpriority="high">
        </picture>
    </figure>
    <div class="campaign-hero-center">
        <p class="campaign-hero-eyebrow"><?= esc($chEye) ?></p>
        <h1 id="collections-hero-title" class="campaign-hero-title">
            <span class="campaign-hero-line"><?= esc($chLine1) ?></span>
            <?php if ($chLine2 !== ''): ?>
                <span class="campaign-hero-line is-italic"><?= esc($chLine2) ?></span>
            <?php endif; ?>
        </h1>
        <p class="campaign-hero-sub"><?= esc($chBody) ?></p>
        <div class="campaign-hero-actions">
            <a class="campaign-hero-cta" href="<?= esc($chUrl1, 'attr') ?>"><?= esc($chCta1) ?> <span aria-hidden="true">&rarr;</span></a>
            <?php if ($chCta2 !== ''): ?>
                <a class="campaign-hero-link" href="<?= esc($chUrl2, 'attr') ?>"><?= esc($chCta2) ?></a>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- CURATED 3-PIECE OUTFIT COMBINATIONS -->
<?php if (! empty($outfits)): ?>
<section id="curated-outfits" class="page collections-outfits">
    <div class="container">
        <header class="page-head">
            <span class="fox-label">THE CURATED EDIT &middot; <?= count($outfits) ?> COMPLETE LOOKS</span>
            <h2 class="display">Composed <em>Outfits</em></h2>
            <p>Each pairing brings together one top, one bottom and one footwear piece from our active collection.</p>
        </header>

        <div class="outfit-grid">
            <?php
            $layouts = ['is-staggered', 'is-diagonal', 'is-layered'];
            foreach ($outfits as $idx => $outfit):
                $layoutClass = $layouts[$idx % count($layouts)];
                $top    = $outfit['top'];
                $bottom = $outfit['bottom'];
                $shoe   = $outfit['footwear'];
                $studioHref = '/style-studio?items=' . urlencode($outfit['item_ids_param'])
                    . (! empty($outfit['theme_id']) ? '&theme=' . (int) $outfit['theme_id'] : '')
                    . '&title=' . urlencode($outfit['title']);
                $stageBg = ! empty($outfit['theme']['bg_hex']) ? $outfit['theme']['bg_hex'] : '#EEECE5';
                $isDark  = ($outfit['theme']['contrast_mode'] ?? 'light') === 'dark';
            ?>
                <article class="outfit-card <?= $layoutClass ?><?= $isDark ? ' is-dark-stage' : '' ?>">
                    <div class="outfit-stage" style="--outfit-bg: <?= esc($stageBg, 'attr') ?>;">
                        <span class="outfit-num">LOOK <?= str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) ?></span>
                        <?php if (! empty($outfit['mood']['name'])): ?>
                            <span class="outfit-mood"><?= esc($outfit['mood']['name']) ?></span>
                        <?php endif; ?>
                        <a href="/product/<?= esc($top['product_slug'], 'attr') ?>" class="outfit-piece is-top" title="<?= esc($top['product_name'], 'attr') ?>">
                            <img src="<?= esc($top['transparent_image_path'], 'attr') ?>" alt="<?= esc($top['product_name'], 'attr') ?>" loading="lazy" decoding="async">
                        </a>
                        <a href="/product/<?= esc($bottom['product_slug'], 'attr') ?>" class="outfit-piece is-bottom" title="<?= esc($bottom['product_name'], 'attr') ?>">
                            <img src="<?= esc($bottom['transparent_image_path'], 'attr') ?>" alt="<?= esc($bottom['product_name'], 'attr') ?>" loading="lazy" decoding="async">
                        </a>
                        <a href="/product/<?= esc($shoe['product_slug'], 'attr') ?>" class="outfit-piece is-footwear" title="<?= esc($shoe['product_name'], 'attr') ?>">
                            <img src="<?= esc($shoe['transparent_image_path'], 'attr') ?>" alt="<?= esc($shoe['product_name'], 'attr') ?>" loading="lazy" decoding="async">
                        </a>
                    </div>

                    <div class="outfit-body">
                        <div class="outfit-head">
                            <h3><?= esc($outfit['title']) ?></h3>
                            <strong class="outfit-total"><?= fox_price($outfit['combined_price']) ?></strong>
                        </div>
                        <?php if (! empty($outfit['description'])): ?>
                            <p class="outfit-desc"><?= esc($outfit['description']) ?></p>
                        <?php endif; ?>

                        <ul class="outfit-items">
                            <li>
                                <a href="/product/<?= esc($top['product_slug'], 'attr') ?>"><?= esc($top['product_name']) ?></a>
                                <span><?= fox_price($top['effective_price']) ?></span>
                            </li>
                            <li>
                                <a href="/product/<?= esc($bottom['product_slug'], 'attr') ?>"><?= esc($bottom['product_name']) ?></a>
                                <span><?= fox_price($bottom['effective_price']) ?></span>
                            </li>
                            <li>
                                <a href="/product/<?= esc($shoe['product_slug'], 'attr') ?>"><?= esc($shoe['product_name']) ?></a>
                                <span><?= fox_price($shoe['effective_price']) ?></span>
                            </li>
                        </ul>

                        <div class="outfit-foot">
                            <a href="<?= esc($studioHref, 'attr') ?>" class="fox-link" data-open-look="<?= esc($outfit['item_ids_param'], 'attr') ?>">Open in Style Studio &rarr;</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- THEMATIC COLLECTIONS -->
<?php if (! empty($collections)): ?>
<section class="page collections-thematic">
    <div class="container">
        <header class="page-head">
            <span class="fox-label">THEMATIC CHAPTERS</span>
            <h2 class="display">Signature <em>Collections</em></h2>
            <p>Edits of the catalogue, gathered around a palette or a way of dressing.</p>
        </header>
        <div class="collections">
            <?php foreach ($collections as $c): ?>
                <?php $banner = $c['banner_image'] ?: '/assets/images/homepage/collection-intro.jpg'; ?>
                <a href="/collections/<?= esc($c['slug']) ?>" class="<?= str_contains($banner, '/garments/') ? 'is-cutout' : '' ?>">
                    <span><img src="<?= esc($banner) ?>" alt="<?= esc($c['name']) ?>" loading="lazy"></span>
                    <h3><?= esc($c['name']) ?></h3>
                    <p><?= esc($c['subtitle']) ?></p>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- SHOP BY CATEGORY -->
<?php if (! empty($categories)): ?>
<section class="page collections-cats-band">
    <div class="container">
        <header class="page-head">
            <span class="fox-label">BROWSE BY SILHOUETTE</span>
            <h2 class="display">Shop by <em>Category</em></h2>
        </header>
        <div class="collections-cat-grid">
            <?php
            $quickCats = [
                ['label' => 'Tops', 'sub' => 'Jackets, Knitwear & Shirts', 'href' => '/shop?cat=jackets'],
                ['label' => 'Bottoms', 'sub' => 'Tailored Trousers & Skirts', 'href' => '/shop?cat=pants'],
                ['label' => 'Footwear', 'sub' => 'Loafers, Pumps & Flats', 'href' => '/category/footwear'],
                ['label' => 'Accessories', 'sub' => 'Sunglasses, Timepieces & Leather', 'href' => '/accessories'],
            ];
            foreach ($quickCats as $qc): ?>
                <a href="<?= esc($qc['href'], 'attr') ?>" class="collections-cat-tile">
                    <strong><?= esc($qc['label']) ?></strong>
                    <span><?= esc($qc['sub']) ?></span>
                    <i aria-hidden="true">&rarr;</i>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- FINAL EDITORIAL CTA -->
<section class="page collections-cta-band">
    <div class="container collections-cta-inner">
        <p class="fox-label">FOX STYLE STUDIO</p>
        <h2 class="display">Create your <em>own</em> combination.</h2>
        <p>Mix any top, bottom and footwear piece against our curated atelier backdrops.</p>
        <a href="/style-studio" class="fox-btn">Launch Style Studio &rarr;</a>
    </div>
</section>

<?= $this->endSection() ?>
