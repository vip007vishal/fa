<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>
<section class="fox-section surface-obsidian">
    <div class="container">
        <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:1rem;margin-bottom:3rem;">
            <div>
                <span class="eyebrow">CLIENT PORTAL</span>
                <h1 class="section-title" style="margin-bottom:0;">Welcome, <?= esc($customerUser['name'] ?? '') ?></h1>
            </div>
            <a href="/account/logout" class="btn-fox btn-fox-outline">Sign Out</a>
        </div>

        <div style="display:grid;grid-template-columns:1.2fr 0.8fr;gap:3rem;">
            <div>
                <h2 style="font-family:var(--font-display);font-size:1.75rem;margin-top:0;">Recent Orders</h2>
                <?php if (empty($orders)): ?>
                    <p style="color:var(--fox-grey);">No orders submitted yet.</p>
                <?php else: ?>
                    <?php foreach ($orders as $o): ?>
                        <a href="/account/orders/<?= esc($o['order_reference']) ?>" style="display:flex;justify-content:space-between;padding:1rem;border:1px solid var(--fox-border-dark);background:var(--fox-charcoal);margin-bottom:0.75rem;">
                            <div>
                                <div style="font-weight:600;"><?= esc($o['order_reference']) ?></div>
                                <div style="font-size:0.78rem;color:var(--fox-grey);"><?= esc(date('d M Y', strtotime($o['created_at']))) ?></div>
                            </div>
                            <div style="text-align:right;">
                                <div style="color:var(--fox-gold-light);font-weight:600;"><?= fox_price($o['total_amount']) ?></div>
                                <div style="font-size:0.72rem;text-transform:uppercase;"><?= esc(str_replace('_', ' ', $o['status'])) ?></div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>

                <h2 style="font-family:var(--font-display);font-size:1.75rem;margin-top:2.5rem;">Saved Style Studio Looks</h2>
                <?php if (empty($looks)): ?>
                    <p style="color:var(--fox-grey);">Save outfits directly inside FOX Style Studio to view them here.</p>
                <?php else: ?>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem;">
                        <?php foreach ($looks as $lk): ?>
                            <div style="padding:1rem;border:1px solid var(--fox-border-dark);background:var(--fox-charcoal);">
                                <div style="font-weight:600;"><?= esc($lk['title']) ?></div>
                                <div style="font-size:0.78rem;color:var(--fox-gold);">Code: <?= esc($lk['share_code']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div style="border:1px solid var(--fox-border-dark);background:var(--fox-charcoal);padding:2rem;">
                <h2 style="font-family:var(--font-display);font-size:1.6rem;margin-top:0;">Profile</h2>
                <form method="post" action="/account/profile" style="display:grid;gap:1rem;margin-bottom:2rem;">
                    <?= csrf_field() ?>
                    <input type="text" name="name" class="fox-input" value="<?= esc($customerUser['name']) ?>" required>
                    <input type="tel" name="phone" class="fox-input" value="<?= esc($customerUser['phone']) ?>" required>
                    <button type="submit" class="btn-fox btn-fox-gold" style="padding:0.75rem;">Update Profile</button>
                </form>

                <h3 style="font-family:var(--font-display);font-size:1.35rem;">Saved Addresses</h3>
                <?php foreach ($addresses as $ad): ?>
                    <div style="font-size:0.86rem;color:var(--fox-stone);padding:0.75rem 0;border-bottom:1px solid var(--fox-border-dark);">
                        <strong><?= esc($ad['label']) ?>:</strong> <?= esc($ad['address_line1']) ?>, <?= esc($ad['city']) ?> — <?= esc($ad['pin_code']) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
