<?= $this->extend('account/shell') ?>
<?= $this->section('account') ?>

<?php $done = count(array_filter($completion, static fn ($step) => $step[1])); ?>
<header class="page-head">
    <h1 class="display">Hello, <?= esc(strtok(trim($user['name']), ' ')) ?></h1>
    <p>Your orders, saved looks and details in one place.</p>
</header>

<?php if ($done < count($completion)): ?>
    <div class="acc-block">
        <h2 class="sub">Complete your profile <small class="muted"><?= $done ?> of <?= count($completion) ?></small></h2>
        <div class="acc-meter" role="img" aria-label="<?= $done ?> of <?= count($completion) ?> details added"><i style="width:<?= (int) round($done / count($completion) * 100) ?>%"></i></div>
        <ul class="acc-steps">
            <?php foreach ($completion as [$label, $isDone, $href]): ?>
                <li class="<?= $isDone ? 'is-done' : '' ?>"><?= $isDone ? $label : '<a href="' . $href . '">Add ' . lcfirst($label) . '</a>' ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<section class="acc-block">
    <header><h2 class="sub">Recent orders</h2><?php if ($orderCount): ?><a href="/account/orders">All <?= $orderCount ?> orders</a><?php endif; ?></header>
    <?php if (! $orders): ?>
        <div class="acc-empty"><p>No orders yet.</p><a href="/shop" class="fox-btn">Browse the shop</a></div>
    <?php else: ?>
        <?= view('account/order_rows', ['orders' => $orders], ['saveData' => false]) ?>
    <?php endif; ?>
</section>

<section class="acc-block">
    <header><h2 class="sub">Saved looks</h2><?php if ($lookCount): ?><a href="/account/looks">All <?= $lookCount ?> looks</a><?php endif; ?></header>
    <?php if (! $looks): ?>
        <div class="acc-empty"><p>No saved looks yet.</p><a href="/style-studio" class="fox-btn">Open the Style Studio</a></div>
    <?php else: ?>
        <?= view('account/look_cards', ['looks' => $looks], ['saveData' => false]) ?>
    <?php endif; ?>
</section>

<section class="acc-block">
    <header><h2 class="sub">Default address</h2><?php if ($addressCount): ?><a href="/account/addresses">Manage <?= $addressCount ?> saved</a><?php endif; ?></header>
    <?php if (! $defaultAddress): ?>
        <div class="acc-empty"><p>No saved address yet.</p><a href="/account/addresses#address-form" class="fox-btn">Add an address</a></div>
    <?php else: ?>
        <p><strong><?= esc($defaultAddress['full_name']) ?></strong> &middot; <?= esc($defaultAddress['label']) ?><br>
            <?= esc(implode(', ', array_filter([$defaultAddress['address_line1'], $defaultAddress['address_line2'], $defaultAddress['city'], $defaultAddress['state']]))) ?> <?= esc($defaultAddress['pin_code']) ?></p>
    <?php endif; ?>
</section>

<section class="acc-block">
    <header><h2 class="sub">Wishlist</h2><a href="/wishlist">Open wishlist</a></header>
    <p class="muted"><?= $wishlistCount ? $wishlistCount . ($wishlistCount === 1 ? ' piece saved.' : ' pieces saved.') : 'Nothing saved yet.' ?></p>
</section>

<?= $this->endSection() ?>
