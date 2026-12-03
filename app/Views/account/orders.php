<?= $this->extend('account/shell') ?>
<?= $this->section('account') ?>

<header class="page-head"><h1 class="display">My orders</h1></header>

<?php if (! $orders): ?>
    <div class="blank"><p>No orders yet.</p><a href="/shop" class="fox-btn">Browse the shop</a></div>
<?php else: ?>
    <?= view('account/order_rows', ['orders' => $orders], ['saveData' => false]) ?>
<?php endif; ?>

<?= $this->endSection() ?>
