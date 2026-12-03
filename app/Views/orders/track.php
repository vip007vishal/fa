<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>

<section class="fox-section surface-obsidian">
    <div class="container" style="max-width:860px;">
        <span class="eyebrow">ORDER TRACKING</span>
        <h1 class="section-title">Track Your Order</h1>

        <form method="post" action="/track-order" style="display:grid;grid-template-columns:1fr 1fr auto;gap:1rem;margin-bottom:2.5rem;">
            <?= csrf_field() ?>
            <input type="text" name="order_reference" class="fox-input" placeholder="Order Reference (e.g. FOX-20261203-...)" value="<?= esc($refInput ?? '') ?>" required>
            <input type="text" name="contact" class="fox-input" placeholder="Email or Phone Number" required>
            <button type="submit" class="btn-fox btn-fox-gold">Track</button>
        </form>

        <?php if (! empty($errorMsg)): ?>
            <div style="padding:1rem;border:1px solid #C95B4B;background:#3A1D19;margin-bottom:1.5rem;"><?= esc($errorMsg) ?></div>
        <?php endif; ?>

        <?php if (! empty($order)): ?>
            <div style="border:1px solid var(--fox-border-dark);background:var(--fox-charcoal);padding:2rem;">
                <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:1rem;margin-bottom:1.5rem;">
                    <div>
                        <div class="fox-card-meta">Order Reference</div>
                        <h2 style="font-family:var(--font-display);font-size:1.85rem;margin:0;"><?= esc($order['order_reference']) ?></h2>
                    </div>
                    <div>
                        <span class="fox-pill fox-pill-sale"><?= esc(strtoupper(str_replace('_', ' ', $order['status']))) ?></span>
                    </div>
                </div>

                <?php if (! empty($order['courier_name']) || ! empty($order['tracking_number'])): ?>
                    <div style="padding:1rem;border:1px solid var(--fox-gold);margin-bottom:1.5rem;font-size:0.9rem;">
                        <strong>Courier:</strong> <?= esc($order['courier_name']) ?> &middot;
                        <strong>Tracking:</strong> <?= esc($order['tracking_number']) ?>
                        <?php if (! empty($order['tracking_url'])): ?>
                            &middot; <a href="<?= esc($order['tracking_url']) ?>" target="_blank" rel="noopener" style="color:var(--fox-gold-light);text-decoration:underline;">Open Courier Link</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <h3 style="font-size:0.8rem;letter-spacing:0.16em;text-transform:uppercase;color:var(--fox-gold);">Status Timeline</h3>
                <div style="display:grid;gap:0.75rem;margin-bottom:2rem;">
                    <?php foreach ($history as $h): ?>
                        <div style="padding-left:1rem;border-left:2px solid var(--fox-gold);">
                            <div style="font-weight:600;"><?= esc(ucwords(str_replace('_', ' ', $h['to_status']))) ?></div>
                            <div style="font-size:0.82rem;color:var(--fox-stone);"><?= esc($h['note']) ?></div>
                            <div style="font-size:0.72rem;color:var(--fox-grey);"><?= esc(date('d M Y, h:i A', strtotime($h['created_at']))) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?= $this->endSection() ?>
