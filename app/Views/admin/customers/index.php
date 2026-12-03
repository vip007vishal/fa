<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<div class="adm-panel adm-table-wrap">
    <div class="adm-panel-head">
        <div>
            <h2 class="adm-panel-title">Customers (<?= count($customers) ?>)</h2>
            <p class="adm-panel-sub">Search client accounts, inspect order &amp; wishlist activity, or activate/deactivate accounts.</p>
        </div>
        <form method="get" action="/admin/customers" style="display:flex;gap:0.5rem;">
            <input type="search" name="q" class="adm-input" placeholder="Search name, email or phone" value="<?= esc($searchQuery ?? '') ?>" style="min-width:220px;">
            <button type="submit" class="adm-btn adm-btn-sm">Search</button>
            <?php if (! empty($searchQuery)): ?><a href="/admin/customers" class="adm-btn adm-btn-sm">Reset</a><?php endif; ?>
        </form>
    </div>

    <table class="adm-table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Email &amp; Phone</th>
                <th>Orders</th>
                <th>Wishlist</th>
                <th>Status</th>
                <th>Joined</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($customers)): ?>
                <tr><td colspan="7" class="adm-empty">No customer accounts matched your search.</td></tr>
            <?php else: ?>
                <?php foreach ($customers as $c): ?>
                    <tr>
                        <td><strong><?= esc($c['name']) ?></strong></td>
                        <td><?= esc($c['email']) ?><br><small><?= esc($c['phone'] ?? '—') ?></small></td>
                        <td><?= (int) $c['orders_count'] ?></td>
                        <td><?= (int) ($c['wishlist_count'] ?? 0) ?></td>
                        <td>
                            <span class="adm-badge <?= $c['status'] === 'active' ? 'adm-badge-success' : 'adm-badge-danger' ?>">
                                <?= esc(ucfirst($c['status'])) ?>
                            </span>
                        </td>
                        <td><?= esc(date('d M Y', strtotime($c['created_at']))) ?></td>
                        <td>
                            <div style="display:flex;gap:0.4rem;">
                                <a href="/admin/customers/<?= (int) $c['id'] ?>" class="adm-btn adm-btn-sm">Profile</a>
                                <form method="post" action="/admin/customers/<?= (int) $c['id'] ?>/toggle" style="display:inline;" onsubmit="return confirm('Change account status for <?= esc($c['name'], 'js') ?>?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="adm-btn adm-btn-sm"><?= $c['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?= $this->endSection() ?>
