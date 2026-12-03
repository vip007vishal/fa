<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;">
    <h1 style="margin:0;font-size:1.35rem;">Variant Inventory Management</h1>
    <a href="/admin/inventory/export" class="adm-btn adm-btn-gold">Export CSV</a>
</div>

<div class="adm-card adm-table-wrap" style="margin-bottom:2rem;">
    <table class="adm-table">
        <thead>
            <tr>
                <th>SKU</th>
                <th>Product</th>
                <th>Colour / Size</th>
                <th>On Hand</th>
                <th>Reserved</th>
                <th>Available</th>
                <th>Adjust Stock</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($variants as $v): $avail = max(0, (int) $v['stock_on_hand'] - (int) $v['reserved_stock']); ?>
                <tr>
                    <td><code><?= esc($v['sku']) ?></code></td>
                    <td><?= esc($v['product_name']) ?></td>
                    <td><?= esc($v['colour_name']) ?> / <?= esc($v['size_name']) ?></td>
                    <td><?= (int) $v['stock_on_hand'] ?></td>
                    <td><?= (int) $v['reserved_stock'] ?></td>
                    <td>
                        <?php if ($avail <= 0): ?>
                            <span class="adm-badge adm-badge-danger">Out (0)</span>
                        <?php elseif ($avail <= (int) $v['low_stock_threshold']): ?>
                            <span class="adm-badge adm-badge-gold">Low (<?= $avail ?>)</span>
                        <?php else: ?>
                            <span class="adm-badge adm-badge-success"><?= $avail ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form method="post" action="/admin/inventory/adjust" style="display:flex;gap:0.35rem;align-items:center;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="variant_id" value="<?= (int) $v['id'] ?>">
                            <select name="movement_type" class="adm-select" style="width:auto;padding:0.3rem;">
                                <option value="addition">+ Add</option>
                                <option value="reduction">- Reduce</option>
                                <option value="correction">= Set</option>
                            </select>
                            <input type="number" name="quantity" class="adm-input" style="width:70px;padding:0.3rem;" min="0" required>
                            <input type="text" name="reason" class="adm-input" style="width:130px;padding:0.3rem;" placeholder="Reason">
                            <button type="submit" class="adm-btn adm-btn-sm adm-btn-primary">Apply</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="adm-card adm-table-wrap">
    <h2 style="margin-top:0;font-size:1.1rem;">Recent Stock Movements</h2>
    <table class="adm-table">
        <thead><tr><th>SKU</th><th>Product</th><th>Type</th><th>Change</th><th>Prev &rarr; New</th><th>Reason</th><th>Date</th></tr></thead>
        <tbody>
            <?php foreach ($movements as $m): ?>
                <tr>
                    <td><code><?= esc($m['variant_sku']) ?></code></td>
                    <td><?= esc($m['product_name']) ?></td>
                    <td><?= esc($m['movement_type']) ?></td>
                    <td><?= (int) $m['quantity_change'] ?></td>
                    <td><?= (int) $m['previous_stock'] ?> &rarr; <?= (int) $m['new_stock'] ?></td>
                    <td><?= esc($m['reason']) ?></td>
                    <td><?= esc($m['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?= $this->endSection() ?>
