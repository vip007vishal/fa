<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<?php
$s = static fn (string $k, string $def = ''): string => (string) ($settings[$k] ?? $def);
?>

<div class="adm-panel" style="margin-bottom:1.25rem;">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.75rem;">
        <div>
            <h2 class="adm-panel-title">Control Centre &amp; Appearance</h2>
            <p class="adm-panel-sub">Organised store configuration, visual appearance customisation, shipping zones, and audit logs.</p>
        </div>
        <div style="display:flex;align-items:center;gap:0.65rem;">
            <span id="settings-dirty-badge" class="adm-badge adm-badge-gold" style="display:none;">Unsaved changes</span>
            <input type="search" id="settings-search" class="adm-input" placeholder="Search settings…" style="width:220px;">
        </div>
    </div>
</div>

<div class="adm-settings-shell">
    <nav class="adm-settings-nav" aria-label="Settings sections">
        <a href="#general" class="is-active">1. General &amp; Brand</a>
        <a href="#appearance">2. Appearance &amp; Palette</a>
        <a href="#studio">3. Style Studio</a>
        <a href="#shipping">4. Shipping Zones</a>
        <a href="#system">5. System &amp; Storefront</a>
        <a href="#logs">6. Activity Logs</a>
        <div style="border-top:1px solid var(--adm-border);margin:0.5rem 0;padding-top:0.5rem;">
            <a href="/admin/cms">Homepage &amp; Campaigns &rarr;</a>
            <a href="/admin/coupons">Offers &amp; Marketing &rarr;</a>
        </div>
    </nav>

    <div style="display:grid;gap:1.5rem;">
        <form id="global-settings-form" method="post" action="/admin/settings/save">
            <?= csrf_field() ?>

            <!-- 1. GENERAL -->
            <section id="general" class="adm-panel settings-group" style="margin-bottom:1.5rem;">
                <div class="adm-panel-head">
                    <div>
                        <h3 class="adm-panel-title">General Store Information</h3>
                        <p class="adm-panel-sub">Displayed in storefront metadata, footer, and order confirmations.</p>
                    </div>
                </div>
                <div class="adm-form-grid">
                    <div class="setting-item" data-setting-label="store name"><label>Store Name</label><input type="text" name="settings[store_name]" class="adm-input" value="<?= esc($s('store_name', 'FOX APPARELS')) ?>"></div>
                    <div class="setting-item" data-setting-label="contact email"><label>Contact Email</label><input type="email" name="settings[contact_email]" class="adm-input" value="<?= esc($s('contact_email', 'concierge@foxapparels.com')) ?>"></div>
                    <div class="setting-item" data-setting-label="contact phone"><label>Contact Phone</label><input type="text" name="settings[contact_phone]" class="adm-input" value="<?= esc($s('contact_phone', '+91 22 4000 8899')) ?>"></div>
                    <div class="setting-item" data-setting-label="store address"><label>Atelier Address</label><input type="text" name="settings[store_address]" class="adm-input" value="<?= esc($s('store_address')) ?>"></div>
                    <div class="setting-item" data-setting-label="store tagline description" style="grid-column:1/-1;"><label>Store Tagline / Description</label><textarea name="settings[store_tagline]" rows="2" class="adm-textarea"><?= esc($s('store_tagline')) ?></textarea></div>
                    <div class="setting-item" data-setting-label="instagram social"><label>Instagram URL</label><input type="url" name="settings[social_instagram]" class="adm-input" value="<?= esc($s('social_instagram')) ?>"></div>
                    <div class="setting-item" data-setting-label="pinterest social"><label>Pinterest URL</label><input type="url" name="settings[social_pinterest]" class="adm-input" value="<?= esc($s('social_pinterest')) ?>"></div>
                </div>
            </section>

            <!-- 2. APPEARANCE CUSTOMISATION -->
            <section id="appearance" class="adm-panel settings-group" style="margin-bottom:1.5rem;">
                <div class="adm-panel-head">
                    <div>
                        <h3 class="adm-panel-title">Appearance &amp; Luxury Palette</h3>
                        <p class="adm-panel-sub">Controlled design tokens applied to the live storefront. Defaults preserve the ivory &amp; espresso identity.</p>
                    </div>
                    <button type="submit" name="reset_appearance" value="1" class="adm-btn adm-btn-sm" onclick="return confirm('Restore default luxury ivory & espresso appearance tokens?');">Restore Defaults</button>
                </div>

                <div class="adm-split-editor" style="border-top:0;padding-top:0;">
                    <div>
                        <div class="adm-color-grid">
                            <?php
                            $appColors = [
                                'brand_primary_hex'   => ['Primary Ink', '#171715'],
                                'brand_secondary_hex' => ['Secondary Espresso', '#30221D'],
                                'brand_accent_hex'    => ['Brand Accent (Gold)', '#C3AE7D'],
                                'page_bg_hex'         => ['Page Background', '#F5F2EA'],
                                'header_bg_hex'       => ['Header Surface', '#FAF9F5'],
                                'btn_bg_hex'          => ['Button Background', '#171715'],
                                'btn_text_hex'        => ['Button Text', '#F5F2EA'],
                                'border_hex'          => ['Hairline Border', '#DCDAD1'],
                            ];
                            foreach ($appColors as $k => [$lbl, $def]): $val = $s($k, $def); ?>
                                <div class="adm-color-field setting-item" data-setting-label="<?= esc(strtolower($lbl)) ?>">
                                    <label for="app-<?= $k ?>"><?= $lbl ?></label>
                                    <div class="adm-color-pair">
                                        <input type="color" value="<?= esc($val, 'attr') ?>" data-app-picker="<?= $k ?>">
                                        <input type="text" name="settings[<?= $k ?>]" id="app-<?= $k ?>" value="<?= esc($val) ?>" pattern="^#[0-9A-Fa-f]{6}$" maxlength="7" class="adm-input">
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="adm-form-grid" style="margin-top:1rem;">
                            <div class="setting-item" data-setting-label="heading font typography">
                                <label>Heading Font</label>
                                <select name="settings[heading_font]" id="app-heading-font" class="adm-select">
                                    <option value="Cormorant Garamond" <?= $s('heading_font', 'Cormorant Garamond') === 'Cormorant Garamond' ? 'selected' : '' ?>>Cormorant Garamond (Default)</option>
                                    <option value="Playfair Display" <?= $s('heading_font') === 'Playfair Display' ? 'selected' : '' ?>>Playfair Display</option>
                                </select>
                            </div>
                            <div class="setting-item" data-setting-label="body font typography">
                                <label>Body Font</label>
                                <select name="settings[body_font]" id="app-body-font" class="adm-select">
                                    <option value="Manrope" <?= $s('body_font', 'Manrope') === 'Manrope' ? 'selected' : '' ?>>Manrope (Default)</option>
                                    <option value="Inter" <?= $s('body_font') === 'Inter' ? 'selected' : '' ?>>Inter</option>
                                </select>
                            </div>
                            <div class="setting-item" data-setting-label="button style">
                                <label>Button Style</label>
                                <select name="settings[button_style]" class="adm-select">
                                    <option value="sharp" <?= $s('button_style', 'sharp') === 'sharp' ? 'selected' : '' ?>>Architectural Sharp (2px)</option>
                                    <option value="rounded" <?= $s('button_style') === 'rounded' ? 'selected' : '' ?>>Soft Pill (99px)</option>
                                </select>
                            </div>
                            <div class="setting-item" data-setting-label="card style product presentation">
                                <label>Product Card Treatment</label>
                                <select name="settings[card_style]" class="adm-select">
                                    <option value="editorial" <?= $s('card_style', 'editorial') === 'editorial' ? 'selected' : '' ?>>Editorial Frame</option>
                                    <option value="minimal" <?= $s('card_style') === 'minimal' ? 'selected' : '' ?>>Minimal Borderless</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div>
                        <div class="adm-kpi-label" style="margin-bottom:0.5rem;">Storefront Appearance Preview</div>
                        <div id="app-live-preview" class="adm-theme-preview" style="background:<?= esc($s('page_bg_hex', '#F5F2EA'), 'attr') ?>;color:<?= esc($s('brand_primary_hex', '#171715'), 'attr') ?>;border-color:<?= esc($s('border_hex', '#DCDAD1'), 'attr') ?>;">
                            <div class="adm-tp-top" style="border-color:<?= esc($s('border_hex', '#DCDAD1'), 'attr') ?>;">
                                <span class="adm-tp-label" style="color:<?= esc($s('brand_secondary_hex', '#30221D'), 'attr') ?>;">FOX APPARELS</span>
                                <span class="adm-tp-pill" style="background:<?= esc($s('header_bg_hex', '#FAF9F5'), 'attr') ?>;color:<?= esc($s('brand_primary_hex', '#171715'), 'attr') ?>;border-color:<?= esc($s('border_hex', '#DCDAD1'), 'attr') ?>;">Floating Nav</span>
                            </div>
                            <div class="adm-tp-stage" style="background:<?= esc($s('header_bg_hex', '#FAF9F5'), 'attr') ?>;border-color:<?= esc($s('border_hex', '#DCDAD1'), 'attr') ?>;">
                                <div class="adm-tp-title" style="color:<?= esc($s('brand_primary_hex', '#171715'), 'attr') ?>;">Considered Tailoring</div>
                                <div class="adm-tp-sub" style="color:<?= esc($s('brand_secondary_hex', '#30221D'), 'attr') ?>;">Warm ivory &amp; espresso atelier palette</div>
                                <div class="adm-tp-actions">
                                    <span class="adm-tp-btn" style="background:<?= esc($s('btn_bg_hex', '#171715'), 'attr') ?>;color:<?= esc($s('btn_text_hex', '#F5F2EA'), 'attr') ?>;">Explore Collection</span>
                                    <span class="adm-tp-link" style="color:<?= esc($s('brand_accent_hex', '#C3AE7D'), 'attr') ?>;">Style Studio</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 3. STYLE STUDIO & SYSTEM -->
            <section id="studio" class="adm-panel settings-group" style="margin-bottom:1.5rem;">
                <div class="adm-panel-head">
                    <div>
                        <h3 class="adm-panel-title">Style Studio Defaults</h3>
                        <p class="adm-panel-sub">Configure default audience filter when visitors open the Style Studio.</p>
                    </div>
                    <a href="/admin/style-studio" class="adm-btn adm-btn-sm">Manage Themes &amp; Garments &rarr;</a>
                </div>
                <div class="adm-form-grid">
                    <div class="setting-item" data-setting-label="studio default audience">
                        <label>Default Audience</label>
                        <select name="settings[studio_default_audience]" class="adm-select">
                            <?php foreach (['all' => 'All', 'women' => 'Women', 'men' => 'Men', 'unisex' => 'Unisex'] as $av => $al): ?>
                                <option value="<?= $av ?>" <?= $s('studio_default_audience', 'all') === $av ? 'selected' : '' ?>><?= $al ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </section>

            <section id="system" class="adm-panel settings-group" style="margin-bottom:1.5rem;">
                <div class="adm-panel-head">
                    <div>
                        <h3 class="adm-panel-title">System &amp; Storefront Status</h3>
                        <p class="adm-panel-sub">Operational storefront visibility controls.</p>
                    </div>
                </div>
                <div class="adm-form-grid">
                    <div class="setting-item" data-setting-label="maintenance mode storefront status">
                        <label>Storefront Maintenance Mode</label>
                        <select name="settings[storefront_maintenance]" class="adm-select">
                            <option value="0" <?= $s('storefront_maintenance', '0') === '0' ? 'selected' : '' ?>>Live (Public Storefront Active)</option>
                            <option value="1" <?= $s('storefront_maintenance') === '1' ? 'selected' : '' ?>>Maintenance Banner Active</option>
                        </select>
                    </div>
                </div>
            </section>

            <div class="adm-savebar">
                <button type="submit" class="adm-btn adm-btn-primary">Save All Settings</button>
                <a href="/admin/settings" class="adm-btn">Cancel</a>
            </div>
        </form>

        <!-- 4. SHIPPING ZONES -->
        <section id="shipping" class="adm-panel settings-group">
            <div class="adm-panel-head">
                <div>
                    <h3 class="adm-panel-title">Shipping Zones</h3>
                    <p class="adm-panel-sub">Configure flat shipping rates, complimentary thresholds, and delivery estimates.</p>
                </div>
            </div>
            <div style="display:grid;gap:1rem;">
                <?php foreach ($zones as $z): ?>
                    <form method="post" action="/admin/settings/shipping/<?= (int) $z['id'] ?>" class="adm-form-grid is-three" style="border:1px solid var(--adm-border);padding:1rem;border-radius:3px;align-items:end;">
                        <?= csrf_field() ?>
                        <div><label>Zone Name</label><input type="text" name="name" class="adm-input" value="<?= esc($z['name']) ?>" required></div>
                        <div><label>Flat Rate (₹)</label><input type="number" step="0.01" min="0" name="flat_rate" class="adm-input" value="<?= esc($z['flat_rate']) ?>" required></div>
                        <div><label>Free Shipping Above (₹)</label><input type="number" step="0.01" min="0" name="free_shipping_threshold" class="adm-input" value="<?= esc($z['free_shipping_threshold']) ?>" required></div>
                        <div><label>Estimated Delivery</label><input type="text" name="estimated_days" class="adm-input" value="<?= esc($z['estimated_days']) ?>"></div>
                        <div><label style="font-size:0.84rem;"><input type="checkbox" name="is_active" value="1" <?= $z['is_active'] ? 'checked' : '' ?>> Active Zone</label></div>
                        <div><button type="submit" class="adm-btn adm-btn-sm adm-btn-primary">Save Zone</button></div>
                    </form>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- 6. ACTIVITY LOGS -->
        <section id="logs" class="adm-panel adm-table-wrap">
            <div class="adm-panel-head">
                <div>
                    <h3 class="adm-panel-title">Admin Activity Logs</h3>
                    <p class="adm-panel-sub">Audited administrative actions (last 50 records).</p>
                </div>
                <form method="get" action="/admin/settings#logs" style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                    <input type="search" name="log_action" class="adm-input" placeholder="Filter action…" value="<?= esc($logAction ?? '') ?>" style="width:170px;">
                    <select name="log_entity" class="adm-select" style="width:160px;">
                        <option value="">All entities</option>
                        <?php foreach (['product', 'category', 'style_studio_theme', 'style_studio_item', 'homepage_section', 'coupon', 'order', 'user', 'site_settings'] as $ent): ?>
                            <option value="<?= $ent ?>" <?= ($logEntity ?? '') === $ent ? 'selected' : '' ?>><?= $ent ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="adm-btn adm-btn-sm">Filter</button>
                </form>
            </div>
            <table class="adm-table">
                <thead><tr><th>Administrator</th><th>Action</th><th>Entity</th><th>Details</th><th>IP</th><th>Timestamp</th></tr></thead>
                <tbody>
                    <?php foreach ($logs as $lg): ?>
                        <tr>
                            <td><?= esc($lg['admin_name'] ?? 'System') ?></td>
                            <td><code><?= esc($lg['action']) ?></code></td>
                            <td><?= esc($lg['entity_type'] ?? '—') ?><?= $lg['entity_id'] ? ' #' . (int) $lg['entity_id'] : '' ?></td>
                            <td><small><?= esc($lg['details'] ?? '') ?></small></td>
                            <td><small><?= esc($lg['ip_address'] ?? '') ?></small></td>
                            <td><small><?= esc($lg['created_at']) ?></small></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </div>
</div>

<script>
(function () {
    var form = document.getElementById('global-settings-form');
    var dirtyBadge = document.getElementById('settings-dirty-badge');
    var search = document.getElementById('settings-search');
    var preview = document.getElementById('app-live-preview');

    if (form && dirtyBadge) {
        form.addEventListener('input', function () { dirtyBadge.style.display = 'inline-block'; });
        form.addEventListener('change', function () { dirtyBadge.style.display = 'inline-block'; });
    }

    if (search) {
        search.addEventListener('input', function () {
            var q = search.value.trim().toLowerCase();
            document.querySelectorAll('.setting-item').forEach(function (el) {
                var lbl = el.getAttribute('data-setting-label') || el.textContent.toLowerCase();
                el.style.display = (!q || lbl.indexOf(q) !== -1) ? '' : 'none';
            });
        });
    }

    function updateAppPreview() {
        if (!preview) return;
        var g = function (k) { var el = document.getElementById('app-' + k); return el ? el.value : ''; };
        preview.style.background = g('page_bg_hex');
        preview.style.color = g('brand_primary_hex');
        preview.style.borderColor = g('border_hex');
        preview.querySelector('.adm-tp-top').style.borderColor = g('border_hex');
        preview.querySelector('.adm-tp-label').style.color = g('brand_secondary_hex');
        var pill = preview.querySelector('.adm-tp-pill');
        pill.style.background = g('header_bg_hex'); pill.style.color = g('brand_primary_hex'); pill.style.borderColor = g('border_hex');
        var stage = preview.querySelector('.adm-tp-stage');
        stage.style.background = g('header_bg_hex'); stage.style.borderColor = g('border_hex');
        preview.querySelector('.adm-tp-title').style.color = g('brand_primary_hex');
        preview.querySelector('.adm-tp-sub').style.color = g('brand_secondary_hex');
        var btn = preview.querySelector('.adm-tp-btn');
        btn.style.background = g('btn_bg_hex'); btn.style.color = g('btn_text_hex');
        preview.querySelector('.adm-tp-link').style.color = g('brand_accent_hex');
    }

    document.querySelectorAll('[data-app-picker]').forEach(function (picker) {
        var key = picker.getAttribute('data-app-picker');
        var text = document.getElementById('app-' + key);
        picker.addEventListener('input', function () { text.value = picker.value.toUpperCase(); updateAppPreview(); });
        text.addEventListener('input', function () {
            if (/^#[0-9A-Fa-f]{6}$/.test(text.value)) picker.value = text.value;
            updateAppPreview();
        });
    });
})();
</script>

<?= $this->endSection() ?>
