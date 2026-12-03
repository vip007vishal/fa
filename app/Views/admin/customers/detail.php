<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<div class="adm-head">
    <h1><?= esc($customer['name']) ?> <small><?= esc($customer['email']) ?></small></h1>
    <div>
        <a href="/admin/customers" class="adm-btn adm-btn-sm">&larr; All Customers</a>
        <form method="post" action="/admin/customers/<?= (int) $customer['id'] ?>/toggle" style="display:inline;">
            <?= csrf_field() ?>
            <button type="submit" class="adm-btn adm-btn-sm"><?= $customer['status'] === 'active' ? 'Deactivate Account' : 'Activate Account' ?></button>
        </form>
    </div>
</div>

<div class="adm-kpi-grid">
    <div class="adm-card"><div class="adm-kpi-label">Account Status</div><div class="adm-kpi-value"><?= esc(ucfirst($customer['status'])) ?></div></div>
    <div class="adm-card"><div class="adm-kpi-label">Submitted Orders</div><div class="adm-kpi-value"><?= count($orders) ?></div></div>
    <div class="adm-card"><div class="adm-kpi-label">Saved Wishlist Items</div><div class="adm-kpi-value"><?= (int) $wishlistCount ?></div></div>
    <div class="adm-card"><div class="adm-kpi-label">Joined</div><div class="adm-kpi-value" style="font-size:1.5rem;"><?= esc(date('d M Y', strtotime($customer['created_at']))) ?></div></div>
</div>

<div class="adm-panel adm-table-wrap">
    <div class="adm-panel-head">
        <div>
            <h2 class="adm-panel-title">Order History</h2>
            <p class="adm-panel-sub">Phone: <?= esc($customer['phone'] ?? '—') ?> &middot; Last login: <?= $customer['last_login_at'] ? esc(date('d M Y, H:i', strtotime($customer['last_login_at']))) : 'Never' ?></p>
        </div>
    </div>
    <table class="adm-table">
        <thead><tr><th>Reference</th><th>Total</th><th>Status</th><th>Submitted</th><th></th></tr></thead>
        <tbody>
            <?php if (empty($orders)): ?>
                <tr><td colspan="5" class="adm-empty">No orders submitted by this customer.</td></tr>
            <?php else: ?>
                <?php foreach ($orders as $o): ?>
                    <tr>
                        <td><strong><?= esc($o['order_reference']) ?></strong></td>
                        <td><?= fox_price($o['total_amount']) ?></td>
                        <td><span class="adm-badge adm-badge-gold"><?= esc(str_replace('_', ' ', $o['status'])) ?></span></td>
                        <td><?= esc(date('d M Y, H:i', strtotime($o['created_at']))) ?></td>
                        <td style="text-align:right;"><a href="/admin/orders/<?= (int) $o['id'] ?>" class="adm-btn adm-btn-sm">Manage Order</a></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?= $this->endSection() ?>
