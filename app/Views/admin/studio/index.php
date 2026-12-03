<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<h1 style="margin-top:0;font-size:1.35rem;">FOX Style Studio Management</h1>

<div class="adm-kpi-grid">
    <div class="adm-card"><div class="adm-kpi-label">Active Tops</div><div class="adm-kpi-value"><?= (int) $counts['top'] ?></div></div>
    <div class="adm-card"><div class="adm-kpi-label">Active Bottoms</div><div class="adm-kpi-value"><?= (int) $counts['bottom'] ?></div></div>
    <div class="adm-card"><div class="adm-kpi-label">Active Footwear</div><div class="adm-kpi-value"><?= (int) $counts['footwear'] ?></div></div>
    <div class="adm-card"><div class="adm-kpi-label">Active Luxury Themes</div><div class="adm-kpi-value"><?= (int) $counts['themes'] ?></div></div>
</div>

<div class="adm-card adm-table-wrap" style="margin-bottom:2rem;">
    <h2 style="margin-top:0;font-size:1.1rem;">Luxury Studio Backdrop Themes</h2>
    <table class="adm-table">
        <thead><tr><th>Swatch</th><th>Theme Name</th><th>Background</th><th>Mode</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
            <?php foreach ($themes as $th): ?>
                <tr>
                    <td><span style="display:inline-block;width:24px;height:24px;border-radius:50%;background:<?= esc($th['bg_hex'], 'attr') ?>;border:1px solid #ccc;"></span></td>
                    <td><strong><?= esc($th['name']) ?></strong></td>
                    <td><code><?= esc($th['bg_hex']) ?></code></td>
                    <td><?= esc(ucfirst($th['contrast_mode'])) ?></td>
                    <td><?= $th['is_active'] ? '<span class="adm-badge adm-badge-success">Active</span>' : '<span class="adm-badge">Disabled</span>' ?></td>
                    <td>
                        <form method="post" action="/admin/style-studio/theme/<?= (int) $th['id'] ?>/toggle">
                            <?= csrf_field() ?>
                            <button type="submit" class="adm-btn adm-btn-sm"><?= $th['is_active'] ? 'Disable' : 'Enable' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="adm-card adm-table-wrap" style="margin-bottom:2rem;">
    <h2 style="margin-top:0;font-size:1.1rem;">Studio Garment Cutouts (<?= count($items) ?>)</h2>
    <table class="adm-table">
        <thead><tr><th>Cutout</th><th>Product</th><th>Slot</th><th>Lightness</th><th>Formality</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
            <?php foreach ($items as $it): ?>
                <tr>
                    <td><img src="<?= esc($it['transparent_image_path']) ?>" alt="" style="width:40px;height:50px;object-fit:contain;background:#24221E;"></td>
                    <td><strong><?= esc($it['product_name']) ?></strong></td>
                    <td><span class="adm-badge adm-badge-gold"><?= esc(strtoupper($it['slot'])) ?></span></td>
                    <td><?= esc($it['lightness']) ?> (<?= esc($it['colour_family']) ?>)</td>
                    <td><?= esc($it['formality']) ?></td>
                    <td><?= $it['is_active'] ? '<span class="adm-badge adm-badge-success">Active</span>' : '<span class="adm-badge">Disabled</span>' ?></td>
                    <td>
                        <form method="post" action="/admin/style-studio/item/<?= (int) $it['id'] ?>/toggle">
                            <?= csrf_field() ?>
                            <button type="submit" class="adm-btn adm-btn-sm"><?= $it['is_active'] ? 'Disable' : 'Enable' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="adm-card adm-table-wrap">
    <h2 style="margin-top:0;font-size:1.1rem;">Asset Licensing &amp; Transparency Registry (<?= count($licences) ?>)</h2>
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

<?= $this->endSection() ?>
