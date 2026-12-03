<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<h1 style="margin-top:0;font-size:1.35rem;">Customers (<?= count($customers) ?>)</h1>
<div class="adm-card adm-table-wrap">
    <table class="adm-table">
        <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Orders</th><th>Status</th><th>Joined</th></tr></thead>
        <tbody>
            <?php foreach ($customers as $c): ?>
                <tr>
                    <td><strong><?= esc($c['name']) ?></strong></td>
                    <td><?= esc($c['email']) ?></td>
                    <td><?= esc($c['phone']) ?></td>
                    <td><?= (int) $c['orders_count'] ?></td>
                    <td><span class="adm-badge adm-badge-success"><?= esc($c['status']) ?></span></td>
                    <td><?= esc(date('d M Y', strtotime($c['created_at']))) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?= $this->endSection() ?>
