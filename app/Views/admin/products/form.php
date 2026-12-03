<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<?php $isEdit = ! empty($product); ?>
<div style="margin-bottom:1.25rem;">
    <a href="/admin/products" class="adm-btn adm-btn-sm">&larr; Back to Products</a>
</div>

<form method="post" action="<?= $isEdit ? '/admin/products/update/' . (int) $product['id'] : '/admin/products/store' ?>" enctype="multipart/form-data" class="adm-card">
    <?= csrf_field() ?>
    <h2 style="margin-top:0;"><?= $isEdit ? 'Edit Product' : 'Create New Product' ?></h2>

    <div class="adm-form-grid">
        <div>
            <label>Product Name *</label>
            <input type="text" name="name" class="adm-input" required value="<?= esc($product['name'] ?? '') ?>">
        </div>
        <div>
            <label>SKU *</label>
            <input type="text" name="sku" class="adm-input" required <?= $isEdit ? 'readonly' : '' ?> value="<?= esc($product['sku'] ?? '') ?>">
        </div>
        <div>
            <label>Category *</label>
            <select name="category_id" class="adm-select">
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= ($product && (int) $product['category_id'] === (int) $c['id']) ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label>Style Studio Slot</label>
            <select name="studio_slot" class="adm-select">
                <?php foreach (['none', 'top', 'bottom', 'footwear'] as $sl): ?>
                    <option value="<?= $sl ?>" <?= ($product && $product['studio_slot'] === $sl) ? 'selected' : '' ?>><?= strtoupper($sl) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label>Regular Price (₹) *</label>
            <input type="number" step="0.01" name="regular_price" class="adm-input" required value="<?= esc($product['regular_price'] ?? '') ?>">
        </div>
        <div>
            <label>Sale Price (₹)</label>
            <input type="number" step="0.01" name="sale_price" class="adm-input" value="<?= esc($product['sale_price'] ?? '') ?>">
        </div>
    </div>

    <div style="margin-top:1rem;">
        <label>Short Description</label>
        <input type="text" name="short_description" class="adm-input" value="<?= esc($product['short_description'] ?? '') ?>">
    </div>
    <div style="margin-top:1rem;">
        <label>Full Description</label>
        <textarea name="description" rows="4" class="adm-textarea"><?= esc($product['description'] ?? '') ?></textarea>
    </div>

    <?php if (! $isEdit): ?>
        <div class="adm-form-grid" style="margin-top:1rem;">
            <div>
                <label>Main Image</label>
                <input type="file" name="main_image" accept="image/*" class="adm-input">
            </div>
            <div>
                <label>Initial Variant Stock</label>
                <input type="number" name="initial_stock" class="adm-input" value="15">
            </div>
        </div>
    <?php endif; ?>

    <div style="display:flex;flex-wrap:wrap;gap:1.5rem;margin-top:1.25rem;">
        <label><input type="checkbox" name="is_published" value="1" <?= (! $isEdit || ! empty($product['is_published'])) ? 'checked' : '' ?>> Published</label>
        <label><input type="checkbox" name="is_featured" value="1" <?= ! empty($product['is_featured']) ? 'checked' : '' ?>> Featured</label>
        <label><input type="checkbox" name="is_trending" value="1" <?= ! empty($product['is_trending']) ? 'checked' : '' ?>> Trending</label>
        <label><input type="checkbox" name="is_best_seller" value="1" <?= ! empty($product['is_best_seller']) ? 'checked' : '' ?>> Best Seller</label>
        <label><input type="checkbox" name="is_new_arrival" value="1" <?= ! empty($product['is_new_arrival']) ? 'checked' : '' ?>> New Arrival</label>
        <label><input type="checkbox" name="studio_enabled" value="1" <?= ! empty($product['studio_enabled']) ? 'checked' : '' ?>> Enable in Style Studio</label>
    </div>

    <button type="submit" class="adm-btn adm-btn-primary" style="margin-top:1.5rem;">Save Product</button>
</form>

<?= $this->endSection() ?>
