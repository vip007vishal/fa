<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;margin-bottom:1.5rem;">
    <h1 style="margin:0;font-size:1.35rem;">Orders</h1>
    <form method="get" action="/admin/orders" style="display:flex;gap:0.5rem;">
        <input type="text" name="q" class="adm-input" placeholder="Order ID, name, email..." value="<?= esc($searchQuery ?? '') ?>">
        <select name="status" class="adm-select" style="width:auto;">
            <option value="">All Statuses</option>
            <?php foreach ($statusLabels as $k => $lbl): ?>
                <option value="<?= esc($k) ?>" <?= ($statusFilter === $k) ? 'selected' : '' ?>><?= esc($lbl) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="adm-btn adm-btn-primary">Filter</button>
    </form>
</div>

<div class="adm-card adm-table-wrap">
    <table class="adm-table">
        <thead><tr><th>Reference</th><th>Customer</th><th>City</th><th>Total Value</th><th>Status</th><th>Date</th><th></th></tr></thead>
        <tbody>
            <?php if (empty($orders)): ?>
                <tr><td colspan="7" style="color:var(--adm-muted);">No orders found.</td></tr>
            <?php else: ?>
                <?php foreach ($orders as $o): ?>
                    <tr>
                        <td><strong><?= esc($o['order_reference']) ?></strong></td>
                        <td><?= esc($o['customer_name']) ?><br><small><?= esc($o['customer_phone']) ?></small></td>
                        <td><?= esc($o['shipping_city']) ?></td>
                        <td><?= fox_price($o['total_amount']) ?></td>
                        <td><span class="adm-badge adm-badge-gold"><?= esc($statusLabels[$o['status']] ?? $o['status']) ?></span></td>
                        <td><?= esc(date('d M Y, H:i', strtotime($o['created_at']))) ?></td>
                        <td><a href="/admin/orders/<?= (int) $o['id'] ?>" class="adm-btn adm-btn-sm">Manage</a></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?= $this->endSection() ?>
