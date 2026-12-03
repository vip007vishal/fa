<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<div class="adm-panel" style="margin-bottom:1.5rem;">
    <div class="adm-panel-head">
        <div>
            <h2 class="adm-panel-title">Create Category</h2>
            <p class="adm-panel-sub">Add a new storefront category and optionally attach a campaign thumbnail.</p>
        </div>
    </div>
    <form method="post" action="/admin/categories/store" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="adm-form-grid is-three">
            <div><label>Category Name</label><input type="text" name="name" class="adm-input" required placeholder="e.g. Outerwear"></div>
            <div><label>Slug</label><input type="text" name="slug" class="adm-input" placeholder="auto-generated if blank"></div>
            <div>
                <label>Style Studio Slot</label>
                <select name="studio_slot" class="adm-select">
                    <option value="top">Top</option>
                    <option value="bottom">Bottom</option>
                    <option value="footwear">Footwear</option>
                    <option value="none">None</option>
                </select>
            </div>
            <div><label>Sort Order</label><input type="number" name="sort_order" class="adm-input" value="10" min="0"></div>
            <div><label>Description</label><input type="text" name="description" class="adm-input" placeholder="Short category note"></div>
            <div><label>Image (JPG/PNG/WebP, max 4 MB)</label><input type="file" name="image" class="adm-input" accept="image/jpeg,image/png,image/webp"></div>
        </div>
        <div style="display:flex;align-items:center;gap:1.25rem;margin-top:1rem;">
            <label style="font-size:0.84rem;"><input type="checkbox" name="is_active" value="1" checked> Active on storefront</label>
            <label style="font-size:0.84rem;"><input type="checkbox" name="show_in_menu" value="1" checked> Show in Shop menu</label>
            <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">Create Category</button>
        </div>
    </form>
</div>

<div class="adm-panel adm-table-wrap">
    <div class="adm-panel-head">
        <div>
            <h2 class="adm-panel-title">Categories (<?= count($categories) ?>)</h2>
            <p class="adm-panel-sub">Categories with assigned products cannot be deleted until products are reassigned.</p>
        </div>
    </div>
    <table class="adm-table">
        <thead>
            <tr>
                <th>Image</th>
                <th>Name &amp; Slug</th>
                <th>Studio Slot</th>
                <th>Products</th>
                <th>Order</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($categories as $c): ?>
                <tr>
                    <td>
                        <?php if (! empty($c['image_path'])): ?>
                            <img src="<?= esc($c['image_path']) ?>" alt="" style="width:42px;height:50px;object-fit:cover;background:#EEECE5;border-radius:3px;">
                        <?php else: ?>
                            <span style="color:var(--adm-muted);font-size:0.75rem;">None</span>
                        <?php endif; ?>
                    </td>
                    <td><strong><?= esc($c['name']) ?></strong><br><small><code><?= esc($c['slug']) ?></code></small></td>
                    <td><span class="adm-badge adm-badge-gold"><?= esc(strtoupper($c['studio_slot'])) ?></span></td>
                    <td><?= (int) ($c['product_count'] ?? 0) ?></td>
                    <td><?= (int) $c['sort_order'] ?></td>
                    <td><?= $c['is_active'] ? '<span class="adm-badge adm-badge-success">Active</span>' : '<span class="adm-badge">Inactive</span>' ?></td>
                    <td>
                        <div style="display:flex;flex-wrap:wrap;gap:0.4rem;align-items:center;">
                            <form method="post" action="/admin/categories/<?= (int) $c['id'] ?>/toggle" style="display:inline;">
                                <?= csrf_field() ?>
                                <button type="submit" class="adm-btn adm-btn-sm"><?= $c['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                            </form>
                            <form method="post" action="/admin/categories/<?= (int) $c['id'] ?>/delete" style="display:inline;" onsubmit="return confirm('Delete category &quot;<?= esc($c['name'], 'js') ?>&quot;?');">
                                <?= csrf_field() ?>
                                <button type="submit" class="adm-btn adm-btn-sm adm-btn-danger">Delete</button>
                            </form>
                        </div>
                        <details style="margin-top:0.5rem;">
                            <summary style="font-size:0.78rem;cursor:pointer;">Edit category</summary>
                            <form method="post" action="/admin/categories/<?= (int) $c['id'] ?>/update" enctype="multipart/form-data" style="margin-top:0.6rem;display:grid;gap:0.45rem;min-width:280px;">
                                <?= csrf_field() ?>
                                <input type="text" name="name" class="adm-input" value="<?= esc($c['name']) ?>" required>
                                <input type="text" name="slug" class="adm-input" value="<?= esc($c['slug']) ?>" required>
                                <input type="text" name="description" class="adm-input" value="<?= esc($c['description'] ?? '') ?>" placeholder="Description">
                                <select name="studio_slot" class="adm-select">
                                    <?php foreach (['top', 'bottom', 'footwear', 'none'] as $slot): ?>
                                        <option value="<?= $slot ?>" <?= $c['studio_slot'] === $slot ? 'selected' : '' ?>><?= ucfirst($slot) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="number" name="sort_order" class="adm-input" value="<?= (int) $c['sort_order'] ?>">
                                <input type="file" name="image" class="adm-input" accept="image/jpeg,image/png,image/webp">
                                <label style="font-size:0.78rem;"><input type="checkbox" name="is_active" value="1" <?= $c['is_active'] ? 'checked' : '' ?>> Active</label>
                                <label style="font-size:0.78rem;"><input type="checkbox" name="show_in_menu" value="1" <?= ! empty($c['show_in_menu']) ? 'checked' : '' ?>> Show in Shop menu</label>
                                <button type="submit" class="adm-btn adm-btn-sm adm-btn-primary">Save Changes</button>
                            </form>
                        </details>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?= $this->endSection() ?>
