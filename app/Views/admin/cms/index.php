<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<div class="adm-panel" style="margin-bottom:1.5rem;">
    <div class="adm-panel-head">
        <div>
            <h2 class="adm-panel-title">Campaigns &amp; Homepage Sections</h2>
            <p class="adm-panel-sub">Edit copy, replace desktop &amp; mobile campaign photography, adjust focal points, and toggle section visibility.</p>
        </div>
        <a href="/" target="_blank" class="adm-btn adm-btn-sm">Preview Storefront &#8599;</a>
    </div>

    <div style="display:grid;gap:1.25rem;">
        <?php foreach ($sections as $sec): ?>
            <form method="post" action="/admin/cms/section/<?= (int) $sec['id'] ?>" enctype="multipart/form-data" style="border:1px solid var(--adm-border);border-radius:3px;padding:1.25rem;background:var(--adm-bg);">
                <?= csrf_field() ?>
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.75rem;margin-bottom:1rem;padding-bottom:0.75rem;border-bottom:1px solid var(--adm-border);">
                    <div>
                        <strong style="text-transform:uppercase;letter-spacing:0.12em;color:var(--adm-espresso);"><?= esc(str_replace('_', ' ', $sec['section_key'])) ?></strong>
                        <small style="color:var(--adm-muted);margin-left:0.6rem;">Order: <?= (int) $sec['sort_order'] ?></small>
                    </div>
                    <label style="font-size:0.84rem;font-weight:600;"><input type="checkbox" name="is_active" value="1" <?= $sec['is_active'] ? 'checked' : '' ?>> Visible on Storefront</label>
                </div>

                <div class="adm-split-editor" style="border-top:0;padding-top:0;">
                    <div>
                        <div class="adm-form-grid">
                            <div><label>Eyebrow</label><input type="text" name="eyebrow" class="adm-input" value="<?= esc($sec['eyebrow'] ?? '') ?>"></div>
                            <div><label>Headline / Title</label><input type="text" name="title" class="adm-input" value="<?= esc($sec['title'] ?? '') ?>"></div>
                            <div><label>Primary CTA Text</label><input type="text" name="cta_primary_text" class="adm-input" value="<?= esc($sec['cta_primary_text'] ?? '') ?>"></div>
                            <div><label>Primary CTA URL</label><input type="text" name="cta_primary_url" class="adm-input" value="<?= esc($sec['cta_primary_url'] ?? '') ?>"></div>
                            <div><label>Secondary CTA Text</label><input type="text" name="cta_secondary_text" class="adm-input" value="<?= esc($sec['cta_secondary_text'] ?? '') ?>"></div>
                            <div><label>Secondary CTA URL</label><input type="text" name="cta_secondary_url" class="adm-input" value="<?= esc($sec['cta_secondary_url'] ?? '') ?>"></div>
                            <div><label>Image Alt Text</label><input type="text" name="image_alt" class="adm-input" value="<?= esc($sec['image_alt'] ?? '') ?>" placeholder="Descriptive alt text"></div>
                            <div><label>Focal Point (CSS object-position)</label><input type="text" name="image_position" class="adm-input" value="<?= esc($sec['image_position'] ?? '50% 25%') ?>" placeholder="50% 25%"></div>
                            <div><label>Sort Order</label><input type="number" name="sort_order" class="adm-input" value="<?= (int) $sec['sort_order'] ?>"></div>
                            <div><label>Subtitle</label><input type="text" name="subtitle" class="adm-input" value="<?= esc($sec['subtitle'] ?? '') ?>"></div>
                        </div>
                        <div style="margin-top:0.85rem;">
                            <label>Supporting Copy</label>
                            <textarea name="body_text" rows="2" class="adm-textarea"><?= esc($sec['body_text'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <div style="display:grid;gap:0.9rem;">
                        <?php if (! empty($sec['image_desktop']) || ! empty($sec['image_mobile'])): ?>
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.65rem;">
                                <div>
                                    <div style="font-size:0.72rem;font-weight:600;color:var(--adm-muted);margin-bottom:0.25rem;">Desktop Preview</div>
                                    <?php if (! empty($sec['image_desktop'])): ?>
                                        <img src="<?= esc($sec['image_desktop']) ?>" alt="" style="width:100%;height:110px;object-fit:cover;border-radius:3px;border:1px solid var(--adm-border);">
                                    <?php else: ?>
                                        <div style="height:110px;background:#EEECE5;display:grid;place-items:center;font-size:0.74rem;color:var(--adm-muted);">No image</div>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <div style="font-size:0.72rem;font-weight:600;color:var(--adm-muted);margin-bottom:0.25rem;">Mobile Preview</div>
                                    <?php if (! empty($sec['image_mobile'])): ?>
                                        <img src="<?= esc($sec['image_mobile']) ?>" alt="" style="width:100%;height:110px;object-fit:cover;border-radius:3px;border:1px solid var(--adm-border);">
                                    <?php else: ?>
                                        <div style="height:110px;background:#EEECE5;display:grid;place-items:center;font-size:0.74rem;color:var(--adm-muted);">Uses desktop</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div>
                            <label style="font-size:0.76rem;font-weight:600;display:block;margin-bottom:0.2rem;">Replace Desktop Image (JPG/PNG/WebP, max 5 MB)</label>
                            <input type="file" name="image_desktop_file" class="adm-input" accept="image/jpeg,image/png,image/webp">
                        </div>
                        <div>
                            <label style="font-size:0.76rem;font-weight:600;display:block;margin-bottom:0.2rem;">Replace Mobile Image (optional, max 5 MB)</label>
                            <input type="file" name="image_mobile_file" class="adm-input" accept="image/jpeg,image/png,image/webp">
                        </div>

                        <div>
                            <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">Save Section</button>
                        </div>
                    </div>
                </div>
            </form>
        <?php endforeach; ?>
    </div>
</div>

<!-- MARQUEE MANAGEMENT -->
<div class="adm-panel">
    <div class="adm-panel-head">
        <div>
            <h2 class="adm-panel-title">Editorial Marquee (<?= count($marquee) ?>)</h2>
            <p class="adm-panel-sub">Manage scrolling editorial statements beneath the homepage hero.</p>
        </div>
    </div>

    <form method="post" action="/admin/cms/marquee/store" style="display:flex;flex-wrap:wrap;gap:0.65rem;align-items:flex-end;margin-bottom:1.25rem;">
        <?= csrf_field() ?>
        <div style="flex:1;min-width:200px;"><label style="font-size:0.74rem;">Label</label><input type="text" name="label" class="adm-input" required placeholder="e.g. Considered Tailoring"></div>
        <div style="width:100px;"><label style="font-size:0.74rem;">Order</label><input type="number" name="sort_order" class="adm-input" value="10"></div>
        <label style="font-size:0.82rem;padding-bottom:0.5rem;"><input type="checkbox" name="is_active" value="1" checked> Active</label>
        <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">Add Marquee Item</button>
    </form>

    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead><tr><th>Label</th><th>Order</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($marquee as $mq): ?>
                    <tr>
                        <td>
                            <form method="post" action="/admin/cms/marquee/<?= (int) $mq['id'] ?>/update" style="display:flex;gap:0.5rem;align-items:center;">
                                <?= csrf_field() ?>
                                <input type="text" name="label" class="adm-input" value="<?= esc($mq['label']) ?>" required>
                                <input type="number" name="sort_order" class="adm-input" value="<?= (int) $mq['sort_order'] ?>" style="width:80px;">
                                <label style="font-size:0.78rem;white-space:nowrap;"><input type="checkbox" name="is_active" value="1" <?= $mq['is_active'] ? 'checked' : '' ?>> Active</label>
                                <button type="submit" class="adm-btn adm-btn-sm">Save</button>
                            </form>
                        </td>
                        <td><?= (int) $mq['sort_order'] ?></td>
                        <td><?= $mq['is_active'] ? '<span class="adm-badge adm-badge-success">Active</span>' : '<span class="adm-badge">Off</span>' ?></td>
                        <td>
                            <form method="post" action="/admin/cms/marquee/<?= (int) $mq['id'] ?>/delete" onsubmit="return confirm('Remove this marquee item?');">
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

<?= $this->endSection() ?>
