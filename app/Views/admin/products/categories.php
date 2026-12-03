<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<h1 style="margin-top:0;font-size:1.35rem;">Categories</h1>
<div class="adm-card adm-table-wrap">
    <table class="adm-table">
        <thead><tr><th>Name</th><th>Slug</th><th>Studio Slot</th><th>Order</th><th>Status</th></tr></thead>
        <tbody>
            <?php foreach ($categories as $c): ?>
                <tr>
                    <td><strong><?= esc($c['name']) ?></strong></td>
                    <td><?= esc($c['slug']) ?></td>
                    <td><?= esc(strtoupper($c['studio_slot'])) ?></td>
                    <td><?= (int) $c['sort_order'] ?></td>
                    <td><?= $c['is_active'] ? '<span class="adm-badge adm-badge-success">Active</span>' : '<span class="adm-badge">Inactive</span>' ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?= $this->endSection() ?>
