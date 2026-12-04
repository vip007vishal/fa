<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#F5F2EA">
    <title><?= esc($pageTitle ?? 'FOX APPARELS') ?></title>
    <meta name="description" content="<?= esc($metaDesc ?? 'FOX APPARELS: considered tailoring, knitwear and footwear, with the interactive FOX Style Studio.') ?>">
    <meta name="csrf-token" content="<?= esc(csrf_hash()) ?>">
    <link rel="canonical" href="<?= esc(current_url()) ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;0,600;1,300;1,400;1,500;1,600&family=Manrope:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="/assets/css/fox-design.css?v=20">
    <?php if (($bodyClass ?? '') === 'is-home'): ?>
        <?php $heroDesktop = $sections['hero']['image_desktop'] ?? '/assets/images/homepage/hero-editorial.jpg'; ?>
        <?php $heroMobile = $sections['hero']['image_mobile'] ?: $heroDesktop; ?>
        <link rel="preload" as="image" href="<?= esc($heroDesktop, 'attr') ?>" media="(min-width: 901px)">
        <link rel="preload" as="image" href="<?= esc($heroMobile, 'attr') ?>" media="(max-width: 900px)">
        <link rel="stylesheet" href="/assets/css/fox-home.css?v=10">
    <?php else: ?>
        <?php if (! empty($arrivalsHero) && ! empty($arrivalsImage)): ?>
            <link rel="preload" as="image" href="<?= esc($arrivalsImage, 'attr') ?>">
        <?php endif; ?>
        <link rel="stylesheet" href="/assets/css/fox-pages.css?v=10">
    <?php endif; ?>
    <?php if (! empty($loadStudio)): ?>
        <link rel="stylesheet" href="/assets/css/fox-studio.css?v=10">
    <?php endif; ?>
    <?php
    $hex = static fn (string $key, string $def): string => preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($v = fox_setting($key, $def))) ? $v : $def;
    $hFont = in_array(fox_setting('heading_font', 'Cormorant Garamond'), ['Cormorant Garamond', 'Playfair Display'], true) ? fox_setting('heading_font', 'Cormorant Garamond') : 'Cormorant Garamond';
    $bFont = in_array(fox_setting('body_font', 'Manrope'), ['Manrope', 'Inter'], true) ? fox_setting('body_font', 'Manrope') : 'Manrope';
    $btnRadius = fox_setting('button_style', 'sharp') === 'rounded' ? '99px' : '2px';
    ?>
    <style id="fox-appearance-tokens">
        :root {
            --ivory: <?= $hex('page_bg_hex', '#F5F2EA') ?>;
            --ivory-soft: <?= $hex('header_bg_hex', '#FAF9F5') ?>;
            --ink: <?= $hex('brand_primary_hex', '#171715') ?>;
            --espresso: <?= $hex('brand_secondary_hex', '#30221D') ?>;
            --gold: <?= $hex('brand_accent_hex', '#C3AE7D') ?>;
            --line: <?= $hex('border_hex', '#DCDAD1') ?>;
            --serif: '<?= esc($hFont, 'css') ?>', 'Times New Roman', serif;
            --sans: '<?= esc($bFont, 'css') ?>', system-ui, -apple-system, 'Segoe UI', sans-serif;
        }
        .fox-btn {
            background: <?= $hex('btn_bg_hex', '#171715') ?>;
            border-color: <?= $hex('btn_bg_hex', '#171715') ?>;
            color: <?= $hex('btn_text_hex', '#F5F2EA') ?>;
            border-radius: <?= $btnRadius ?>;
        }
    </style>
</head>
<body class="<?= esc(trim(($bodyClass ?? '') . (! empty($studioHero) ? ' has-studio-hero' : '') . (! empty($arrivalsHero) ? ' has-fullscreen-arrivals' : '') . (! empty($fullscreenHero) ? ' has-fullscreen-hero' : '')), 'attr') ?>">
<a class="fox-skip" href="#fox-main">Skip to content</a>

<?php $path = trim(service('uri')->getPath(), '/'); ?>
<header id="fox-header" class="fox-header">
    <div class="fox-header-inner">
        <button type="button" class="fox-icon-btn fox-mobile-toggle" data-open-mobile-nav aria-label="Open navigation menu">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4"><path d="M3 8h18M3 16h18"/></svg>
        </button>

        <a href="/" class="fox-brand" aria-label="FOX APPARELS home">
            <span class="fox-brand-mark">FOX</span><span class="fox-brand-sub">Apparels</span>
        </a>

        <nav class="fox-nav" aria-label="Main navigation">
            <?php foreach (['' => 'Home', 'new-arrivals' => 'New in', 'collections' => 'Collections', 'shop' => 'Shop', 'accessories' => 'Accessories', 'offers' => 'Offers', 'about' => 'About'] as $href => $label): ?>
                <?php $url = $href === '' ? '/' : '/' . $href; ?>
                <a href="<?= $url ?>" class="fox-nav-link<?= $href === 'shop' ? ' is-shop' : '' ?><?= $path === $href ? ' is-active' : '' ?>"<?= $path === $href ? ' aria-current="page"' : '' ?><?= $href === 'shop' ? ' data-text="' . esc($label, 'attr') . '" data-mega aria-haspopup="true" aria-expanded="false" aria-controls="fox-mega-menu"' : '' ?>><?= $label ?></a>
            <?php endforeach; ?>
        </nav>

        <?php $bagCount = (int) ($cartSummary['item_count'] ?? 0); ?>
        <div class="fox-header-actions">
            <a href="/shop#catalogue-search" class="fox-icon-btn" data-search-link aria-label="Search the catalogue">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
            </a>
            <a href="/style-studio" class="fox-icon-btn" aria-label="Open FOX Style Studio" title="Open FOX Style Studio">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><path d="M12 3.5a8.5 8.5 0 1 0 0 17c1.3 0 2-.8 2-1.7 0-1.300-1.200-1.500-1.200-2.700 0-.9.800-1.600 1.800-1.600h2.100a3.8 3.8 0 0 0 3.8-3.8c0-4-3.800-7.200-8.5-7.2Z"/><circle cx="7.6" cy="11.4" r="1.1"/><circle cx="10.4" cy="7.7" r="1.1"/><circle cx="15" cy="7.9" r="1.1"/></svg>
            </a>
            <a href="<?= $customerUser ? '/account' : '/account/login' ?>" class="fox-icon-btn fox-hide-sm" aria-label="Account">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6"/></svg>
            </a>
            <a href="/wishlist" class="fox-icon-btn" aria-label="Wishlist">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><path d="M12 20s-8-4.9-8-11a4.6 4.6 0 0 1 8-3 4.6 4.6 0 0 1 8 3c0 6.1-8 11-8 11Z"/></svg>
                <span id="fox-wishlist-count" class="fox-badge-count"><?= (int) ($wishlistCount ?? 0) ?></span>
            </a>
            <button type="button" class="fox-icon-btn" data-open-cart aria-label="Shopping bag, <?= $bagCount ?> <?= $bagCount === 1 ? 'item' : 'items' ?>">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><path d="M5 8h14l-1 12.5H6L5 8Z"/><path d="M9 10V7a3 3 0 0 1 6 0v3"/></svg>
                <span id="fox-cart-count" class="fox-badge-count"><?= $bagCount ?></span>
            </button>
        </div>
    </div>

    <div id="fox-mega-menu" class="fox-mega-menu">
        <div class="container fox-mega-grid">
            <?php foreach ($navCategoryGroups ?? [] as $group): ?>
                <div>
                    <div class="fox-label"><?= esc($group['label']) ?></div>
                    <ul class="fox-mega-links">
                        <?php foreach ($group['items'] as $c): ?>
                            <li><a href="/category/<?= esc($c['slug'], 'attr') ?>"><?= esc($c['name']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
            <div>
                <div class="fox-label">Edits</div>
                <ul class="fox-mega-links">
                    <li><a href="/shop">Shop all</a></li>
                    <li><a href="/style-studio">Style Studio</a></li>
                    <li><a href="/new-arrivals">New arrivals</a></li>
                    <li><a href="/trending">Trending</a></li>
                    <li><a href="/best-sellers">Best sellers</a></li>
                    <li><a href="/offers">Offers</a></li>
                </ul>
            </div>
        </div>
    </div>
</header>

<main id="fox-main">
    <?php if (session()->getFlashdata('success')): ?>
        <div class="fox-flash" role="status"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div class="fox-flash is-error" role="alert"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <?= $this->renderSection('content') ?>
</main>

<footer class="fox-footer">
    <div class="container">
        <div class="fox-footer-grid">
            <div class="fox-footer-about">
                <p class="fox-footer-line">Wear your <em>own</em> story.</p>
                <p><?= esc(fox_setting('contact_email', 'concierge@foxapparels.com')) ?><br><?= esc(fox_setting('contact_phone', '+91 22 4000 8899')) ?></p>
                <?php $socials = array_filter(['Instagram' => fox_setting('social_instagram'), 'Facebook' => fox_setting('social_facebook'), 'Pinterest' => fox_setting('social_pinterest')], static fn ($u) => preg_match('#^https?://#', $u) === 1); ?>
                <?php if ($socials): ?>
                    <p class="fox-footer-social">
                        <?php foreach ($socials as $name => $url): ?><a href="<?= esc($url, 'attr') ?>" rel="noopener" target="_blank"><?= $name ?></a> <?php endforeach; ?>
                    </p>
                <?php endif; ?>
            </div>
            <div>
                <div class="fox-label">Shop</div>
                <ul class="fox-footer-links">
                    <li><a href="/">Home</a></li>
                    <li><a href="/style-studio">Style Studio</a></li>
                    <li><a href="/new-arrivals">New arrivals</a></li>
                    <li><a href="/collections">Collections</a></li>
                    <li><a href="/accessories">Accessories</a></li>
                    <?php foreach (array_slice($navCategories, 0, 5) as $c): ?>
                        <?php if ($c['slug'] !== 'accessories'): ?>
                            <li><a href="/category/<?= esc($c['slug']) ?>"><?= esc($c['name']) ?></a></li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div>
                <div class="fox-label">Client services</div>
                <ul class="fox-footer-links">
                    <li><a href="/tailoring">Tailoring &amp; Fit</a></li>
                    <li><a href="/size-guide">Size guide</a></li>
                    <li><a href="/materials-care">Materials &amp; Care</a></li>
                    <li><a href="/faq">FAQ</a></li>
                    <li><a href="/contact">Contact</a></li>
                    <li><a href="/shipping-policy">Shipping</a></li>
                    <li><a href="/return-policy">Returns &amp; exchanges</a></li>
                    <li><a href="/cancellation-policy">Cancellations</a></li>
                    <li><a href="/track-order">Track order</a></li>
                </ul>
            </div>
            <div>
                <div class="fox-label">Newsletter</div>
                <p>New pieces and edits, now and then.</p>
                <form class="fox-newsletter" novalidate>
                    <input type="email" name="email" placeholder="Your email" aria-label="Email address" required>
                    <button type="submit">Join</button>
                </form>
            </div>
        </div>

        <div class="fox-footer-word" aria-hidden="true">FOX APPARELS</div>

        <div class="fox-footer-base">
            <span>&copy; <?= date('Y') ?> FOX APPARELS</span>
            <span><a href="/about">About</a> <a href="/privacy-policy">Privacy</a> <a href="/terms">Terms</a> <a href="/admin">Admin</a></span>
        </div>
    </div>
</footer>

<?php if (! empty($adminPreview)): ?>
<aside class="fox-admin-preview-bar" aria-label="Administrator preview toolbar">
    <span class="fox-admin-preview-badge">Admin Mode &middot; <?= esc($adminPreview['name']) ?></span>
    <nav class="fox-admin-preview-links">
        <a href="/admin">Dashboard</a>
        <a href="/admin/products">Products</a>
        <a href="/admin/inventory">Inventory</a>
        <a href="/admin/coupons">Offers</a>
        <a href="/admin/cms">CMS</a>
        <a href="/admin" class="is-return">Return to Admin &rarr;</a>
    </nav>
</aside>
<?php endif; ?>

<aside id="fox-mobile-drawer" class="fox-drawer is-left" aria-label="Mobile navigation">
    <div class="fox-drawer-head">
        <span class="fox-brand"><span class="fox-brand-mark">FOX</span><span class="fox-brand-sub">Apparels</span></span>
        <button type="button" class="fox-close" data-close-drawers aria-label="Close">&times;</button>
    </div>
    <nav class="fox-drawer-nav">
        <a href="/" class="<?= $path === '' ? 'is-active' : '' ?>"<?= $path === '' ? ' aria-current="page"' : '' ?>>Home</a>
        <a href="/style-studio" class="<?= $path === 'style-studio' ? 'is-active' : '' ?>"<?= $path === 'style-studio' ? ' aria-current="page"' : '' ?>>Style Studio</a>
        <a href="/new-arrivals" class="<?= $path === 'new-arrivals' ? 'is-active' : '' ?>"<?= $path === 'new-arrivals' ? ' aria-current="page"' : '' ?>>New in</a>
        <a href="/collections" class="<?= $path === 'collections' ? 'is-active' : '' ?>"<?= $path === 'collections' ? ' aria-current="page"' : '' ?>>Collections</a>
        <a href="/shop" class="is-shop<?= $path === 'shop' ? ' is-active' : '' ?>"<?= $path === 'shop' ? ' aria-current="page"' : '' ?>>Shop</a>
        <a href="/accessories" class="<?= $path === 'accessories' ? 'is-active' : '' ?>"<?= $path === 'accessories' ? ' aria-current="page"' : '' ?>>Accessories</a>
        <?php foreach ($navCategories as $c): ?>
            <?php if ($c['slug'] !== 'accessories'): ?>
                <a class="is-small<?= $path === 'category/' . $c['slug'] ? ' is-active' : '' ?>" href="/category/<?= esc($c['slug']) ?>"<?= $path === 'category/' . $c['slug'] ? ' aria-current="page"' : '' ?>><?= esc($c['name']) ?></a>
            <?php endif; ?>
        <?php endforeach; ?>
        <a href="/offers" class="<?= $path === 'offers' ? 'is-active' : '' ?>"<?= $path === 'offers' ? ' aria-current="page"' : '' ?>>Offers</a>
        <a class="is-small<?= $path === 'track-order' ? ' is-active' : '' ?>" href="/track-order"<?= $path === 'track-order' ? ' aria-current="page"' : '' ?>>Track order</a>
        <a class="is-small<?= str_starts_with($path, 'account') ? ' is-active' : '' ?>" href="<?= $customerUser ? '/account' : '/account/login' ?>"<?= str_starts_with($path, 'account') ? ' aria-current="page"' : '' ?>>My account</a>
    </nav>
</aside>

<?= view('partials/cart_drawer', ['cartSummary' => $cartSummary ?? []]) ?>

<dialog id="fox-quickview" class="fox-quickview" aria-label="Quick view"></dialog>

<?php if (! empty($adminPreview)): ?>
<aside class="fox-admin-bar" aria-label="Administrator storefront preview">
    <span class="fox-admin-bar-badge">Admin Mode · <?= esc($adminPreview['name']) ?></span>
    <nav class="fox-admin-bar-links">
        <a href="/admin">Dashboard</a>
        <a href="/admin/products">Products</a>
        <a href="/admin/inventory">Inventory</a>
        <a href="/admin/coupons">Offers</a>
        <a href="/admin/cms">Homepage CMS</a>
        <a href="/admin/logout">Sign out</a>
    </nav>
</aside>
<?php endif; ?>

<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<script src="/assets/js/fox-select.js?v=10"></script>
<script src="/assets/js/fox-app.js?v=13"></script>
<?php if (($bodyClass ?? '') === 'is-home'): ?>
    <script src="/assets/js/fox-home.js?v=10"></script>
<?php endif; ?>
<?php if (! empty($loadCatalogue)): ?>
    <script src="/assets/js/fox-catalogue.js?v=9"></script>
<?php endif; ?>
<?php if (! empty($loadStudio)): ?>
    <script src="/assets/js/fox-reel.js?v=9"></script>
    <script src="/assets/js/fox-studio.js?v=10"></script>
<?php endif; ?>
</body>
</html>
