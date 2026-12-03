<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>
<section class="page">
    <div class="container">
        <header class="page-head">
            <h1 class="display">Hello, <?= esc($customerUser['name'] ?? '') ?></h1>
            <p><a href="/account/orders">All orders</a> &middot; <a href="/wishlist">Wishlist</a> &middot; <a href="/account/logout">Sign out</a></p>
        </header>

        <div class="split">
            <div>
                <h2 class="sub">Recent orders</h2>
                <?php if (empty($orders)): ?>
                    <p class="muted">No orders yet.</p>
                <?php else: ?>
                    <ul class="rows">
                        <?php foreach ($orders as $o): ?>
                            <li><a href="/account/orders/<?= esc($o['order_reference']) ?>">
                                <span><?= esc($o['order_reference']) ?><small><?= esc(date('d M Y', strtotime($o['created_at']))) ?> &middot; <?= esc(ucwords(str_replace('_', ' ', $o['status']))) ?></small></span>
                                <strong><?= fox_price($o['total_amount']) ?></strong>
                            </a></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <h2 class="sub is-spaced">Saved looks</h2>
                <?php if (empty($looks)): ?>
                    <p class="muted">Looks you save in the <a href="/shop#fox-style-studio">Style Studio</a> appear here.</p>
                <?php else: ?>
                    <div class="saved-looks">
                        <?php foreach ($looks as $lk): ?>
                            <a class="saved-look" href="/shop?look=<?= esc($lk['share_code'], 'url') ?>#fox-style-studio">
                                <span class="saved-look-stack">
                                    <?php foreach ($lk['pieces'] as $piece): ?><img src="<?= esc($piece['image']) ?>" alt="" loading="lazy"><?php endforeach; ?>
                                </span>
                                <strong><?= esc($lk['title']) ?></strong>
                                <?php foreach ($lk['pieces'] as $piece): ?><small><?= esc($piece['name']) ?><?= $piece['size'] ? ', ' . esc($piece['size']) : '' ?></small><?php endforeach; ?>
                                <small class="saved-date">Saved <?= esc(date('d M Y, h:i A', strtotime($lk['created_at']))) ?></small>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <aside class="panel">
                <h2>Profile</h2>
                <form method="post" action="/account/profile" class="form-grid">
                    <?= csrf_field() ?>
                    <label class="field"><span>Name</span><input type="text" name="name" value="<?= esc($customerUser['name']) ?>" required></label>
                    <label class="field"><span>Phone</span><input type="tel" name="phone" value="<?= esc($customerUser['phone']) ?>" required></label>
                    <div class="field"><button type="submit" class="fox-btn is-block">Save profile</button></div>
                </form>
                <?php if (! empty($addresses)): ?>
                    <h2>Addresses</h2>
                    <?php foreach ($addresses as $ad): ?>
                        <p><strong><?= esc($ad['label']) ?>:</strong> <?= esc($ad['address_line1']) ?>, <?= esc($ad['city']) ?> <?= esc($ad['pin_code']) ?></p>
                    <?php endforeach; ?>
                <?php endif; ?>
            </aside>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
