<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<div class="adm-head">
    <h1>Inventory <small><?= count($variants) ?> variants</small></h1>
    <a href="/admin/inventory/export" class="adm-btn adm-btn-gold">Export CSV</a>
</div>

<form method="get" action="/admin/inventory" class="adm-filters" role="search">
    <input type="search" name="q" class="adm-input" placeholder="SKU or name" aria-label="SKU or name" value="<?= esc($filters['q']) ?>">
    <select name="product" class="adm-select" aria-label="Product">
        <option value="">All products</option>
        <?php foreach ($products as $p): ?>
            <option value="<?= (int) $p['id'] ?>" <?= $filters['product'] === (int) $p['id'] ? 'selected' : '' ?>><?= esc($p['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="colour" class="adm-select" aria-label="Colour">
        <option value="">All colours</option>
        <?php foreach ($colours as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= $filters['colour'] === (int) $c['id'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="size" class="adm-select" aria-label="Size">
        <option value="">All sizes</option>
        <?php foreach ($sizes as $s): ?>
            <option value="<?= (int) $s['id'] ?>" <?= $filters['size'] === (int) $s['id'] ? 'selected' : '' ?>><?= esc($s['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="stock" class="adm-select" aria-label="Stock">
        <?php foreach (['' => 'Any stock', 'low' => 'Low stock', 'out' => 'Out of stock'] as $value => $label): ?>
            <option value="<?= $value ?>" <?= $filters['stock'] === $value ? 'selected' : '' ?>><?= $label ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="adm-btn">Filter</button>
    <a href="/admin/inventory" class="adm-link">Clear</a>
</form>

<div class="adm-card adm-table-wrap">
    <table class="adm-table">
        <thead>
            <tr><th>Product / SKU</th><th>Colour / size</th><th class="num">On hand</th><th class="num">Reserved</th><th class="num">Low at</th><th>Available</th><th>Adjust</th></tr>
        </thead>
        <tbody>
            <?php if (! $variants): ?>
                <tr><td colspan="7" class="adm-empty">No variants match these filters.</td></tr>
            <?php endif; ?>
            <?php foreach ($variants as $v): $avail = max(0, (int) $v['stock_on_hand'] - (int) $v['reserved_stock']); ?>
                <tr data-variant-sku="<?= esc($v['sku'], 'attr') ?>">
                    <td><strong><?= esc($v['product_name']) ?></strong><br><code><?= esc($v['sku']) ?></code></td>
                    <td><?= esc($v['colour_name']) ?> / <?= esc($v['size_name']) ?><?= $v['is_active'] ? '' : ' <span class="adm-badge">Inactive</span>' ?></td>
                    <td class="num"><?= (int) $v['stock_on_hand'] ?></td>
                    <td class="num"><?= (int) $v['reserved_stock'] ?></td>
                    <td class="num"><?= (int) $v['low_stock_threshold'] ?></td>
                    <td>
                        <?php if ($avail <= 0): ?>
                            <span class="adm-badge adm-badge-danger">Out · 0</span>
                        <?php elseif ($avail <= (int) $v['low_stock_threshold']): ?>
                            <span class="adm-badge adm-badge-gold">Low · <?= $avail ?></span>
                        <?php else: ?>
                            <span class="adm-badge adm-badge-success">In · <?= $avail ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form method="post" action="/admin/inventory/adjust" class="adm-adjust">
                            <?= csrf_field() ?>
                            <input type="hidden" name="variant_id" value="<?= (int) $v['id'] ?>">
                            <select name="movement_type" class="adm-select" aria-label="Movement type">
                                <option value="addition">Add</option>
                                <option value="reduction">Reduce</option>
                                <option value="return_restock">Return</option>
                                <option value="correction">Set to</option>
                            </select>
                            <input type="number" name="quantity" class="adm-input adm-qty" min="0" step="1" required aria-label="Quantity">
                            <input type="text" name="reason" class="adm-input" maxlength="255" placeholder="Reason" aria-label="Reason">
                            <button type="submit" class="adm-btn adm-btn-sm adm-btn-primary">Apply</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="adm-card adm-table-wrap">
    <h2>Recent stock movements</h2>
    <table class="adm-table">
        <thead><tr><th>Date</th><th>Product / SKU</th><th>Type</th><th class="num">Change</th><th class="num">From &rarr; to</th><th>Reason</th><th>By</th></tr></thead>
        <tbody>
            <?php if (! $movements): ?>
                <tr><td colspan="7" class="adm-empty">No movements yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($movements as $m): ?>
                <tr>
                    <td><small><?= esc($m['created_at']) ?></small></td>
                    <td><?= esc($m['product_name']) ?><br><code><?= esc($m['variant_sku']) ?></code></td>
                    <td><?= esc(ucfirst(str_replace('_', ' ', $m['movement_type']))) ?></td>
                    <td class="num"><?= (int) $m['quantity_change'] > 0 ? '+' : '' ?><?= (int) $m['quantity_change'] ?></td>
                    <td class="num"><?= (int) $m['previous_stock'] ?> &rarr; <?= (int) $m['new_stock'] ?></td>
                    <td><?= esc($m['reason']) ?></td>
                    <td><small><?= esc($m['admin_name'] ?? 'System') ?></small></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?= $this->endSection() ?>
