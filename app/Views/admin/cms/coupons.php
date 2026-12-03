<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<div class="adm-two-col" style="margin-bottom:1.5rem;">
    <form method="post" action="/admin/coupons/store" class="adm-panel">
        <?= csrf_field() ?>
        <div class="adm-panel-head">
            <div>
                <h2 class="adm-panel-title">Create Offer / Coupon</h2>
                <p class="adm-panel-sub">Set percentage or fixed privilege codes with limits and validity dates.</p>
            </div>
        </div>
        <div class="adm-form-grid">
            <div><label>Code</label><input type="text" name="code" class="adm-input" placeholder="e.g. ATELIER15" required></div>
            <div>
                <label>Discount Type</label>
                <select name="discount_type" class="adm-select">
                    <option value="percentage">Percentage (%)</option>
                    <option value="fixed">Fixed Amount (₹)</option>
                </select>
            </div>
            <div><label>Discount Value</label><input type="number" step="0.01" min="0.01" name="discount_value" class="adm-input" required></div>
            <div><label>Min Order Amount (₹)</label><input type="number" step="0.01" min="0" name="min_order_amount" class="adm-input" value="0"></div>
            <div><label>Max Discount Cap (₹, optional)</label><input type="number" step="0.01" min="0" name="max_discount_amount" class="adm-input"></div>
            <div><label>Usage Limit (optional)</label><input type="number" min="1" name="usage_limit" class="adm-input"></div>
            <div><label>Starts At (optional)</label><input type="datetime-local" name="starts_at" class="adm-input"></div>
            <div><label>Expires At (optional)</label><input type="datetime-local" name="expires_at" class="adm-input"></div>
        </div>
        <div style="margin-top:0.85rem;">
            <label>Description</label>
            <input type="text" name="description" class="adm-input" placeholder="Short internal or storefront note">
        </div>
        <div style="display:flex;align-items:center;gap:1.25rem;margin-top:1rem;">
            <label style="font-size:0.84rem;"><input type="checkbox" name="is_active" value="1" checked> Active</label>
            <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">Create Offer</button>
        </div>
    </form>

    <div class="adm-panel adm-table-wrap">
        <div class="adm-panel-head">
            <div>
                <h2 class="adm-panel-title">Offers &amp; Coupons (<?= count($coupons) ?>)</h2>
                <p class="adm-panel-sub">Active, scheduled, expired, and disabled privilege codes.</p>
            </div>
        </div>
        <table class="adm-table">
            <thead><tr><th>Code</th><th>Discount</th><th>Usage</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php $now = date('Y-m-d H:i:s'); ?>
                <?php foreach ($coupons as $cp): ?>
                    <?php
                    if (! $cp['is_active']) {
                        $statusBadge = '<span class="adm-badge">Disabled</span>';
                    } elseif (! empty($cp['expires_at']) && $cp['expires_at'] < $now) {
                        $statusBadge = '<span class="adm-badge adm-badge-danger">Expired</span>';
                    } elseif (! empty($cp['starts_at']) && $cp['starts_at'] > $now) {
                        $statusBadge = '<span class="adm-badge adm-badge-gold">Scheduled</span>';
                    } else {
                        $statusBadge = '<span class="adm-badge adm-badge-success">Active</span>';
                    }
                    ?>
                    <tr>
                        <td><strong><?= esc($cp['code']) ?></strong><br><small>Min: <?= fox_price($cp['min_order_amount']) ?></small></td>
                        <td><?= $cp['discount_type'] === 'percentage' ? esc($cp['discount_value']) . '%' : fox_price($cp['discount_value']) ?></td>
                        <td><?= (int) $cp['used_count'] ?><?= $cp['usage_limit'] ? ' / ' . (int) $cp['usage_limit'] : '' ?></td>
                        <td><?= $statusBadge ?></td>
                        <td>
                            <div style="display:flex;gap:0.35rem;flex-wrap:wrap;">
                                <form method="post" action="/admin/coupons/<?= (int) $cp['id'] ?>/toggle" style="display:inline;">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="adm-btn adm-btn-sm"><?= $cp['is_active'] ? 'Disable' : 'Enable' ?></button>
                                </form>
                                <form method="post" action="/admin/coupons/<?= (int) $cp['id'] ?>/delete" style="display:inline;" onsubmit="return confirm('Delete coupon <?= esc($cp['code'], 'js') ?>?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="adm-btn adm-btn-sm adm-btn-danger">Delete</button>
                                </form>
                            </div>
                            <details style="margin-top:0.4rem;">
                                <summary style="font-size:0.76rem;cursor:pointer;">Edit</summary>
                                <form method="post" action="/admin/coupons/<?= (int) $cp['id'] ?>/update" style="margin-top:0.5rem;display:grid;gap:0.4rem;min-width:220px;">
                                    <?= csrf_field() ?>
                                    <input type="text" name="code" class="adm-input" value="<?= esc($cp['code']) ?>" required>
                                    <select name="discount_type" class="adm-select">
                                        <option value="percentage" <?= $cp['discount_type'] === 'percentage' ? 'selected' : '' ?>>Percentage</option>
                                        <option value="fixed" <?= $cp['discount_type'] === 'fixed' ? 'selected' : '' ?>>Fixed (₹)</option>
                                    </select>
                                    <input type="number" step="0.01" name="discount_value" class="adm-input" value="<?= esc($cp['discount_value']) ?>" required>
                                    <input type="number" step="0.01" name="min_order_amount" class="adm-input" value="<?= esc($cp['min_order_amount']) ?>">
                                    <input type="number" step="0.01" name="max_discount_amount" class="adm-input" value="<?= esc($cp['max_discount_amount'] ?? '') ?>" placeholder="Max discount">
                                    <input type="number" name="usage_limit" class="adm-input" value="<?= esc($cp['usage_limit'] ?? '') ?>" placeholder="Usage limit">
                                    <input type="text" name="description" class="adm-input" value="<?= esc($cp['description'] ?? '') ?>" placeholder="Description">
                                    <label style="font-size:0.78rem;"><input type="checkbox" name="is_active" value="1" <?= $cp['is_active'] ? 'checked' : '' ?>> Active</label>
                                    <button type="submit" class="adm-btn adm-btn-sm adm-btn-primary">Save</button>
                                </form>
                            </details>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="adm-panel adm-table-wrap">
    <div class="adm-panel-head">
        <div>
            <h2 class="adm-panel-title">Newsletter Subscribers (<?= count($subscribers) ?>)</h2>
            <p class="adm-panel-sub">Search subscribers and toggle subscription status.</p>
        </div>
        <form method="get" action="/admin/coupons" style="display:flex;gap:0.5rem;">
            <input type="search" name="sub_q" class="adm-input" placeholder="Search email" value="<?= esc($subQuery ?? '') ?>">
            <button type="submit" class="adm-btn adm-btn-sm">Filter</button>
        </form>
    </div>
    <table class="adm-table">
        <thead><tr><th>Email</th><th>Status</th><th>Subscribed At</th><th>Action</th></tr></thead>
        <tbody>
            <?php foreach ($subscribers as $sub): ?>
                <tr>
                    <td><?= esc($sub['email']) ?></td>
                    <td><span class="adm-badge <?= $sub['status'] === 'subscribed' ? 'adm-badge-success' : '' ?>"><?= esc($sub['status']) ?></span></td>
                    <td><?= esc($sub['subscribed_at']) ?></td>
                    <td>
                        <form method="post" action="/admin/subscribers/<?= (int) $sub['id'] ?>/toggle">
                            <?= csrf_field() ?>
                            <button type="submit" class="adm-btn adm-btn-sm"><?= $sub['status'] === 'subscribed' ? 'Unsubscribe' : 'Resubscribe' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?= $this->endSection() ?>
