<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<h1 style="margin-top:0;font-size:1.35rem;">Homepage Content Management (CMS)</h1>

<div style="display:grid;gap:1.5rem;">
    <?php foreach ($sections as $sec): ?>
        <form method="post" action="/admin/cms/section/<?= (int) $sec['id'] ?>" class="adm-card">
            <?= csrf_field() ?>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;">
                <strong style="text-transform:uppercase;letter-spacing:0.12em;color:var(--adm-gold-dark);"><?= esc($sec['section_key']) ?></strong>
                <label><input type="checkbox" name="is_active" value="1" <?= $sec['is_active'] ? 'checked' : '' ?>> Active</label>
            </div>
            <div class="adm-form-grid">
                <div><label>Eyebrow</label><input type="text" name="eyebrow" class="adm-input" value="<?= esc($sec['eyebrow'] ?? '') ?>"></div>
                <div><label>Title / Headline</label><input type="text" name="title" class="adm-input" value="<?= esc($sec['title'] ?? '') ?>"></div>
                <div><label>CTA Primary Text</label><input type="text" name="cta_primary_text" class="adm-input" value="<?= esc($sec['cta_primary_text'] ?? '') ?>"></div>
                <div><label>CTA Primary URL</label><input type="text" name="cta_primary_url" class="adm-input" value="<?= esc($sec['cta_primary_url'] ?? '') ?>"></div>
            </div>
            <div style="margin-top:0.85rem;">
                <label>Body Text</label>
                <textarea name="body_text" rows="2" class="adm-textarea"><?= esc($sec['body_text'] ?? '') ?></textarea>
            </div>
            <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm" style="margin-top:1rem;">Save Section</button>
        </form>
    <?php endforeach; ?>
</div>

<?= $this->endSection() ?>
