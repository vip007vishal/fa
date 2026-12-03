<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>

<section class="fox-section surface-obsidian">
    <div class="container">
        <span class="eyebrow">SHOPPING BAG</span>
        <h1 class="section-title">Your Selected Pieces</h1>

        <?php if (empty($cartSummary['items'])): ?>
            <div style="padding:4rem 2rem;border:1px solid var(--fox-border-dark);background:var(--fox-charcoal);text-align:center;">
                <p style="color:var(--fox-stone);margin-bottom:1.5rem;">Your bag is currently empty.</p>
                <a href="/shop" class="btn-fox btn-fox-gold">Open FOX Style Studio</a>
            </div>
        <?php else: ?>
            <div style="display:grid;grid-template-columns:1.5fr 0.9fr;gap:3rem;align-items:start;">
                <div>
                    <?php foreach ($cartSummary['items'] as $it): ?>
                        <div style="display:flex;gap:1.25rem;padding:1.35rem 0;border-bottom:1px solid var(--fox-border-dark);">
                            <img src="<?= esc($it['image_path']) ?>" alt="" style="width:96px;height:120px;object-fit:cover;background:var(--fox-charcoal);">
                            <div style="flex:1;">
                                <a href="/product/<?= esc($it['product_slug']) ?>" style="font-size:1.05rem;font-weight:500;"><?= esc($it['product_name']) ?></a>
                                <div style="font-size:0.8rem;color:var(--fox-grey);margin:0.35rem 0;">
                                    Colour: <?= esc($it['colour_name']) ?> &middot; Size: <?= esc($it['size_name']) ?>
                                    <?php if ($it['added_from_studio']): ?>
                                        <span class="fox-pill" style="margin-left:0.5rem;">Style Studio</span>
                                    <?php endif; ?>
                                </div>
                                <div style="display:flex;align-items:center;gap:1rem;margin-top:0.85rem;">
                                    <button type="button" class="fox-cart-qty btn-fox btn-fox-outline" data-item-id="<?= (int) $it['item_id'] ?>" data-qty="<?= (int) $it['quantity'] - 1 ?>" style="padding:0.3rem 0.7rem;">-</button>
                                    <span><?= (int) $it['quantity'] ?></span>
                                    <button type="button" class="fox-cart-qty btn-fox btn-fox-outline" data-item-id="<?= (int) $it['item_id'] ?>" data-qty="<?= (int) $it['quantity'] + 1 ?>" style="padding:0.3rem 0.7rem;">+</button>
                                    <button type="button" class="fox-cart-qty" data-item-id="<?= (int) $it['item_id'] ?>" data-qty="0" style="background:none;border:none;color:var(--fox-grey);text-decoration:underline;font-size:0.78rem;">Remove</button>
                                </div>
                            </div>
                            <div style="text-align:right;font-weight:600;color:var(--fox-gold-light);">
                                <?= fox_price($it['line_total']) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <aside style="border:1px solid var(--fox-border-dark);background:var(--fox-charcoal);padding:2rem;">
                    <h2 style="font-family:var(--font-display);font-size:1.75rem;margin-top:0;">Order Summary</h2>

                    <form id="fox-coupon-form" style="display:flex;gap:0.5rem;margin-bottom:1.5rem;">
                        <input type="text" name="code" class="fox-input" placeholder="Privilege code (e.g. FOX10)" value="<?= esc($cartSummary['coupon_code'] ?? '') ?>">
                        <button type="submit" class="btn-fox btn-fox-outline" style="padding:0.7rem 1rem;">Apply</button>
                    </form>

                    <div style="display:grid;gap:0.65rem;font-size:0.92rem;border-top:1px solid var(--fox-border-dark);padding-top:1rem;">
                        <div style="display:flex;justify-content:space-between;"><span>Subtotal</span><span><?= fox_price($cartSummary['subtotal']) ?></span></div>
                        <?php if ($cartSummary['discount'] > 0): ?>
                            <div style="display:flex;justify-content:space-between;color:var(--fox-gold-light);"><span>Discount (<?= esc($cartSummary['coupon_code']) ?>)</span><span>-<?= fox_price($cartSummary['discount']) ?></span></div>
                        <?php endif; ?>
                        <div style="display:flex;justify-content:space-between;"><span>Shipping</span><span><?= $cartSummary['shipping'] > 0 ? fox_price($cartSummary['shipping']) : 'Complimentary' ?></span></div>
                        <div style="display:flex;justify-content:space-between;font-size:1.2rem;font-weight:600;border-top:1px solid var(--fox-border-dark);padding-top:0.85rem;margin-top:0.4rem;">
                            <span>Total</span><span style="color:var(--fox-gold-light);"><?= fox_price($cartSummary['total']) ?></span>
                        </div>
                    </div>

                    <a href="/checkout" class="btn-fox btn-fox-gold" style="width:100%;margin-top:1.5rem;">Proceed to Order Submission</a>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    jQuery(document).on('click', '.fox-cart-qty', function () {
        var $b = jQuery(this);
        jQuery.post('/api/cart/update', { item_id: $b.data('item-id'), quantity: $b.data('qty') }).done(function (res) {
            if (res.success) location.reload();
            else window.FoxApp.toast(res.message, true);
        });
    });

    jQuery('#fox-coupon-form').on('submit', function (e) {
        e.preventDefault();
        jQuery.post('/api/cart/coupon', { code: jQuery(this).find('input[name="code"]').val() }).done(function (res) {
            if (res.success) location.reload();
            else window.FoxApp.toast(res.message, true);
        }).fail(function (xhr) {
            window.FoxApp.toast((xhr.responseJSON && xhr.responseJSON.message) || 'Invalid coupon.', true);
        });
    });
});
</script>

<?= $this->endSection() ?>
