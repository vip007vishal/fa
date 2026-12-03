<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<div class="adm-kpi-grid">
    <div class="adm-card">
        <div class="adm-kpi-label">Total Orders</div>
        <div class="adm-kpi-value"><?= (int) $totalOrders ?></div>
        <div style="font-size:0.78rem;color:var(--adm-muted);">Pending: <?= (int) $pendingOrders ?> &middot; Processing: <?= (int) $processingOrders ?></div>
    </div>
    <div class="adm-card">
        <div class="adm-kpi-label">Submitted Order Value</div>
        <div class="adm-kpi-value"><?= fox_price($submittedOrderValue) ?></div>
        <div style="font-size:0.75rem;color:var(--adm-muted);">Submitted order value (no payment integration)</div>
    </div>
    <div class="adm-card">
        <div class="adm-kpi-label">Published Products</div>
        <div class="adm-kpi-value"><?= (int) $publishedProducts ?></div>
        <div style="font-size:0.78rem;color:var(--adm-muted);">Customers: <?= (int) $customersCount ?></div>
    </div>
    <div class="adm-card">
        <div class="adm-kpi-label">Inventory Alerts</div>
        <div class="adm-kpi-value"><?= (int) $lowStockVariants ?> / <?= (int) $outOfStockVariants ?></div>
        <div style="font-size:0.78rem;color:var(--adm-muted);">Low Stock / Out of Stock variants</div>
    </div>
</div>

<div class="adm-card" style="margin-bottom:1.5rem;">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.75rem;">
        <div>
            <div class="adm-kpi-label">Quick Actions</div>
            <div style="font-size:0.84rem;color:var(--adm-muted);margin-top:0.2rem;">Direct shortcuts to catalogue, inventory, offers and storefront CMS</div>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:0.55rem;">
            <a href="/admin/products/create" class="adm-btn adm-btn-primary adm-btn-sm">+ Add Product</a>
            <a href="/admin/products" class="adm-btn adm-btn-sm">Manage Products</a>
            <a href="/admin/inventory" class="adm-btn adm-btn-sm">Inventory &amp; Restock</a>
            <a href="/admin/coupons" class="adm-btn adm-btn-sm">Offers &amp; Coupons</a>
            <a href="/admin/cms" class="adm-btn adm-btn-sm">Homepage CMS</a>
            <a href="/" target="_blank" class="adm-btn adm-btn-gold adm-btn-sm">Open Storefront ↗</a>
        </div>
    </div>
</div>

<div class="adm-card">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;">
        <h2 style="margin:0;font-size:1.1rem;">Recent Submitted Orders</h2>
        <a href="/admin/orders" class="adm-btn adm-btn-sm">View All Orders</a>
    </div>
    <div class="adm-table-wrap">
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
                            <td><a href="/admin/orders/<?= (int) $o['id'] ?>" class="adm-btn adm-btn-sm">Manage</a></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
