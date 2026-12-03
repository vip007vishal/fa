<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<div class="adm-head">
    <h1><?= $archived ? 'Archived products' : 'Products' ?> <small><?= count($products) ?></small></h1>
    <a href="/admin/products/create" class="adm-btn adm-btn-primary">+ Add product</a>
</div>

<form method="get" action="/admin/products" class="adm-filters" role="search">
    <input type="search" name="q" class="adm-input" placeholder="Name or SKU" aria-label="Name or SKU" value="<?= esc($filters['q']) ?>">
    <select name="category" class="adm-select" aria-label="Category">
        <option value="">All categories</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= $filters['category'] === (int) $c['id'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="state" class="adm-select" aria-label="Publication">
        <?php foreach (['' => 'Published and draft', 'published' => 'Published', 'draft' => 'Draft', 'archived' => 'Archived'] as $value => $label): ?>
            <option value="<?= $value ?>" <?= $filters['state'] === $value ? 'selected' : '' ?>><?= $label ?></option>
        <?php endforeach; ?>
    </select>
    <select name="stock" class="adm-select" aria-label="Stock">
        <?php foreach (['' => 'Any stock', 'in' => 'In stock', 'low' => 'Low stock', 'out' => 'Out of stock'] as $value => $label): ?>
            <option value="<?= $value ?>" <?= $filters['stock'] === $value ? 'selected' : '' ?>><?= $label ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="adm-btn">Filter</button>
    <a href="/admin/products" class="adm-link">Clear</a>
</form>

<div class="adm-card adm-table-wrap">
    <table class="adm-table adm-products">
        <thead>
            <tr><th>Product</th><th>Category</th><th class="num">Price</th><th>Stock</th><th>Status</th><th>Studio</th><th>Updated</th><th><span class="adm-sr">Actions</span></th></tr>
        </thead>
        <tbody>
            <?php if (! $products): ?>
                <tr><td colspan="8" class="adm-empty">No products match these filters.</td></tr>
            <?php endif; ?>
            <?php foreach ($products as $p): $id = (int) $p['id']; $free = (int) $p['available_stock']; ?>
                <tr data-sku="<?= esc($p['sku'], 'attr') ?>">
                    <td>
                        <div class="adm-product">
                            <img src="<?= esc($p['main_image'] ?: '/assets/images/branding/placeholder-garment.png') ?>" alt="" loading="lazy">
                            <div><strong><?= esc($p['name']) ?></strong><code><?= esc($p['sku']) ?></code></div>
                        </div>
                    </td>
                    <td><?= esc($p['category_name']) ?></td>
                    <td class="num"><?= fox_price($p['sale_price'] ?: $p['regular_price']) ?></td>
                    <td>
                        <?php if ($free <= 0): ?>
                            <span class="adm-badge adm-badge-danger">Out of stock</span>
                        <?php elseif ((int) $p['low_variants'] > 0): ?>
                            <span class="adm-badge adm-badge-gold">Low stock</span> <small><?= $free ?></small>
                        <?php else: ?>
                            <span class="adm-badge adm-badge-success">In stock</span> <small><?= $free ?></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($archived): ?><span class="adm-badge">Archived</span>
                        <?php elseif ($p['is_published']): ?><span class="adm-badge adm-badge-success">Published</span>
                        <?php else: ?><span class="adm-badge">Draft</span><?php endif; ?>
                        <?php if ($p['is_featured']): ?><small>Featured</small><?php endif; ?>
                    </td>
                    <td><?= $p['studio_item_id'] && $p['studio_active'] ? esc(ucfirst($p['studio_slot'])) : '—' ?></td>
                    <td><small><?= $p['updated_at'] ? date('d M Y', strtotime($p['updated_at'])) : '—' ?></small></td>
                    <td class="adm-actions">
                        <?php if ($archived): ?>
                            <form method="post" action="/admin/products/<?= $id ?>/restore">
                                <?= csrf_field() ?><button class="adm-btn adm-btn-sm" type="submit">Restore</button>
                            </form>
                        <?php else: ?>
                            <a href="/admin/products/edit/<?= $id ?>" class="adm-btn adm-btn-sm">Edit</a>
                            <a href="/admin/products/<?= $id ?>/restock" class="adm-btn adm-btn-sm">Restock</a>
                            <details class="adm-more">
                                <summary class="adm-btn adm-btn-sm" aria-label="More actions for <?= esc($p['name'], 'attr') ?>">&#8943;</summary>
                                <div>
                                    <form method="post" action="/admin/products/<?= $id ?>/publish">
                                        <?= csrf_field() ?><button type="submit"><?= $p['is_published'] ? 'Unpublish' : 'Publish' ?></button>
                                    </form>
                                    <form method="post" action="/admin/products/<?= $id ?>/feature">
                                        <?= csrf_field() ?><button type="submit"><?= $p['is_featured'] ? 'Remove from featured' : 'Feature' ?></button>
                                    </form>
                                    <form method="post" action="/admin/products/<?= $id ?>/out-of-stock" data-confirm="Mark every variant of <?= esc($p['name'], 'attr') ?> out of stock? Units reserved for orders are kept.">
                                        <?= csrf_field() ?><button type="submit">Mark out of stock</button>
                                    </form>
                                    <form method="post" action="/admin/products/<?= $id ?>/archive" data-confirm="Archive <?= esc($p['name'], 'attr') ?>? It leaves the shop and can be restored later.">
                                        <?= csrf_field() ?><button type="submit" class="is-danger">Archive</button>
                                    </form>
                                </div>
                            </details>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?= $this->endSection() ?>
