<ul class="rows order-rows">
    <?php foreach ($orders as $o): $count = (int) $o['item_count']; ?>
        <li><a href="/account/orders/<?= esc($o['order_reference'], 'url') ?>">
            <span><?= esc($o['order_reference']) ?>
                <small><?= esc(date('d M Y', strtotime($o['created_at']))) ?> &middot; <?= $count ?> <?= $count === 1 ? 'item' : 'items' ?><?= ($o['tracking_number'] || $o['tracking_url']) ? ' &middot; Tracking available' : '' ?></small>
            </span>
            <span class="order-end">
                <span class="status"><?= esc(ucfirst(str_replace('_', ' ', $o['status']))) ?></span>
                <strong><?= fox_price($o['total_amount']) ?></strong>
            </span>
        </a></li>
    <?php endforeach; ?>
</ul>
