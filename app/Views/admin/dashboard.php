<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<div class="adm-kpi-grid">
    <div class="adm-card">
        <div class="adm-kpi-label">Catalogue Products</div>
        <div class="adm-kpi-value"><?= (int) $totalProducts ?></div>
        <div style="font-size:0.78rem;color:var(--adm-muted);">
            Published: <?= (int) $publishedProducts ?> &middot; Draft: <?= (int) $draftProducts ?> &middot; Archived: <?= (int) $archivedProducts ?>
        </div>
    </div>
    <div class="adm-card">
        <div class="adm-kpi-label">Submitted Orders</div>
        <div class="adm-kpi-value"><?= (int) $totalOrders ?></div>
        <div style="font-size:0.78rem;color:var(--adm-muted);">
            Pending: <?= (int) $pendingOrders ?> &middot; Processing: <?= (int) $processingOrders ?> &middot; Delivered: <?= (int) $deliveredOrders ?>
        </div>
    </div>
    <div class="adm-card">
        <div class="adm-kpi-label">Submitted Order Value</div>
        <div class="adm-kpi-value"><?= fox_price($submittedOrderValue) ?></div>
        <div style="font-size:0.75rem;color:var(--adm-muted);">Submitted order total (no online payment gateway)</div>
    </div>
    <div class="adm-card">
        <div class="adm-kpi-label">Inventory Alerts</div>
        <div class="adm-kpi-value"><?= (int) $lowStockVariants ?> / <?= (int) $outOfStockVariants ?></div>
        <div style="font-size:0.78rem;color:var(--adm-muted);">Low Stock / Out of Stock variants</div>
    </div>
    <div class="adm-card">
        <div class="adm-kpi-label">Clients &amp; Offers</div>
        <div class="adm-kpi-value"><?= (int) $customersCount ?></div>
        <div style="font-size:0.78rem;color:var(--adm-muted);">Active Offers: <?= (int) $activeOffers ?> &middot; Studio Themes: <?= (int) $activeThemes ?></div>
    </div>
</div>

<div class="adm-panel" style="margin-bottom:1.5rem;">
    <div class="adm-panel-head" style="margin-bottom:0.9rem;padding-bottom:0.75rem;">
        <div>
            <h2 class="adm-panel-title">Quick Actions</h2>
            <p class="adm-panel-sub">Store Status: <?= $maintenanceMode ? '<span class="adm-badge adm-badge-danger">Maintenance Mode</span>' : '<span class="adm-badge adm-badge-success">Live Storefront</span>' ?></p>
        </div>
    </div>
    <div style="display:flex;flex-wrap:wrap;gap:0.55rem;">
        <a href="/admin/products/create" class="adm-btn adm-btn-primary adm-btn-sm">+ Add Product</a>
        <a href="/admin/products" class="adm-btn adm-btn-sm">Manage Products</a>
        <a href="/admin/inventory" class="adm-btn adm-btn-sm">Update Inventory</a>
        <a href="/admin/categories" class="adm-btn adm-btn-sm">Manage Categories</a>
        <a href="/admin/cms" class="adm-btn adm-btn-sm">Edit Homepage &amp; Campaigns</a>
        <a href="/admin/style-studio" class="adm-btn adm-btn-sm">Manage Studio Themes</a>
        <a href="/admin/coupons" class="adm-btn adm-btn-sm">Create Offer</a>
        <a href="/admin/orders" class="adm-btn adm-btn-sm">View Orders</a>
        <a href="/admin/settings#appearance" class="adm-btn adm-btn-sm">Appearance</a>
        <a href="/" target="_blank" class="adm-btn adm-btn-gold adm-btn-sm">View Storefront &#8599;</a>
    </div>
</div>

<div class="adm-two-col" style="margin-bottom:1.5rem;">
    <div class="adm-panel adm-table-wrap">
        <div class="adm-panel-head">
            <div>
                <h2 class="adm-panel-title">Low Stock &amp; Out of Stock Alerts</h2>
                <p class="adm-panel-sub">Variants at or below low-stock threshold.</p>
            </div>
            <a href="/admin/inventory" class="adm-btn adm-btn-sm">Inventory</a>
        </div>
        <table class="adm-table">
            <thead><tr><th>Product / Variant</th><th>Available</th><th></th></tr></thead>
            <tbody>
                <?php if (empty($lowStockItems)): ?>
                    <tr><td colspan="3" style="color:var(--adm-muted);">All active variants are well stocked.</td></tr>
                <?php else: ?>
                    <?php foreach ($lowStockItems as $ls): ?>
                        <?php $avail = max(0, (int) $ls['stock_on_hand'] - (int) $ls['reserved_stock']); ?>
                        <tr>
                            <td>
                                <strong><?= esc($ls['product_name']) ?></strong>
                                <br><small><?= esc($ls['colour_name']) ?> / <?= esc($ls['size_name']) ?> &middot; <code><?= esc($ls['sku']) ?></code></small>
                            </td>
                            <td>
                                <span class="adm-badge <?= $avail === 0 ? 'adm-badge-danger' : 'adm-badge-gold' ?>">
                                    <?= $avail === 0 ? 'Out of stock' : $avail . ' left' ?>
                                </span>
                            </td>
                            <td style="text-align:right;"><a href="/admin/products/<?= (int) $ls['product_id'] ?>/restock" class="adm-btn adm-btn-sm">Restock</a></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="adm-panel adm-table-wrap">
        <div class="adm-panel-head">
            <div>
                <h2 class="adm-panel-title">Recently Updated Products</h2>
                <p class="adm-panel-sub">Latest catalogue edits and additions.</p>
            </div>
            <a href="/admin/products" class="adm-btn adm-btn-sm">All Products</a>
        </div>
        <table class="adm-table">
            <thead><tr><th>Product</th><th>Price</th><th>Status</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($recentProducts as $rp): ?>
                    <tr>
                        <td>
                            <strong><?= esc($rp['name']) ?></strong>
                            <br><small><?= esc($rp['category_name'] ?? 'Uncategorised') ?> &middot; <code><?= esc($rp['sku']) ?></code></small>
                        </td>
                        <td>
                            <?= fox_price($rp['sale_price'] && $rp['sale_price'] < $rp['regular_price'] ? $rp['sale_price'] : $rp['regular_price']) ?>
                        </td>
                        <td><?= $rp['is_published'] ? '<span class="adm-badge adm-badge-success">Published</span>' : '<span class="adm-badge">Draft</span>' ?></td>
                        <td style="text-align:right;"><a href="/admin/products/edit/<?= (int) $rp['id'] ?>" class="adm-btn adm-btn-sm">Edit</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="adm-panel adm-table-wrap">
    <div class="adm-panel-head">
        <div>
            <h2 class="adm-panel-title">Recent Submitted Orders</h2>
            <p class="adm-panel-sub">Latest client order submissions.</p>
        </div>
        <a href="/admin/orders" class="adm-btn adm-btn-sm">View All Orders</a>
    </div>
    <table class="adm-table">
        <thead>
            <tr>
                <th>Reference</th>
                <th>Customer</th>
                <th>Total</th>
                <th>Status</th>
                <th>Submitted</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($recentOrders)): ?>
                <tr><td colspan="6" style="color:var(--adm-muted);">No orders submitted yet.</td></tr>
            <?php else: ?>
                <?php foreach ($recentOrders as $o): ?>
                    <tr>
                        <td><strong><?= esc($o['order_reference']) ?></strong></td>
                        <td><?= esc($o['customer_name']) ?><br><small style="color:var(--adm-muted);"><?= esc($o['customer_email']) ?></small></td>
                        <td><?= fox_price($o['total_amount']) ?></td>
                        <td><span class="adm-badge adm-badge-gold"><?= esc(str_replace('_', ' ', $o['status'])) ?></span></td>
                        <td><?= esc(date('d M Y, H:i', strtotime($o['created_at']))) ?></td>
                        <td style="text-align:right;"><a href="/admin/orders/<?= (int) $o['id'] ?>" class="adm-btn adm-btn-sm">Manage</a></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?= $this->endSection() ?>
