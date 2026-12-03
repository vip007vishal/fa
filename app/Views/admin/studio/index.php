<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<?php
$tops     = array_values(array_filter($items, static fn ($i) => $i['slot'] === 'top'));
$bottoms  = array_values(array_filter($items, static fn ($i) => $i['slot'] === 'bottom'));
$footwear = array_values(array_filter($items, static fn ($i) => $i['slot'] === 'footwear'));
?>

<div class="adm-kpi-grid">
    <div class="adm-card"><div class="adm-kpi-label">Active Tops</div><div class="adm-kpi-value"><?= (int) $counts['top'] ?></div></div>
    <div class="adm-card"><div class="adm-kpi-label">Active Bottoms</div><div class="adm-kpi-value"><?= (int) $counts['bottom'] ?></div></div>
    <div class="adm-card"><div class="adm-kpi-label">Active Footwear</div><div class="adm-kpi-value"><?= (int) $counts['footwear'] ?></div></div>
    <div class="adm-card"><div class="adm-kpi-label">Active Backdrop Themes</div><div class="adm-kpi-value"><?= (int) $counts['themes'] ?></div></div>
</div>

<!-- 1. THEME MANAGEMENT + LIVE PREVIEW -->
<div class="adm-panel" style="margin-bottom:1.5rem;">
    <div class="adm-panel-head">
        <div>
            <h2 class="adm-panel-title">Backdrop Themes</h2>
            <p class="adm-panel-sub">Create, edit, preview, and set the default Style Studio backdrop theme (including Espresso Atelier).</p>
        </div>
    </div>

    <div class="adm-table-wrap" style="margin-bottom:1.5rem;">
        <table class="adm-table">
            <thead>
                <tr>
                    <th>Palette</th>
                    <th>Theme Name</th>
                    <th>Mode</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($themes as $th): ?>
                    <tr>
                        <td>
                            <div style="display:flex;gap:4px;align-items:center;">
                                <span title="Background <?= esc($th['bg_hex']) ?>" style="width:20px;height:20px;border-radius:3px;background:<?= esc($th['bg_hex'], 'attr') ?>;border:1px solid #ccc;"></span>
                                <span title="Surface <?= esc($th['surface_hex']) ?>" style="width:14px;height:20px;border-radius:2px;background:<?= esc($th['surface_hex'], 'attr') ?>;border:1px solid #ccc;"></span>
                                <span title="Accent <?= esc($th['accent_hex']) ?>" style="width:14px;height:20px;border-radius:2px;background:<?= esc($th['accent_hex'], 'attr') ?>;border:1px solid #ccc;"></span>
                            </div>
                        </td>
                        <td>
                            <strong><?= esc($th['name']) ?></strong>
                            <?php if ((int) $th['is_default'] === 1): ?>
                                <span class="adm-badge adm-badge-gold" style="margin-left:0.4rem;">Default</span>
                            <?php endif; ?>
                            <br><small style="color:var(--adm-muted);"><code><?= esc($th['slug']) ?></code></small>
                        </td>
                        <td><?= esc(ucfirst($th['contrast_mode'])) ?></td>
                        <td><?= $th['is_active'] ? '<span class="adm-badge adm-badge-success">Active</span>' : '<span class="adm-badge">Disabled</span>' ?></td>
                        <td>
                            <div style="display:flex;flex-wrap:wrap;gap:0.4rem;align-items:center;">
                                <button type="button" class="adm-btn adm-btn-sm" data-edit-theme="<?= esc(json_encode($th), 'attr') ?>">Edit / Preview</button>
                                <?php if (! (int) $th['is_default']): ?>
                                    <form method="post" action="/admin/style-studio/theme/<?= (int) $th['id'] ?>/default" style="display:inline;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="adm-btn adm-btn-sm">Set Default</button>
                                    </form>
                                    <form method="post" action="/admin/style-studio/theme/<?= (int) $th['id'] ?>/toggle" style="display:inline;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="adm-btn adm-btn-sm"><?= $th['is_active'] ? 'Disable' : 'Enable' ?></button>
                                    </form>
                                    <form method="post" action="/admin/style-studio/theme/<?= (int) $th['id'] ?>/delete" style="display:inline;" onsubmit="return confirm('Delete theme &quot;<?= esc($th['name'], 'js') ?>&quot;? Only unreferenced themes can be deleted.');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="adm-btn adm-btn-sm adm-btn-danger">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="adm-split-editor">
        <form id="theme-editor-form" method="post" action="/admin/style-studio/theme/store">
            <?= csrf_field() ?>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.9rem;">
                <h3 id="theme-form-heading" style="margin:0;font-size:1rem;">Create New Theme</h3>
                <button type="button" id="theme-reset-btn" class="adm-btn adm-btn-sm">New / Restore Defaults</button>
            </div>
            <div class="adm-form-grid">
                <div><label>Theme Name</label><input type="text" name="name" id="th-name" class="adm-input" required placeholder="e.g. Espresso Atelier"></div>
                <div><label>Slug</label><input type="text" name="slug" id="th-slug" class="adm-input" placeholder="auto-generated if blank"></div>
                <div>
                    <label>Contrast Mode</label>
                    <select name="contrast_mode" id="th-mode" class="adm-select">
                        <option value="dark">Dark</option>
                        <option value="light">Light</option>
                    </select>
                </div>
                <div><label>Sort Order</label><input type="number" name="sort_order" id="th-sort" class="adm-input" value="10" min="0"></div>
            </div>

            <div class="adm-color-grid">
                <?php
                $colorFields = [
                    'bg_hex'             => ['Main Background', '#30221D'],
                    'surface_hex'        => ['Surface', '#3D2B24'],
                    'text_primary_hex'   => ['Primary Text', '#F3ECE4'],
                    'text_secondary_hex' => ['Secondary Text', '#C7B6A8'],
                    'accent_hex'         => ['Accent', '#B58A69'],
                    'border_hex'         => ['Borders', '#664B3D'],
                    'button_bg_hex'      => ['Button Background', '#B58A69'],
                    'button_text_hex'    => ['Button Text', '#241813'],
                ];
                foreach ($colorFields as $key => [$label, $def]): ?>
                    <div class="adm-color-field">
                        <label for="th-<?= $key ?>"><?= $label ?></label>
                        <div class="adm-color-pair">
                            <input type="color" value="<?= $def ?>" data-color-picker="<?= $key ?>" aria-label="<?= $label ?> colour picker">
                            <input type="text" name="<?= $key ?>" id="th-<?= $key ?>" value="<?= $def ?>" pattern="^#[0-9A-Fa-f]{6}$" maxlength="7" class="adm-input" required>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div style="display:flex;gap:1.5rem;margin:1rem 0;">
                <label style="display:flex;align-items:center;gap:0.4rem;font-size:0.84rem;">
                    <input type="checkbox" name="is_active" id="th-active" value="1" checked> Active in Studio
                </label>
                <label style="display:flex;align-items:center;gap:0.4rem;font-size:0.84rem;">
                    <input type="checkbox" name="is_default" id="th-default" value="1"> Set as Default Theme
                </label>
            </div>

            <div style="display:flex;gap:0.6rem;">
                <button type="submit" class="adm-btn adm-btn-primary">Save Theme</button>
                <button type="button" id="theme-cancel-btn" class="adm-btn" style="display:none;">Cancel Edit</button>
            </div>
        </form>

        <div class="adm-theme-preview-wrap">
            <div class="adm-kpi-label" style="margin-bottom:0.55rem;">Live Studio Backdrop Preview</div>
            <div id="theme-live-preview" class="adm-theme-preview" style="background:#30221D;color:#F3ECE4;border-color:#664B3D;">
                <div class="adm-tp-top" style="border-color:#664B3D;">
                    <span class="adm-tp-label" style="color:#B58A69;">FOX STYLE STUDIO</span>
                    <span class="adm-tp-pill" style="background:#3D2B24;color:#C7B6A8;border-color:#664B3D;">Tailored Look</span>
                </div>
                <div class="adm-tp-stage" style="background:#3D2B24;border-color:#664B3D;">
                    <div class="adm-tp-title" style="color:#F3ECE4;">Espresso Atelier</div>
                    <div class="adm-tp-sub" style="color:#C7B6A8;">Considered knitwear &amp; structured wool tailoring</div>
                    <div class="adm-tp-actions">
                        <span class="adm-tp-btn" style="background:#B58A69;color:#241813;">Add Complete Look</span>
                        <span class="adm-tp-link" style="color:#B58A69;">Shuffle Pieces</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 2. GARMENT & ASSET MANAGEMENT -->
<div class="adm-panel" style="margin-bottom:1.5rem;">
    <div class="adm-panel-head">
        <div>
            <h2 class="adm-panel-title">Studio Garments &amp; Assets (<?= count($items) ?>)</h2>
            <p class="adm-panel-sub">Map published products to Style Studio slots, replace transparent cutouts, and configure positioning.</p>
        </div>
    </div>

    <?php if (empty($unmapped)): ?>
        <p style="font-size:0.86rem;color:var(--adm-muted);margin-bottom:1.25rem;">Every published product already has a Studio garment. <a href="/admin/products/create">Create a product</a> first to add another.</p>
    <?php else: ?>
        <details style="margin-bottom:1.5rem;border:1px solid var(--adm-border);padding:1rem;background:var(--adm-bg);">
            <summary style="cursor:pointer;font-weight:600;font-size:0.88rem;">+ Add a Published Product to Style Studio</summary>
            <form method="post" action="/admin/style-studio/item/store" enctype="multipart/form-data" style="margin-top:1rem;">
                <?= csrf_field() ?>
                <div class="adm-form-grid">
                    <div>
                        <label>Product</label>
                        <select name="product_id" class="adm-select" required>
                            <?php foreach ($unmapped as $p): ?>
                                <option value="<?= (int) $p['id'] ?>"><?= esc($p['name']) ?> (<?= esc($p['sku']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label>Transparent PNG or WebP (max 4 MB)</label>
                        <input type="file" name="asset" class="adm-input" accept="image/png,image/webp" required>
                    </div>
                </div>
                <?= view('admin/studio/item_fields', ['moods' => $moods], ['saveData' => false]) ?>
                <p style="margin-bottom:0;"><button type="submit" class="adm-btn adm-btn-primary">Add Garment</button></p>
            </form>
        </details>
    <?php endif; ?>

    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead>
                <tr>
                    <th>Asset</th>
                    <th>Product</th>
                    <th>Slot &amp; Audience</th>
                    <th>Format / Size</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $it): ?>
                    <tr>
                        <td><img src="<?= esc($it['webp_image_path'] ?: $it['transparent_image_path']) ?>" alt="" style="width:44px;height:54px;object-fit:contain;background:#EEECE5;padding:3px;border:1px solid var(--adm-border);"></td>
                        <td><strong><?= esc($it['product_name']) ?></strong><br><small style="color:var(--adm-muted);"><?= esc($it['lightness']) ?> · <?= esc($it['colour_family']) ?> · <?= esc($it['formality']) ?></small></td>
                        <td><span class="adm-badge adm-badge-gold"><?= esc(strtoupper($it['slot'])) ?></span><br><small style="color:var(--adm-muted);"><?= esc(ucfirst($it['audience'] ?? 'unisex')) ?></small></td>
                        <td><small><?= esc($it['asset_ext'] ?? '—') ?><br><?= esc($it['asset_dimensions'] ?? '—') ?></small></td>
                        <td><?= $it['is_active'] ? '<span class="adm-badge adm-badge-success">Active</span>' : '<span class="adm-badge">Disabled</span>' ?></td>
                        <td>
                            <div style="display:flex;flex-wrap:wrap;gap:0.4rem;align-items:center;">
                                <form method="post" action="/admin/style-studio/item/<?= (int) $it['id'] ?>/toggle" style="display:inline;">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="adm-btn adm-btn-sm"><?= $it['is_active'] ? 'Disable' : 'Enable' ?></button>
                                </form>
                                <form method="post" action="/admin/style-studio/item/<?= (int) $it['id'] ?>/delete" style="display:inline;" onsubmit="return confirm('Remove this garment from the Style Studio?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="adm-btn adm-btn-sm adm-btn-danger">Remove</button>
                                </form>
                            </div>
                            <details style="margin-top:0.5rem;">
                                <summary style="font-size:0.78rem;cursor:pointer;">Edit metadata &amp; replace asset</summary>
                                <form method="post" action="/admin/style-studio/item/<?= (int) $it['id'] ?>/update" enctype="multipart/form-data" class="adm-mapping" style="margin-top:0.6rem;">
                                    <?= csrf_field() ?>
                                    <div style="margin-bottom:0.65rem;">
                                        <label style="font-size:0.76rem;display:block;margin-bottom:0.2rem;">Replace Transparent Asset (optional PNG/WebP, max 4 MB)</label>
                                        <input type="file" name="asset" class="adm-input" accept="image/png,image/webp">
                                    </div>
                                    <?= view('admin/studio/item_fields', ['item' => $it, 'moods' => $moods, 'selected' => $itemMoods[(int) $it['id']] ?? []], ['saveData' => false]) ?>
                                    <p style="margin-bottom:0;"><button type="submit" class="adm-btn adm-btn-sm adm-btn-primary">Save Mapping</button></p>
                                </form>
                            </details>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- 3. MOOD MANAGEMENT & CURATED OUTFITS -->
<div class="adm-two-col" style="margin-bottom:1.5rem;">
    <div class="adm-panel">
        <div class="adm-panel-head">
            <div>
                <h2 class="adm-panel-title">Style Moods (<?= count($moods) ?>)</h2>
                <p class="adm-panel-sub">Manage shuffle moods and descriptions.</p>
            </div>
        </div>
        <form method="post" action="/admin/style-studio/mood/store" style="margin-bottom:1.25rem;padding-bottom:1rem;border-bottom:1px solid var(--adm-border);">
            <?= csrf_field() ?>
            <div class="adm-form-grid">
                <div><label>Mood Name</label><input type="text" name="name" class="adm-input" required placeholder="e.g. Evening Tailored"></div>
                <div><label>Slug</label><input type="text" name="slug" class="adm-input" placeholder="auto"></div>
                <div><label>Description</label><input type="text" name="description" class="adm-input" placeholder="Optional short note"></div>
                <div><label>Order</label><input type="number" name="sort_order" class="adm-input" value="10"></div>
            </div>
            <label style="display:inline-flex;align-items:center;gap:0.4rem;font-size:0.82rem;margin:0.5rem 0;">
                <input type="checkbox" name="is_active" value="1" checked> Active
            </label>
            <button type="submit" class="adm-btn adm-btn-sm adm-btn-primary" style="margin-left:0.75rem;">Add Mood</button>
        </form>

        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th>Mood</th><th>Order</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($moods as $m): ?>
                        <tr>
                            <td><strong><?= esc($m['name']) ?></strong><br><small style="color:var(--adm-muted);"><?= esc($m['description'] ?? '') ?></small></td>
                            <td><?= (int) $m['sort_order'] ?></td>
                            <td><?= $m['is_active'] ? '<span class="adm-badge adm-badge-success">Active</span>' : '<span class="adm-badge">Off</span>' ?></td>
                            <td>
                                <details>
                                    <summary style="font-size:0.78rem;cursor:pointer;">Edit</summary>
                                    <form method="post" action="/admin/style-studio/mood/<?= (int) $m['id'] ?>/update" style="margin-top:0.5rem;display:grid;gap:0.4rem;">
                                        <?= csrf_field() ?>
                                        <input type="text" name="name" class="adm-input" value="<?= esc($m['name']) ?>" required>
                                        <input type="text" name="slug" class="adm-input" value="<?= esc($m['slug']) ?>" required>
                                        <input type="text" name="description" class="adm-input" value="<?= esc($m['description'] ?? '') ?>">
                                        <input type="number" name="sort_order" class="adm-input" value="<?= (int) $m['sort_order'] ?>">
                                        <label style="font-size:0.78rem;"><input type="checkbox" name="is_active" value="1" <?= $m['is_active'] ? 'checked' : '' ?>> Active</label>
                                        <button type="submit" class="adm-btn adm-btn-sm adm-btn-primary">Save</button>
                                    </form>
                                </details>
                                <form method="post" action="/admin/style-studio/mood/<?= (int) $m['id'] ?>/delete" style="margin-top:0.3rem;" onsubmit="return confirm('Delete this mood?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="adm-btn adm-btn-sm adm-btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="adm-panel">
        <div class="adm-panel-head">
            <div>
                <h2 class="adm-panel-title">Curated Outfits (<?= count($curated) ?>)</h2>
                <p class="adm-panel-sub">Three-piece editorial combinations featured on the storefront.</p>
            </div>
        </div>

        <form method="post" action="/admin/style-studio/curated/store" style="margin-bottom:1.25rem;padding-bottom:1rem;border-bottom:1px solid var(--adm-border);">
            <?= csrf_field() ?>
            <div class="adm-form-grid">
                <div><label>Outfit Title</label><input type="text" name="title" class="adm-input" required placeholder="e.g. The Evening Edit"></div>
                <div><label>Description</label><input type="text" name="description" class="adm-input" placeholder="Short editorial note"></div>
                <div>
                    <label>Top</label>
                    <select name="top_item_id" class="adm-select" required>
                        <?php foreach ($tops as $t): ?><option value="<?= (int) $t['id'] ?>"><?= esc($t['product_name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Bottom</label>
                    <select name="bottom_item_id" class="adm-select" required>
                        <?php foreach ($bottoms as $b): ?><option value="<?= (int) $b['id'] ?>"><?= esc($b['product_name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Footwear</label>
                    <select name="footwear_item_id" class="adm-select" required>
                        <?php foreach ($footwear as $f): ?><option value="<?= (int) $f['id'] ?>"><?= esc($f['product_name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Mood</label>
                    <select name="mood_id" class="adm-select">
                        <option value="">Any mood</option>
                        <?php foreach ($moods as $m): ?><option value="<?= (int) $m['id'] ?>"><?= esc($m['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Preferred Theme</label>
                    <select name="theme_id" class="adm-select">
                        <option value="">Default theme</option>
                        <?php foreach ($themes as $th): ?><option value="<?= (int) $th['id'] ?>"><?= esc($th['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div><label>Order</label><input type="number" name="sort_order" class="adm-input" value="0"></div>
            </div>
            <div style="display:flex;gap:1rem;align-items:center;margin-top:0.5rem;">
                <label style="font-size:0.82rem;"><input type="checkbox" name="is_active" value="1" checked> Published</label>
                <label style="font-size:0.82rem;"><input type="checkbox" name="is_featured" value="1"> Featured</label>
                <button type="submit" class="adm-btn adm-btn-sm adm-btn-primary">Create Outfit</button>
            </div>
        </form>

        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th>Outfit</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($curated as $co): ?>
                        <tr>
                            <td>
                                <strong><?= esc($co['title']) ?></strong>
                                <?php if (! empty($co['is_featured'])): ?><span class="adm-badge adm-badge-gold">Featured</span><?php endif; ?>
                                <br><small style="color:var(--adm-muted);"><?= esc($co['description'] ?? '') ?></small>
                            </td>
                            <td><?= $co['is_active'] ? '<span class="adm-badge adm-badge-success">Published</span>' : '<span class="adm-badge">Draft</span>' ?></td>
                            <td>
                                <details>
                                    <summary style="font-size:0.78rem;cursor:pointer;">Edit</summary>
                                    <form method="post" action="/admin/style-studio/curated/<?= (int) $co['id'] ?>/update" style="margin-top:0.5rem;display:grid;gap:0.4rem;">
                                        <?= csrf_field() ?>
                                        <input type="text" name="title" class="adm-input" value="<?= esc($co['title']) ?>" required>
                                        <input type="text" name="description" class="adm-input" value="<?= esc($co['description'] ?? '') ?>">
                                        <select name="top_item_id" class="adm-select"><?php foreach ($tops as $t): ?><option value="<?= (int) $t['id'] ?>" <?= (int) $co['top_item_id'] === (int) $t['id'] ? 'selected' : '' ?>><?= esc($t['product_name']) ?></option><?php endforeach; ?></select>
                                        <select name="bottom_item_id" class="adm-select"><?php foreach ($bottoms as $b): ?><option value="<?= (int) $b['id'] ?>" <?= (int) $co['bottom_item_id'] === (int) $b['id'] ? 'selected' : '' ?>><?= esc($b['product_name']) ?></option><?php endforeach; ?></select>
                                        <select name="footwear_item_id" class="adm-select"><?php foreach ($footwear as $f): ?><option value="<?= (int) $f['id'] ?>" <?= (int) $co['footwear_item_id'] === (int) $f['id'] ? 'selected' : '' ?>><?= esc($f['product_name']) ?></option><?php endforeach; ?></select>
                                        <select name="mood_id" class="adm-select"><option value="">Any mood</option><?php foreach ($moods as $m): ?><option value="<?= (int) $m['id'] ?>" <?= (int) ($co['mood_id'] ?? 0) === (int) $m['id'] ? 'selected' : '' ?>><?= esc($m['name']) ?></option><?php endforeach; ?></select>
                                        <select name="theme_id" class="adm-select"><option value="">Default theme</option><?php foreach ($themes as $th): ?><option value="<?= (int) $th['id'] ?>" <?= (int) ($co['theme_id'] ?? 0) === (int) $th['id'] ? 'selected' : '' ?>><?= esc($th['name']) ?></option><?php endforeach; ?></select>
                                        <input type="number" name="sort_order" class="adm-input" value="<?= (int) $co['sort_order'] ?>">
                                        <label style="font-size:0.78rem;"><input type="checkbox" name="is_active" value="1" <?= $co['is_active'] ? 'checked' : '' ?>> Published</label>
                                        <label style="font-size:0.78rem;"><input type="checkbox" name="is_featured" value="1" <?= $co['is_featured'] ? 'checked' : '' ?>> Featured</label>
                                        <button type="submit" class="adm-btn adm-btn-sm adm-btn-primary">Save</button>
                                    </form>
                                </details>
                                <form method="post" action="/admin/style-studio/curated/<?= (int) $co['id'] ?>/delete" style="margin-top:0.3rem;" onsubmit="return confirm('Delete this curated outfit?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="adm-btn adm-btn-sm adm-btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- 4. ASSET LICENSING REGISTRY -->
<div class="adm-panel adm-table-wrap">
    <h2 class="adm-panel-title" style="margin-bottom:0.85rem;">Asset Licensing &amp; Transparency Registry (<?= count($licences) ?>)</h2>
    <table class="adm-table">
        <thead><tr><th>Asset</th><th>Source</th><th>Licence</th><th>Dimensions</th><th>State</th></tr></thead>
        <tbody>
            <?php foreach (array_slice($licences, 0, 12) as $lr): ?>
                <tr>
                    <td><?= esc($lr['asset_name']) ?></td>
                    <td><?= esc($lr['source_name']) ?></td>
                    <td><?= esc($lr['licence_type']) ?></td>
                    <td><?= esc($lr['dimensions']) ?></td>
                    <td><span class="adm-badge adm-badge-success"><?= esc($lr['processing_state']) ?></span></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
(function () {
    var form = document.getElementById('theme-editor-form');
    if (!form) return;
    var preview = document.getElementById('theme-live-preview');
    var heading = document.getElementById('theme-form-heading');
    var cancelBtn = document.getElementById('theme-cancel-btn');
    var resetBtn = document.getElementById('theme-reset-btn');
    var defaults = {
        name: 'Espresso Atelier', slug: '', contrast_mode: 'dark', sort_order: 10,
        bg_hex: '#30221D', surface_hex: '#3D2B24', text_primary_hex: '#F3ECE4',
        text_secondary_hex: '#C7B6A8', accent_hex: '#B58A69', border_hex: '#664B3D',
        button_bg_hex: '#B58A69', button_text_hex: '#241813', is_active: true, is_default: false
    };

    function val(id) { var el = document.getElementById(id); return el ? el.value : ''; }

    function updatePreview() {
        var bg = val('th-bg_hex'), sf = val('th-surface_hex'), tp = val('th-text_primary_hex'),
            ts = val('th-text_secondary_hex'), ac = val('th-accent_hex'), bd = val('th-border_hex'),
            bb = val('th-button_bg_hex'), bt = val('th-button_text_hex'), nm = val('th-name') || 'Theme Preview';
        preview.style.background = bg;
        preview.style.color = tp;
        preview.style.borderColor = bd;
        preview.querySelector('.adm-tp-top').style.borderColor = bd;
        preview.querySelector('.adm-tp-label').style.color = ac;
        var pill = preview.querySelector('.adm-tp-pill');
        pill.style.background = sf; pill.style.color = ts; pill.style.borderColor = bd;
        var st = preview.querySelector('.adm-tp-stage');
        st.style.background = sf; st.style.borderColor = bd;
        preview.querySelector('.adm-tp-title').textContent = nm;
        preview.querySelector('.adm-tp-title').style.color = tp;
        preview.querySelector('.adm-tp-sub').style.color = ts;
        var btn = preview.querySelector('.adm-tp-btn');
        btn.style.background = bb; btn.style.color = bt;
        preview.querySelector('.adm-tp-link').style.color = ac;
    }

    form.querySelectorAll('[data-color-picker]').forEach(function (picker) {
        var key = picker.getAttribute('data-color-picker');
        var text = document.getElementById('th-' + key);
        picker.addEventListener('input', function () { text.value = picker.value.toUpperCase(); updatePreview(); });
        text.addEventListener('input', function () {
            if (/^#[0-9A-Fa-f]{6}$/.test(text.value)) picker.value = text.value;
            updatePreview();
        });
    });
    document.getElementById('th-name').addEventListener('input', updatePreview);

    function loadTheme(data, isEdit) {
        form.action = isEdit ? ('/admin/style-studio/theme/' + data.id + '/update') : '/admin/style-studio/theme/store';
        heading.textContent = isEdit ? ('Edit Theme: ' + data.name) : 'Create New Theme';
        cancelBtn.style.display = isEdit ? 'inline-flex' : 'none';
        document.getElementById('th-name').value = data.name || '';
        document.getElementById('th-slug').value = data.slug || '';
        document.getElementById('th-mode').value = data.contrast_mode || 'dark';
        document.getElementById('th-sort').value = data.sort_order || 0;
        document.getElementById('th-active').checked = Number(data.is_active) === 1 || data.is_active === true;
        document.getElementById('th-default').checked = Number(data.is_default) === 1 || data.is_default === true;
        ['bg_hex','surface_hex','text_primary_hex','text_secondary_hex','accent_hex','border_hex','button_bg_hex','button_text_hex'].forEach(function (k) {
            var v = (data[k] || '#000000').toUpperCase();
            document.getElementById('th-' + k).value = v;
            var p = form.querySelector('[data-color-picker="' + k + '"]');
            if (p) p.value = v;
        });
        updatePreview();
        if (isEdit) form.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    document.querySelectorAll('[data-edit-theme]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            loadTheme(JSON.parse(btn.getAttribute('data-edit-theme')), true);
        });
    });
    cancelBtn.addEventListener('click', function () { loadTheme(defaults, false); });
    resetBtn.addEventListener('click', function () { loadTheme(defaults, false); });
    updatePreview();
})();
</script>

<?= $this->endSection() ?>
