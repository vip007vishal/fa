<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($pageTitle ?? 'FOX APPARELS Admin') ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/fox-admin.css?v=10">
</head>
<body class="fox-admin-body">

<?php
$adminName = trim((string) (session()->get('admin_name') ?? 'Administrator'));
$parts     = preg_split('/\s+/', $adminName);
$initials  = strtoupper(substr($parts[0] ?? 'A', 0, 1) . substr($parts[1] ?? ($parts[0] ?? 'D'), 0, 1));
?>

<div id="adm-sidebar-backdrop" class="adm-sidebar-backdrop" aria-hidden="true"></div>

<aside id="adm-sidebar" class="adm-sidebar" aria-label="Administration navigation">
    <div class="adm-brand">
        <?= fox_emblem_svg('', '#C3AE7D') ?>
        <div>
            <div class="adm-brand-title">FOX APPARELS</div>
            <div class="adm-brand-sub">Atelier Management</div>
        </div>
        <button type="button" id="adm-menu-close" class="adm-mobile-close" aria-label="Close navigation">&times;</button>
    </div>

    <nav class="adm-nav">
        <a href="/admin" class="adm-nav-link <?= ($activeNav ?? '') === 'dashboard' ? 'is-active' : '' ?>">Dashboard</a>

        <div class="adm-nav-group">Catalogue &amp; Stock</div>
        <a href="/admin/products" class="adm-nav-link <?= ($activeNav ?? '') === 'products' ? 'is-active' : '' ?>">Products</a>
        <a href="/admin/categories" class="adm-nav-link <?= ($activeNav ?? '') === 'categories' ? 'is-active' : '' ?>">Categories</a>
        <a href="/admin/inventory" class="adm-nav-link <?= ($activeNav ?? '') === 'inventory' ? 'is-active' : '' ?>">Inventory &amp; Movements</a>

        <div class="adm-nav-group">Orders &amp; Clients</div>
        <a href="/admin/orders" class="adm-nav-link <?= ($activeNav ?? '') === 'orders' ? 'is-active' : '' ?>">Orders</a>
        <a href="/admin/customers" class="adm-nav-link <?= ($activeNav ?? '') === 'customers' ? 'is-active' : '' ?>">Customers</a>

        <div class="adm-nav-group">Storefront &amp; Studio</div>
        <a href="/admin/style-studio" class="adm-nav-link <?= ($activeNav ?? '') === 'studio' ? 'is-active' : '' ?>">FOX Style Studio</a>
        <a href="/admin/cms" class="adm-nav-link <?= ($activeNav ?? '') === 'cms' ? 'is-active' : '' ?>">Campaigns &amp; CMS</a>
        <a href="/admin/coupons" class="adm-nav-link <?= ($activeNav ?? '') === 'coupons' ? 'is-active' : '' ?>">Offers &amp; Subscribers</a>
        <a href="/admin/settings" class="adm-nav-link <?= ($activeNav ?? '') === 'settings' ? 'is-active' : '' ?>">Settings &amp; Appearance</a>
    </nav>

    <div class="adm-account">
        <div class="adm-account-id">
            <span class="adm-avatar" aria-hidden="true"><?= esc($initials) ?></span>
            <div class="adm-account-meta">
                <strong><?= esc($adminName) ?></strong>
                <span>Administrator</span>
            </div>
        </div>
        <div class="adm-account-actions">
            <a href="/" target="_blank" class="adm-account-link">View Storefront &#8599;</a>
            <form method="post" action="/admin/logout" onsubmit="return confirm('Sign out of FOX APPARELS administration?');">
                <?= csrf_field() ?>
                <button type="submit" class="adm-logout-btn">Sign Out</button>
            </form>
        </div>
    </div>
</aside>

<div class="adm-main">
    <header class="adm-topbar">
        <div style="display:flex;align-items:center;gap:0.75rem;">
            <button type="button" id="adm-menu-toggle" class="adm-mobile-toggle" aria-label="Open navigation" aria-controls="adm-sidebar" aria-expanded="false">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 7h18M3 12h18M3 17h18"/></svg>
            </button>
            <strong style="font-size:0.95rem;"><?= esc($pageTitle ?? 'Dashboard') ?></strong>
        </div>
        <div style="display:flex;align-items:center;gap:1rem;">
            <a href="/" target="_blank" class="adm-btn adm-btn-sm">Storefront &#8599;</a>
        </div>
    </header>

    <main class="adm-content">
        <?php if (session()->getFlashdata('success')): ?>
            <div style="background:#E6F2EB;border:1px solid #2F6E49;color:#1D4A30;padding:0.85rem 1rem;margin-bottom:1.25rem;border-radius:3px;">
                <?= esc(session()->getFlashdata('success')) ?>
            </div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('error')): ?>
            <div style="background:#FBEAE8;border:1px solid #B33A2B;color:#7A2318;padding:0.85rem 1rem;margin-bottom:1.25rem;border-radius:3px;">
                <?= esc(session()->getFlashdata('error')) ?>
            </div>
        <?php endif; ?>

        <?= $this->renderSection('content') ?>
    </main>
</div>

<script>
(function () {
    var toggle = document.getElementById('adm-menu-toggle');
    var close  = document.getElementById('adm-menu-close');
    var side   = document.getElementById('adm-sidebar');
    var back   = document.getElementById('adm-sidebar-backdrop');
    function setOpen(open) {
        if (!side) return;
        side.classList.toggle('is-open', open);
        if (back) back.classList.toggle('is-open', open);
        if (toggle) toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    if (toggle) toggle.addEventListener('click', function () { setOpen(true); });
    if (close) close.addEventListener('click', function () { setOpen(false); });
    if (back) back.addEventListener('click', function () { setOpen(false); });
    if (side) side.querySelectorAll('.adm-nav-link').forEach(function (a) {
        a.addEventListener('click', function () { setOpen(false); });
    });
})();
</script>
<script src="/assets/js/fox-admin.js?v=4"></script>
</body>
</html>
