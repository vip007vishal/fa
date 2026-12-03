<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<h1 style="margin-top:0;font-size:1.35rem;">Coupons &amp; Newsletter Subscribers</h1>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-bottom:2rem;">
    <form method="post" action="/admin/coupons/store" class="adm-card">
        <?= csrf_field() ?>
        <h2 style="margin-top:0;font-size:1.1rem;">Create Privilege Code</h2>
        <div style="display:grid;gap:0.85rem;">
            <input type="text" name="code" class="adm-input" placeholder="Code (e.g. WINTER15)" required>
            <input type="text" name="description" class="adm-input" placeholder="Description">
            <select name="discount_type" class="adm-select">
                <option value="percentage">Percentage (%)</option>
                <option value="fixed">Fixed Amount (₹)</option>
            </select>
            <input type="number" step="0.01" name="discount_value" class="adm-input" placeholder="Discount Value" required>
            <input type="number" step="0.01" name="min_order_amount" class="adm-input" placeholder="Minimum Order (₹)" value="0">
            <button type="submit" class="adm-btn adm-btn-primary">Create Coupon</button>
        </div>
    </form>

    <div class="adm-card adm-table-wrap">
        <h2 style="margin-top:0;font-size:1.1rem;">Active Coupons</h2>
        <table class="adm-table">
            <thead><tr><th>Code</th><th>Discount</th><th>Min Order</th><th>Used</th></tr></thead>
            <tbody>
                <?php foreach ($coupons as $cp): ?>
                    <tr>
                        <td><strong><?= esc($cp['code']) ?></strong></td>
                        <td><?= $cp['discount_type'] === 'percentage' ? esc($cp['discount_value']) . '%' : fox_price($cp['discount_value']) ?></td>
                        <td><?= fox_price($cp['min_order_amount']) ?></td>
                        <td><?= (int) $cp['used_count'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="adm-card adm-table-wrap">
    <h2 style="margin-top:0;font-size:1.1rem;">Newsletter Subscribers (<?= count($subscribers) ?>)</h2>
    <table class="adm-table">
        <thead><tr><th>Email</th><th>Status</th><th>Subscribed At</th></tr></thead>
        <tbody>
            <?php foreach ($subscribers as $sub): ?>
                <tr>
                    <td><?= esc($sub['email']) ?></td>
                    <td><span class="adm-badge adm-badge-success"><?= esc($sub['status']) ?></span></td>
                    <td><?= esc($sub['subscribed_at']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?= $this->endSection() ?>
