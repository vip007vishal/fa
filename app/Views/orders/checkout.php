<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>

<?php
$addr = $defaultAddress ?? [];
$errors = session()->getFlashdata('errors') ?? [];
?>

<section class="fox-section surface-obsidian">
    <div class="container">
        <span class="eyebrow">ORDER SUBMISSION</span>
        <h1 class="section-title">Delivery Details</h1>
        <p style="color:var(--fox-stone);max-width:560px;margin-bottom:2.5rem;">
            Submit your order directly to the FOX APPARELS concierge. No online payment is collected at checkout.
        </p>

        <?php if (! empty($errors)): ?>
            <div style="background:#3A1D19;border:1px solid #C95B4B;padding:1rem;margin-bottom:1.5rem;">
                <?php foreach ($errors as $err): ?>
                    <div><?= esc($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form action="/checkout/submit" method="post" style="display:grid;grid-template-columns:1.35fr 0.85fr;gap:3rem;align-items:start;">
            <?= csrf_field() ?>

            <div style="display:grid;gap:1.15rem;">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                    <div>
                        <label style="display:block;font-size:0.75rem;letter-spacing:0.14em;text-transform:uppercase;margin-bottom:0.4rem;">Full Name *</label>
                        <input type="text" name="customer_name" class="fox-input" required value="<?= esc(old('customer_name', $addr['full_name'] ?? ($customerUser['name'] ?? ''))) ?>">
                    </div>
                    <div>
                        <label style="display:block;font-size:0.75rem;letter-spacing:0.14em;text-transform:uppercase;margin-bottom:0.4rem;">Phone Number *</label>
                        <input type="tel" name="customer_phone" class="fox-input" required value="<?= esc(old('customer_phone', $addr['phone'] ?? ($customerUser['phone'] ?? ''))) ?>">
                    </div>
                </div>

                <div>
                    <label style="display:block;font-size:0.75rem;letter-spacing:0.14em;text-transform:uppercase;margin-bottom:0.4rem;">Email Address *</label>
                    <input type="email" name="customer_email" class="fox-input" required value="<?= esc(old('customer_email', $customerUser['email'] ?? '')) ?>">
                </div>

                <div>
                    <label style="display:block;font-size:0.75rem;letter-spacing:0.14em;text-transform:uppercase;margin-bottom:0.4rem;">Address Line 1 *</label>
                    <input type="text" name="shipping_address_line1" class="fox-input" required value="<?= esc(old('shipping_address_line1', $addr['address_line1'] ?? '')) ?>">
                </div>

                <div>
                    <label style="display:block;font-size:0.75rem;letter-spacing:0.14em;text-transform:uppercase;margin-bottom:0.4rem;">Address Line 2</label>
                    <input type="text" name="shipping_address_line2" class="fox-input" value="<?= esc(old('shipping_address_line2', $addr['address_line2'] ?? '')) ?>">
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1rem;">
                    <div>
                        <label style="display:block;font-size:0.75rem;letter-spacing:0.14em;text-transform:uppercase;margin-bottom:0.4rem;">City *</label>
                        <input type="text" name="shipping_city" class="fox-input" required value="<?= esc(old('shipping_city', $addr['city'] ?? '')) ?>">
                    </div>
                    <div>
                        <label style="display:block;font-size:0.75rem;letter-spacing:0.14em;text-transform:uppercase;margin-bottom:0.4rem;">State *</label>
                        <input type="text" name="shipping_state" class="fox-input" required value="<?= esc(old('shipping_state', $addr['state'] ?? '')) ?>">
                    </div>
                    <div>
                        <label style="display:block;font-size:0.75rem;letter-spacing:0.14em;text-transform:uppercase;margin-bottom:0.4rem;">PIN Code *</label>
                        <input type="text" name="shipping_pin_code" class="fox-input" required value="<?= esc(old('shipping_pin_code', $addr['pin_code'] ?? '')) ?>">
                    </div>
                </div>

                <div>
                    <label style="display:block;font-size:0.75rem;letter-spacing:0.14em;text-transform:uppercase;margin-bottom:0.4rem;">Order Note (Optional)</label>
                    <textarea name="customer_note" rows="3" class="fox-textarea" placeholder="Tailoring preferences or delivery instructions..."><?= esc(old('customer_note')) ?></textarea>
                </div>
            </div>

            <aside style="border:1px solid var(--fox-border-dark);background:var(--fox-charcoal);padding:2rem;">
                <h2 style="font-family:var(--font-display);font-size:1.75rem;margin-top:0;">Order Review</h2>
                <?php foreach ($cartSummary['items'] as $it): ?>
                    <div style="display:flex;justify-content:space-between;gap:0.75rem;padding:0.65rem 0;border-bottom:1px solid var(--fox-border-dark);font-size:0.86rem;">
                        <div>
                            <div><?= esc($it['product_name']) ?> &times; <?= (int) $it['quantity'] ?></div>
                            <div style="font-size:0.74rem;color:var(--fox-grey);"><?= esc($it['colour_name']) ?> / <?= esc($it['size_name']) ?></div>
                        </div>
                        <span><?= fox_price($it['line_total']) ?></span>
                    </div>
                <?php endforeach; ?>

                <div style="display:grid;gap:0.55rem;padding-top:1rem;font-size:0.9rem;">
                    <div style="display:flex;justify-content:space-between;"><span>Subtotal</span><span><?= fox_price($cartSummary['subtotal']) ?></span></div>
                    <?php if ($cartSummary['discount'] > 0): ?>
                        <div style="display:flex;justify-content:space-between;color:var(--fox-gold-light);"><span>Discount</span><span>-<?= fox_price($cartSummary['discount']) ?></span></div>
                    <?php endif; ?>
                    <div style="display:flex;justify-content:space-between;"><span>Shipping</span><span><?= $cartSummary['shipping'] > 0 ? fox_price($cartSummary['shipping']) : 'Complimentary' ?></span></div>
                    <div style="display:flex;justify-content:space-between;font-size:1.25rem;font-weight:600;border-top:1px solid var(--fox-border-dark);padding-top:0.85rem;margin-top:0.35rem;">
                        <span>Order Total</span><span style="color:var(--fox-gold-light);"><?= fox_price($cartSummary['total']) ?></span>
                    </div>
                </div>

                <button type="submit" class="btn-fox btn-fox-gold" style="width:100%;margin-top:1.5rem;">
                    Submit Order
                </button>
            </aside>
        </form>
    </div>
</section>

<?= $this->endSection() ?>
