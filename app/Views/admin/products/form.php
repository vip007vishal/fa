<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<?php
$isEdit   = ! empty($product);
$archived = $isEdit && $product['deleted_at'] !== null;
$value    = static fn (string $key, $default = '') => old($key) ?? ($product[$key] ?? $default);
$flag     = static fn (string $key, bool $default = false): bool => old('name') !== null ? (bool) old($key) : ($product ? ! empty($product[$key]) : $default);
$slot     = (string) $value('studio_slot', 'none');
$studioOn = old('name') !== null ? (bool) old('studio_enabled') : (! empty($studioItem) && $studioItem['is_active']);
$rows     = json_decode((string) old('variants_json'), true);
if (! is_array($rows)) {
    $rows = array_map(static fn ($v) => [
        'id' => (int) $v['id'], 'colour_id' => (int) $v['colour_id'], 'size_id' => (int) $v['size_id'], 'sku' => $v['sku'],
        'regular_price_override' => $v['regular_price_override'] ?? '', 'sale_price_override' => $v['sale_price_override'] ?? '',
        'low_stock_threshold' => (int) $v['low_stock_threshold'], 'is_active' => (int) $v['is_active'],
        'on_hand' => (int) $v['stock_on_hand'], 'reserved' => (int) $v['reserved_stock'],
    ], $variants);
}
$types = ['main' => 'Main', 'alternate' => 'Alternate', 'back' => 'Back', 'detail' => 'Detail', 'lifestyle' => 'Lifestyle', 'studio_transparent' => 'Studio cutout'];
$input = static function (string $name, string $label, string $current, array $attrs = []) {
    $extra = '';
    foreach ($attrs as $k => $v) {
        $extra .= ' ' . $k . '="' . esc((string) $v, 'attr') . '"';
    }
    return '<label class="adm-field"><span>' . $label . '</span><input class="adm-input" name="' . $name . '" value="' . esc($current, 'attr') . '"' . $extra . '></label>';
};
?>

<div class="adm-head">
    <h1><?= $isEdit ? esc($product['name']) : 'New product' ?></h1>
    <div>
        <?php if ($isEdit && ! $archived): ?>
            <a href="/admin/products/<?= (int) $product['id'] ?>/restock" class="adm-btn">Restock</a>
            <a href="/admin/inventory?product=<?= (int) $product['id'] ?>" class="adm-btn">Stock history</a>
            <?php if ($product['is_published']): ?><a href="/product/<?= esc($product['slug']) ?>" class="adm-btn" target="_blank">View</a><?php endif; ?>
        <?php endif; ?>
        <a href="/admin/products" class="adm-btn">Back</a>
    </div>
</div>

<?php if ($archived): ?>
    <p class="adm-note">This product is archived. Restore it from the archived list before editing.</p>
<?php endif; ?>

<div id="adm-errors" class="adm-errors" role="alert" tabindex="-1" hidden></div>

<form method="post" action="<?= $isEdit ? '/admin/products/update/' . (int) $product['id'] : '/admin/products/store' ?>" enctype="multipart/form-data" id="adm-product" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="variants_json" id="variants-json">
    <input type="hidden" name="images_meta" id="images-meta">

    <section class="adm-card">
        <h2>Product</h2>
        <div class="adm-form-grid">
            <?= $input('name', 'Product name *', (string) $value('name'), ['required' => 'required', 'maxlength' => 180]) ?>
            <?= $input('sku', 'SKU *', (string) $value('sku'), ['required' => 'required', 'maxlength' => 64]) ?>
            <?= $input('slug', 'Web address (leave empty to generate)', (string) $value('slug'), ['maxlength' => 190]) ?>
            <label class="adm-field"><span>Category *</span>
                <select name="category_id" class="adm-select">
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" data-slot="<?= esc($c['studio_slot'], 'attr') ?>" <?= (int) $value('category_id', 0) === (int) $c['id'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <?= $input('regular_price', 'Regular price (₹) *', (string) $value('regular_price'), ['type' => 'number', 'step' => '0.01', 'min' => '0', 'required' => 'required']) ?>
            <?= $input('sale_price', 'Sale price (₹)', (string) $value('sale_price'), ['type' => 'number', 'step' => '0.01', 'min' => '0']) ?>
        </div>
        <?= $input('short_description', 'Short description', (string) $value('short_description'), ['maxlength' => 300]) ?>
        <label class="adm-field"><span>Full description</span><textarea name="description" rows="4" class="adm-textarea"><?= esc($value('description')) ?></textarea></label>
    </section>

    <section class="adm-card">
        <h2>Details</h2>
        <div class="adm-form-grid is-three">
            <?= $input('material', 'Material', (string) $value('material'), ['maxlength' => 100]) ?>
            <?= $input('fabric', 'Fabric', (string) $value('fabric'), ['maxlength' => 100]) ?>
            <?= $input('fit', 'Fit', (string) $value('fit'), ['maxlength' => 80, 'list' => 'adm-fits']) ?>
            <?= $input('pattern', 'Pattern', (string) $value('pattern'), ['maxlength' => 80]) ?>
            <?= $input('sleeve', 'Sleeve', (string) $value('sleeve'), ['maxlength' => 80]) ?>
            <?= $input('collar', 'Collar', (string) $value('collar'), ['maxlength' => 80]) ?>
            <?= $input('occasion', 'Occasion', (string) $value('occasion'), ['maxlength' => 100]) ?>
        </div>
        <datalist id="adm-fits"><option value="Relaxed"><option value="Regular"><option value="Tailored"></datalist>
        <label class="adm-field"><span>Care instructions</span><textarea name="care_instructions" rows="2" class="adm-textarea"><?= esc($value('care_instructions')) ?></textarea></label>
    </section>

    <section class="adm-card">
        <h2>Search &amp; sharing</h2>
        <div class="adm-form-grid">
            <?= $input('search_keywords', 'Search keywords', (string) $value('search_keywords'), ['maxlength' => 255]) ?>
            <?= $input('meta_title', 'Meta title', (string) $value('meta_title'), ['maxlength' => 200]) ?>
        </div>
        <?= $input('meta_description', 'Meta description', (string) $value('meta_description'), ['maxlength' => 320]) ?>
    </section>

    <section class="adm-card">
        <h2>Images</h2>
        <p class="adm-hint">JPG, PNG, WebP or AVIF, up to 6 MB each. A “Studio cutout” must have a transparent background.</p>
        <div class="adm-images" id="adm-images">
            <?php foreach ($images as $img): $iid = (int) $img['id']; ?>
                <figure class="adm-image">
                    <img src="<?= esc($img['image_path']) ?>" alt="">
                    <label class="adm-check"><input type="radio" name="primary_image" value="id:<?= $iid ?>" <?= $img['is_primary'] ? 'checked' : '' ?>> Primary</label>
                    <select name="existing[<?= $iid ?>][image_type]" class="adm-select" aria-label="Image type">
                        <?php foreach ($types as $key => $label): ?><option value="<?= $key ?>" <?= $img['image_type'] === $key ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
                    </select>
                    <input type="text" name="existing[<?= $iid ?>][alt_text]" class="adm-input" maxlength="200" value="<?= esc($img['alt_text'] ?? '') ?>" placeholder="Alt text" aria-label="Alt text">
                    <label class="adm-order">Order <input type="number" name="existing[<?= $iid ?>][sort_order]" class="adm-input adm-qty" min="0" max="999" value="<?= (int) $img['sort_order'] ?>"></label>
                    <label class="adm-check is-danger"><input type="checkbox" name="existing[<?= $iid ?>][remove]" value="1"> Remove</label>
                </figure>
            <?php endforeach; ?>
        </div>
        <label class="adm-field"><span>Add images</span><input type="file" name="images[]" id="adm-files" class="adm-input" multiple accept="image/jpeg,image/png,image/webp,image/avif"></label>
    </section>

    <section class="adm-card">
        <h2>Colours, sizes &amp; stock</h2>
        <div class="adm-matrix">
            <fieldset>
                <legend>Colours</legend>
                <?php foreach ($colours as $c): ?>
                    <label class="adm-chip"><input type="checkbox" value="<?= (int) $c['id'] ?>" data-colour><i style="background:<?= esc($c['hex_code'], 'attr') ?>"></i><?= esc($c['name']) ?></label>
                <?php endforeach; ?>
            </fieldset>
            <fieldset>
                <legend>Sizes <small>shown for the chosen category</small></legend>
                <?php foreach ($sizes as $s): ?>
                    <label class="adm-chip" data-group="<?= esc($s['size_group'], 'attr') ?>"><input type="checkbox" value="<?= (int) $s['id'] ?>" data-size><?= esc($s['name']) ?></label>
                <?php endforeach; ?>
            </fieldset>
            <div class="adm-filters">
                <label>Starting stock <input type="number" id="matrix-stock" class="adm-input adm-qty" min="0" step="1" value="0"></label>
                <label>Low stock at <input type="number" id="matrix-low" class="adm-input adm-qty" min="0" step="1" value="5"></label>
                <button type="button" class="adm-btn" id="matrix-add">Add selected combinations</button>
                <span class="adm-hint" id="matrix-note" aria-live="polite"></span>
            </div>
        </div>

        <div class="adm-table-wrap">
            <table class="adm-table adm-variants">
                <thead><tr><th>Variant</th><th>SKU</th><th>Price override</th><th>Sale override</th><th>Stock</th><th>Low at</th><th>Active</th><th></th></tr></thead>
                <tbody id="variant-rows"></tbody>
            </table>
        </div>
        <p class="adm-hint">Leave a variant SKU empty to generate it. Stock for saved variants is changed through Restock or Inventory, so every change is recorded.</p>
    </section>

    <section class="adm-card">
        <h2>Visibility &amp; Style Studio</h2>
        <div class="adm-checks">
            <?php foreach (['is_published' => ['Published', true], 'is_featured' => ['Featured', false], 'is_new_arrival' => ['New arrival', false], 'is_trending' => ['Trending', false], 'is_best_seller' => ['Best seller', false]] as $key => [$label, $default]): ?>
                <label class="adm-check"><input type="checkbox" name="<?= $key ?>" value="1" <?= $flag($key, $default) ? 'checked' : '' ?>> <?= $label ?></label>
            <?php endforeach; ?>
            <label class="adm-check"><input type="checkbox" name="studio_enabled" value="1" <?= $studioOn ? 'checked' : '' ?>> Show in Style Studio</label>
        </div>
        <div class="adm-form-grid is-three">
            <label class="adm-field"><span>Studio row</span>
                <select name="studio_slot" class="adm-select">
                    <?php foreach (['none' => 'None', 'top' => 'Top', 'bottom' => 'Bottom', 'footwear' => 'Footwear'] as $key => $label): ?>
                        <option value="<?= $key ?>" <?= $slot === $key ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <?php if (empty($studioItem)): ?>
                <label class="adm-field"><span>Audience</span>
                    <select name="studio_audience" class="adm-select"><option value="unisex">Unisex</option><option value="women">Women</option><option value="men">Men</option></select>
                </label>
                <label class="adm-field"><span>Formality</span>
                    <select name="studio_formality" class="adm-select"><option value="smart_casual">Smart casual</option><option value="formal">Formal</option><option value="casual">Casual</option><option value="lounge">Lounge</option></select>
                </label>
            <?php else: ?>
                <p class="adm-hint">Scale, position, moods and audience are edited in <a href="/admin/style-studio">Style Studio</a>.</p>
            <?php endif; ?>
        </div>
    </section>

    <div class="adm-savebar">
        <button type="submit" class="adm-btn adm-btn-primary" <?= $archived ? 'disabled' : '' ?>><?= $isEdit ? 'Save changes' : 'Create product' ?></button>
        <span class="adm-hint" id="adm-saving" aria-live="polite"></span>
    </div>
</form>

<script type="application/json" id="adm-data"><?= json_encode([
    'colours' => array_column($colours, 'name', 'id'),
    'sizes'   => array_column($sizes, 'name', 'id'),
    'types'   => $types,
    'rows'    => $rows,
    'maxKb'   => \App\Services\ProductService::MAX_IMAGE_KB,
], JSON_HEX_TAG | JSON_HEX_AMP) ?></script>

<?= $this->endSection() ?>
