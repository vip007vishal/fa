<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<h1 style="margin-top:0;font-size:1.35rem;">Store Settings &amp; Audit Logs</h1>

<form method="post" action="/admin/settings/save" class="adm-card" style="margin-bottom:2rem;">
    <?= csrf_field() ?>
    <div class="adm-form-grid">
        <?php foreach ($settings as $st): ?>
            <div>
                <label><?= esc($st['setting_key']) ?></label>
                <input type="text" name="settings[<?= esc($st['setting_key']) ?>]" class="adm-input" value="<?= esc($st['setting_value']) ?>">
            </div>
        <?php endforeach; ?>
    </div>
    <button type="submit" class="adm-btn adm-btn-primary" style="margin-top:1.25rem;">Save Settings</button>
</form>

<div class="adm-card adm-table-wrap">
    <h2 style="margin-top:0;font-size:1.1rem;">Recent Admin Activity Logs</h2>
    <table class="adm-table">
        <thead><tr><th>Action</th><th>Entity</th><th>IP Address</th><th>Timestamp</th></tr></thead>
        <tbody>
            <?php foreach ($logs as $lg): ?>
                <tr>
                    <td><?= esc($lg['action']) ?></td>
                    <td><?= esc($lg['entity_type']) ?> #<?= (int) $lg['entity_id'] ?></td>
                    <td><?= esc($lg['ip_address']) ?></td>
                    <td><?= esc($lg['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?= $this->endSection() ?>
