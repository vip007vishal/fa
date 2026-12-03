<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;">
    <h1 style="margin:0;font-size:1.35rem;">Product Catalogue (<?= count($products) ?>)</h1>
    <a href="/admin/products/create" class="adm-btn adm-btn-primary">+ Add Product</a>
</div>

<div class="adm-card adm-table-wrap">
    <table class="adm-table">
        <thead>
            <tr>
                <th>Product</th>
                <th>SKU</th>
                <th>Category</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Studio</th>
                <th>Status</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $p): ?>
                <tr>
                    <td style="display:flex;align-items:center;gap:0.75rem;">
                        <img src="<?= esc($p['main_image'] ?: '/assets/images/branding/placeholder-garment.png') ?>" alt="" style="width:40px;height:50px;object-fit:cover;">
                        <strong><?= esc($p['name']) ?></strong>
                    </td>
                    <td><?= esc($p['sku']) ?></td>
                    <td><?= esc($p['category_name']) ?></td>
                    <td><?= fox_price($p['sale_price'] ?: $p['regular_price']) ?></td>
                    <td><?= (int) ($p['total_stock'] ?? 0) ?></td>
                    <td><?= $p['studio_enabled'] ? '<span class="adm-badge adm-badge-gold">' . esc($p['studio_slot']) . '</span>' : '—' ?></td>
                    <td><?= $p['is_published'] ? '<span class="adm-badge adm-badge-success">Published</span>' : '<span class="adm-badge">Draft</span>' ?></td>
                    <td><a href="/admin/products/edit/<?= (int) $p['id'] ?>" class="adm-btn adm-btn-sm">Edit</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?= $this->endSection() ?>
