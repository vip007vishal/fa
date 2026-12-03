<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($pageTitle ?? 'FOX APPARELS — Luxury Menswear') ?></title>
    <meta name="description" content="<?= esc($metaDesc ?? 'FOX APPARELS: Refined luxury menswear and interactive FOX Style Studio.') ?>">
    <meta name="csrf-token" content="<?= esc(csrf_hash()) ?>">
    <link rel="canonical" href="<?= esc(current_url()) ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="/assets/css/fox-design.css">
    <link rel="stylesheet" href="/assets/css/fox-studio.css">
</head>
<body>

<?php if (! empty($showIntro)): ?>
<div id="fox-intro-overlay" class="fox-intro-overlay" aria-hidden="true">
    <?= fox_emblem_svg('fox-intro-emblem', '#B69A61') ?>
    <div class="fox-intro-wordmark">FOX APPARELS</div>
    <div class="fox-intro-phrase">THE ART OF DRESSING WELL</div>
</div>
<?php endif; ?>

<div class="fox-announcement">
    <?= esc($announcementText ?? 'COMPLIMENTARY SHIPPING ON ORDERS ABOVE ₹2,999') ?>
</div>

<header id="fox-header" class="fox-header <?= ! empty($isHeroHeader) ? 'is-hero-transparent' : '' ?>">
    <div class="container fox-header-inner">
        <button type="button" class="fox-mobile-toggle" data-open-mobile-nav aria-label="Open navigation menu">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>

        <a href="/" class="fox-brand" aria-label="FOX APPARELS Home">
            <?= fox_emblem_svg('fox-brand-emblem', '#B69A61') ?>
            <span class="fox-brand-text">FOX APPARELS</span>
        </a>

        <nav class="fox-nav" aria-label="Main Navigation">
            <a href="/new-arrivals" class="fox-nav-link">New Arrivals</a>
            <a href="/shop" class="fox-nav-link has-mega-menu">Shop</a>
            <a href="/collections" class="fox-nav-link">Collections</a>
            <a href="/category/shirts" class="fox-nav-link">Men</a>
            <a href="/offers" class="fox-nav-link">Offers</a>
            <a href="/about" class="fox-nav-link">About</a>
        </nav>

        <div class="fox-header-actions">
            <button type="button" class="fox-icon-btn" data-open-search aria-label="Search">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <span class="hide-sm">Search</span>
            </button>
            <a href="<?= $customerUser ? '/account' : '/account/login' ?>" class="fox-icon-btn" aria-label="Account">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            </a>
            <a href="/wishlist" class="fox-icon-btn" aria-label="Wishlist">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                <span id="fox-wishlist-count" class="fox-badge-count"><?= (int) ($wishlistCount ?? 0) ?></span>
            </a>
            <button type="button" class="fox-icon-btn" data-open-cart aria-label="Shopping Bag">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                <span id="fox-cart-count" class="fox-badge-count"><?= (int) ($cartSummary['item_count'] ?? 0) ?></span>
            </button>
        </div>
    </div>

    <!-- Mega Menu -->
    <div id="fox-mega-menu" class="fox-mega-menu">
        <div class="container fox-mega-grid">
            <div>
                <div class="fox-mega-heading">Tops</div>
                <ul class="fox-mega-links">
                    <li><a href="/category/shirts">Tailored Shirts</a></li>
                    <li><a href="/category/polos">Knit &amp; Linen Polos</a></li>
                    <li><a href="/category/t-shirts">Heavyweight T-Shirts</a></li>
                </ul>
            </div>
            <div>
                <div class="fox-mega-heading">Bottoms &amp; Footwear</div>
                <ul class="fox-mega-links">
                    <li><a href="/category/pants">Trousers &amp; Chinos</a></li>
                    <li><a href="/category/jeans">Selvedge Denim</a></li>
                    <li><a href="/category/shorts">Resort Shorts</a></li>
                    <li><a href="/category/footwear">Shoes &amp; Loafers</a></li>
                </ul>
            </div>
            <div>
                <div class="fox-mega-heading">Curated Edits</div>
                <ul class="fox-mega-links">
                    <li><a href="/shop">FOX Style Studio</a></li>
                    <li><a href="/new-arrivals">New Arrivals</a></li>
                    <li><a href="/trending">The Current Edit</a></li>
                    <li><a href="/best-sellers">Signature Selection</a></li>
                    <li><a href="/offers">The Price Edit</a></li>
                </ul>
            </div>
            <div>
                <a href="/collections/obsidian-edit" style="display:block;position:relative;aspect-ratio:16/10;overflow:hidden;">
                    <img src="/assets/images/homepage/collection-intro.jpg" alt="Obsidian Edit" style="width:100%;height:100%;object-fit:cover;">
                    <div style="position:absolute;inset:0;background:linear-gradient(transparent,rgba(16,16,15,0.85));display:flex;align-items:flex-end;padding:1rem;">
                        <span style="font-family:var(--font-display);font-size:1.3rem;color:var(--fox-ivory);">The Obsidian &amp; Ivory Edit →</span>
                    </div>
                </a>
            </div>
        </div>
    </div>
</header>

<main id="fox-main">
    <?php if (session()->getFlashdata('success')): ?>
        <div style="background:var(--fox-charcoal);border-bottom:1px solid var(--fox-gold);color:var(--fox-gold-light);padding:0.85rem 1.5rem;text-align:center;font-size:0.88rem;">
            <?= esc(session()->getFlashdata('success')) ?>
        </div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div style="background:#3A1D19;border-bottom:1px solid #C95B4B;color:#F8D7DA;padding:0.85rem 1.5rem;text-align:center;font-size:0.88rem;">
            <?= esc(session()->getFlashdata('error')) ?>
        </div>
    <?php endif; ?>

    <?= $this->renderSection('content') ?>
</main>

<footer class="fox-footer">
    <div class="container">
        <div class="fox-footer-grid">
            <div>
                <div class="fox-brand" style="margin-bottom:1rem;">
                    <?= fox_emblem_svg('fox-brand-emblem', '#B69A61') ?>
                    <span class="fox-brand-text">FOX APPARELS</span>
                </div>
                <p style="color:var(--fox-grey);max-width:340px;font-size:0.9rem;">
                    Refined luxury menswear crafted in obsidian, charcoal, warm ivory, and antique gold.
                </p>
                <form id="fox-newsletter-form" style="display:flex;gap:0.5rem;margin-top:1.25rem;max-width:360px;">
                    <input type="email" name="email" class="fox-input" placeholder="Enter your email for dispatches" required>
                    <button type="submit" class="btn-fox btn-fox-gold" style="padding:0.75rem 1.25rem;">Join</button>
                </form>
            </div>

            <div>
                <div class="fox-footer-heading">Shop</div>
                <ul class="fox-footer-links">
                    <li><a href="/shop">FOX Style Studio</a></li>
                    <li><a href="/new-arrivals">New Arrivals</a></li>
                    <li><a href="/category/shirts">Shirts</a></li>
                    <li><a href="/category/pants">Trousers &amp; Chinos</a></li>
                    <li><a href="/category/footwear">Footwear</a></li>
                </ul>
            </div>

            <div>
                <div class="fox-footer-heading">Client Services</div>
                <ul class="fox-footer-links">
                    <li><a href="/track-order">Track Order</a></li>
                    <li><a href="/size-guide">Size Guide</a></li>
                    <li><a href="/shipping-policy">Shipping Policy</a></li>
                    <li><a href="/return-policy">Returns &amp; Exchanges</a></li>
                    <li><a href="/faq">FAQ</a></li>
                </ul>
            </div>

            <div>
                <div class="fox-footer-heading">The House</div>
                <ul class="fox-footer-links">
                    <li><a href="/about">About FOX APPARELS</a></li>
                    <li><a href="/contact">Concierge</a></li>
                    <li><a href="/privacy-policy">Privacy Policy</a></li>
                    <li><a href="/terms">Terms of Service</a></li>
                    <li><a href="/admin">Atelier Admin</a></li>
                </ul>
            </div>
        </div>

        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:1rem;padding-top:2rem;font-size:0.78rem;color:var(--fox-grey);">
            <span>&copy; <?= date('Y') ?> FOX APPARELS. All rights reserved.</span>
            <span>Order submission &amp; concierge fulfilment only.</span>
        </div>
    </div>
</footer>

<!-- Backdrop & Drawers -->
<div id="fox-drawer-backdrop" class="fox-drawer-backdrop"></div>

<!-- Mobile Navigation Drawer -->
<aside id="fox-mobile-drawer" class="fox-drawer is-left" aria-label="Mobile Navigation">
    <div style="padding:1.25rem 1.5rem;border-bottom:1px solid var(--fox-border-dark);display:flex;justify-content:space-between;align-items:center;">
        <span class="fox-brand-text" style="font-size:1.1rem;">FOX APPARELS</span>
        <button type="button" data-close-drawers style="background:none;border:none;color:var(--fox-ivory);font-size:1.4rem;">&times;</button>
    </div>
    <nav style="padding:2rem 1.5rem;display:flex;flex-direction:column;gap:1.15rem;font-family:var(--font-display);font-size:1.65rem;">
        <a href="/shop">FOX Style Studio</a>
        <a href="/new-arrivals">New Arrivals</a>
        <a href="/collections">Collections</a>
        <a href="/category/shirts">Shirts</a>
        <a href="/category/pants">Trousers &amp; Chinos</a>
        <a href="/category/footwear">Footwear</a>
        <a href="/offers">The Price Edit</a>
        <a href="/track-order">Track Order</a>
        <a href="/account">My Account</a>
    </nav>
</aside>

<!-- Mini Cart Drawer -->
<aside id="fox-cart-drawer" class="fox-drawer" aria-label="Shopping Bag">
    <div style="padding:1.35rem 1.5rem;border-bottom:1px solid var(--fox-border-dark);display:flex;justify-content:space-between;align-items:center;">
        <div>
            <div class="eyebrow">YOUR BAG</div>
            <div style="font-family:var(--font-display);font-size:1.5rem;">Selected Pieces (<span id="fox-drawer-cart-count"><?= (int) ($cartSummary['item_count'] ?? 0) ?></span>)</div>
        </div>
        <button type="button" data-close-drawers style="background:none;border:none;color:var(--fox-ivory);font-size:1.5rem;">&times;</button>
    </div>
    <div id="fox-mini-cart-items" style="flex:1;overflow-y:auto;padding:0 1.5rem;"></div>
    <div style="padding:1.35rem 1.5rem;border-top:1px solid var(--fox-border-dark);background:var(--fox-charcoal);">
        <div style="display:flex;justify-content:space-between;margin-bottom:1rem;">
            <span style="color:var(--fox-stone);">Subtotal</span>
            <strong id="fox-mini-cart-subtotal" style="font-size:1.1rem;color:var(--fox-gold-light);"><?= fox_price($cartSummary['subtotal'] ?? 0) ?></strong>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem;">
            <a href="/cart" class="btn-fox btn-fox-outline" style="padding:0.8rem;">View Bag</a>
            <a href="/checkout" class="btn-fox btn-fox-gold" style="padding:0.8rem;">Submit Order</a>
        </div>
    </div>
</aside>

<!-- Search Overlay -->
<div id="fox-search-overlay" class="fox-search-overlay" role="dialog" aria-label="Search Catalogue">
    <div class="container">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:2rem;">
            <span class="eyebrow">SEARCH FOX APPARELS</span>
            <button type="button" data-close-drawers style="background:none;border:none;color:var(--fox-ivory);font-size:1.8rem;">&times;</button>
        </div>
        <input type="search" id="fox-search-input" class="fox-input" placeholder="Search shirts, chinos, loafers, SKU..." style="font-size:1.35rem;padding:1.1rem 1.25rem;margin-bottom:2.5rem;">
        <div id="fox-search-results">
            <p style="color:var(--fox-grey);">Popular: Obsidian Linen Shirt, Champagne Chinos, Penny Loafers</p>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<?php if (! empty($loadThreeJs)): ?>
<script src="https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.min.js"></script>
<script src="/assets/js/fox-three.js"></script>
<?php endif; ?>
<script src="/assets/js/fox-app.js"></script>
<script src="/assets/js/fox-studio.js"></script>
</body>
</html>
