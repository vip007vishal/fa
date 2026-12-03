<?php $this->setData(['showIntro' => true, 'loadThreeJs' => true]); ?>
<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>

<?php
$hero      = $sections['hero'] ?? [];
$editorial = $sections['editorial_intro'] ?? [];
$studioSec = $sections['style_studio_intro'] ?? [];
$priceEdit = $sections['price_edit'] ?? [];
$shopLook  = $sections['shop_the_look'] ?? [];
$story     = $sections['brand_story'] ?? [];
?>

<!-- 3. MAIN HERO -->
<section class="fox-hero">
    <div class="fox-hero-media">
        <img src="<?= esc($hero['image_desktop'] ?? '/assets/images/homepage/hero-editorial.jpg') ?>" alt="FOX APPARELS Campaign">
    </div>
    <div class="fox-hero-scrim"></div>
    <div id="fox-hero-canvas" class="fox-hero-canvas" aria-hidden="true"></div>

    <div class="container fox-hero-content">
        <span class="eyebrow"><?= esc($hero['eyebrow'] ?? 'AUTUMN / WINTER COLLECTION') ?></span>
        <h1 class="fox-hero-title"><?= esc($hero['title'] ?? 'STYLE HAS ITS OWN PRESENCE.') ?></h1>
        <p class="fox-hero-desc">
            <?= esc($hero['body_text'] ?? 'Architectural menswear crafted in obsidian blacks, warm ivories, and antique gold accents.') ?>
        </p>
        <div class="fox-hero-ctas">
            <a href="<?= esc($hero['cta_primary_url'] ?? '/shop') ?>" class="btn-fox btn-fox-gold">
                <?= esc($hero['cta_primary_text'] ?? 'Explore Collection') ?>
            </a>
            <a href="<?= esc($hero['cta_secondary_url'] ?? '/new-arrivals') ?>" class="btn-fox btn-fox-outline">
                <?= esc($hero['cta_secondary_text'] ?? 'New Arrivals') ?>
            </a>
        </div>
    </div>
</section>

<!-- 4. INFINITE FOX BRAND MARQUEE -->
<div class="fox-marquee" aria-label="FOX APPARELS Brand Identities">
    <div class="fox-marquee-track">
        <?php for ($rep = 0; $rep < 2; $rep++): ?>
            <?php foreach ($marquee as $mq): ?>
                <div class="fox-marquee-item">
                    <span><?= esc($mq['label']) ?></span>
                    <span class="fox-marquee-dot"></span>
                </div>
            <?php endforeach; ?>
        <?php endfor; ?>
    </div>
</div>

<!-- 5. EDITORIAL COLLECTION INTRODUCTION -->
<section class="fox-section surface-ivory">
    <div class="container fox-editorial-split">
        <div class="fox-editorial-media">
            <img src="<?= esc($editorial['image_desktop'] ?? '/assets/images/homepage/collection-intro.jpg') ?>" alt="FOX Atelier Collection" loading="lazy">
        </div>
        <div>
            <span class="eyebrow"><?= esc($editorial['eyebrow'] ?? 'THE ATELIER') ?></span>
            <h2 class="section-title"><?= esc($editorial['title'] ?? 'THE NEW EXPRESSION OF EVERYDAY STYLE.') ?></h2>
            <p style="color:#4B463D;max-width:480px;margin-bottom:2rem;">
                <?= esc($editorial['body_text'] ?? 'Every garment in the FOX APPARELS wardrobe is designed to move effortlessly from morning briefings to evening gatherings.') ?>
            </p>
            <a href="<?= esc($editorial['cta_primary_url'] ?? '/collections/ivory-atelier') ?>" class="btn-fox btn-fox-dark">
                <?= esc($editorial['cta_primary_text'] ?? 'Discover Ivory Atelier') ?>
            </a>
        </div>
    </div>
</section>

<!-- 6. NEW ARRIVALS SHOWCASE -->
<section class="fox-section surface-obsidian">
    <div class="container">
        <div class="fox-section-header">
            <div>
                <span class="eyebrow">JUST ARRIVED</span>
                <h2 class="section-title">New <em>Arrivals</em></h2>
            </div>
            <a href="/new-arrivals" class="btn-fox btn-fox-outline">View All New</a>
        </div>

        <div class="fox-product-grid">
            <?php foreach (array_slice($newArrivals, 0, 4) as $product): ?>
                <?= view('components/product_card', ['product' => $product, 'wishlistProductIds' => $wishlistProductIds]) ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 7. FOX STYLE STUDIO -->
<?= view('style-studio/widget', [
    'studioData'       => $studioData,
    'studioHeading'    => $studioSec['title'] ?? 'THE PERFECT LOOK, REFINED.',
    'studioSubheading' => $studioSec['body_text'] ?? null,
]) ?>

<!-- 8. CATEGORY DISCOVERY -->
<section class="fox-section surface-ivory">
    <div class="container">
        <div class="fox-section-header">
            <div>
                <span class="eyebrow">WARDROBE ARCHITECTURE</span>
                <h2 class="section-title">Discover by <em>Category</em></h2>
            </div>
            <a href="/shop" class="btn-fox btn-fox-outline-dark">Explore All</a>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1.5rem;">
            <?php foreach ($navCategories as $cat): ?>
                <a href="/category/<?= esc($cat['slug']) ?>" style="display:block;position:relative;aspect-ratio:4/5;overflow:hidden;background:#24221E;">
                    <img src="<?= esc($cat['image_path'] ?: '/assets/images/branding/placeholder-garment.png') ?>" alt="<?= esc($cat['name']) ?>" style="width:100%;height:100%;object-fit:cover;transition:transform 0.7s ease;" loading="lazy">
                    <div style="position:absolute;inset:0;background:linear-gradient(180deg,transparent 55%,rgba(16,16,15,0.86) 100%);display:flex;align-items:flex-end;padding:1.35rem;">
                        <div>
                            <div style="font-family:var(--font-display);font-size:1.6rem;color:var(--fox-ivory);"><?= esc($cat['name']) ?></div>
                            <span style="font-size:0.68rem;letter-spacing:0.18em;text-transform:uppercase;color:var(--fox-gold-light);">Explore →</span>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 9. TRENDING -->
<section class="fox-section surface-charcoal">
    <div class="container">
        <div class="fox-section-header">
            <div>
                <span class="eyebrow">IN DEMAND</span>
                <h2 class="section-title">THE <em>CURRENT</em> EDIT.</h2>
            </div>
            <a href="/trending" class="btn-fox btn-fox-outline">View Trending</a>
        </div>
        <div class="fox-product-grid">
            <?php foreach ($trending as $product): ?>
                <?= view('components/product_card', ['product' => $product, 'wishlistProductIds' => $wishlistProductIds]) ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 10. BEST SELLERS -->
<section class="fox-section surface-obsidian">
    <div class="container">
        <div class="fox-section-header">
            <div>
                <span class="eyebrow">CLIENT FAVOURITES</span>
                <h2 class="section-title">THE <em>SIGNATURE</em> SELECTION.</h2>
            </div>
            <a href="/best-sellers" class="btn-fox btn-fox-outline">View Best Sellers</a>
        </div>
        <div class="fox-product-grid">
            <?php foreach ($bestSellers as $product): ?>
                <?= view('components/product_card', ['product' => $product, 'wishlistProductIds' => $wishlistProductIds]) ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 11. THE PRICE EDIT -->
<?php if (! empty($offers)): ?>
<section class="fox-section surface-stone">
    <div class="container">
        <div class="fox-section-header">
            <div>
                <span class="eyebrow"><?= esc($priceEdit['eyebrow'] ?? 'CURATED VALUE') ?></span>
                <h2 class="section-title"><?= esc($priceEdit['title'] ?? 'THE PRICE EDIT.') ?></h2>
            </div>
            <a href="/offers" class="btn-fox btn-fox-dark">View Offers</a>
        </div>
        <div class="fox-product-grid">
            <?php foreach ($offers as $product): ?>
                <?= view('components/product_card', ['product' => $product, 'wishlistProductIds' => $wishlistProductIds]) ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- 12. SHOP THE LOOK -->
<section class="fox-section surface-obsidian">
    <div class="container fox-editorial-split">
        <div class="fox-editorial-media">
            <img src="<?= esc($shopLook['image_desktop'] ?? '/assets/images/homepage/shop-the-look.jpg') ?>" alt="Shop the Look" loading="lazy">
        </div>
        <div>
            <span class="eyebrow"><?= esc($shopLook['eyebrow'] ?? 'LOOKBOOK 01') ?></span>
            <h2 class="section-title"><?= esc($shopLook['title'] ?? 'DRESSED WITH DISTINCTION.') ?></h2>
            <p style="color:var(--fox-stone);margin-bottom:2rem;">
                <?= esc($shopLook['body_text'] ?? 'Inspect each piece from our signature courtyard look.') ?>
            </p>
            <div style="display:flex;flex-direction:column;gap:1rem;">
                <?php foreach ($lookProducts as $lp): ?>
                    <a href="/product/<?= esc($lp['slug']) ?>" style="display:flex;align-items:center;gap:1rem;padding:0.85rem;border:1px solid var(--fox-border-dark);background:var(--fox-charcoal);">
                        <img src="<?= esc($lp['main_image']) ?>" alt="" style="width:64px;height:80px;object-fit:cover;">
                        <div style="flex:1;">
                            <div style="font-size:0.68rem;letter-spacing:0.14em;text-transform:uppercase;color:var(--fox-gold);"><?= esc($lp['category_name']) ?></div>
                            <div style="font-size:0.96rem;font-weight:500;"><?= esc($lp['name']) ?></div>
                        </div>
                        <div style="font-weight:600;color:var(--fox-gold-light);"><?= fox_price($lp['effective_price']) ?></div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<!-- 13. BRAND PHILOSOPHY -->
<section class="fox-section surface-charcoal">
    <div class="container fox-editorial-split">
        <div>
            <span class="eyebrow"><?= esc($story['eyebrow'] ?? 'PHILOSOPHY') ?></span>
            <h2 class="section-title"><?= esc($story['title'] ?? "IT'S NOT JUST WHAT YOU WEAR.") ?></h2>
            <p style="color:var(--fox-stone);max-width:480px;margin-bottom:2rem;">
                <?= esc($story['body_text'] ?? '') ?>
            </p>
            <a href="<?= esc($story['cta_primary_url'] ?? '/about') ?>" class="btn-fox btn-fox-outline">
                <?= esc($story['cta_primary_text'] ?? 'Read Our Story') ?>
            </a>
        </div>
        <div class="fox-editorial-media">
            <img src="<?= esc($story['image_desktop'] ?? '/assets/images/homepage/brand-philosophy.jpg') ?>" alt="Craftsmanship" loading="lazy">
        </div>
    </div>
</section>

<!-- 14. CLIENT TESTIMONIALS -->
<section class="fox-section surface-ivory">
    <div class="container">
        <div style="text-align:center;max-width:600px;margin:0 auto 3.5rem;">
            <span class="eyebrow">CLIENT NOTES</span>
            <h2 class="section-title">Words from the <em>Wardrobe</em></h2>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:2rem;">
            <?php foreach ($testimonials as $tm): ?>
                <blockquote style="margin:0;padding:2rem;border:1px solid var(--fox-border-light);background:#FAF6EE;">
                    <div style="color:var(--fox-bronze);margin-bottom:0.85rem;">★★★★★</div>
                    <p style="font-family:var(--font-display);font-size:1.35rem;line-height:1.4;margin:0 0 1.25rem;">
                        “<?= esc($tm['quote']) ?>”
                    </p>
                    <footer style="font-size:0.78rem;letter-spacing:0.14em;text-transform:uppercase;color:#6E675C;">
                        <?= esc($tm['customer_name']) ?> — <?= esc($tm['customer_location']) ?>
                    </footer>
                </blockquote>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
