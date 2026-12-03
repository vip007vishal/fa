<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($pageTitle ?? 'FOX APPARELS Admin') ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/fox-admin.css?v=6">
</head>
<body class="fox-admin-body">

<aside class="adm-sidebar">
    <div class="adm-brand">
        <?= fox_emblem_svg('', '#C3AE7D') ?>
        <div>
            <div class="adm-brand-title">FOX APPARELS</div>
            <div class="adm-brand-sub">Atelier Management</div>
        </div>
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
        <a href="/admin/cms" class="adm-nav-link <?= ($activeNav ?? '') === 'cms' ? 'is-active' : '' ?>">Homepage CMS</a>
        <a href="/admin/coupons" class="adm-nav-link <?= ($activeNav ?? '') === 'coupons' ? 'is-active' : '' ?>">Coupons &amp; Subscribers</a>
        <a href="/admin/settings" class="adm-nav-link <?= ($activeNav ?? '') === 'settings' ? 'is-active' : '' ?>">Settings &amp; Logs</a>
    </nav>

    <div style="padding:1rem 1.25rem;border-top:1px solid #33342F;font-size:0.78rem;">
        <a href="/" target="_blank" style="color:#D6C69F;display:block;margin-bottom:0.5rem;">View Storefront ↗</a>
        <a href="/admin/logout" style="color:#9A9A92;">Sign Out</a>
    </div>
</aside>

<div class="adm-main">
    <header class="adm-topbar">
        <strong style="font-size:0.95rem;"><?= esc($pageTitle ?? 'Dashboard') ?></strong>
        <span style="font-size:0.82rem;color:var(--adm-muted);">Signed in as <?= esc(session()->get('admin_name') ?? 'Admin') ?></span>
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

<script src="/assets/js/fox-admin.js?v=3"></script>
</body>
</html>
