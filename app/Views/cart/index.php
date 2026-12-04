<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>

<section class="page">
    <div class="container">
        <header class="page-head"><h1 class="display">Your bag</h1></header>

        <?php if (empty($cartSummary['items'])): ?>
            <div class="blank">
                <p>Your bag is empty.</p>
                <a href="/style-studio" class="fox-btn">Open the Style Studio</a>
            </div>
        <?php else: ?>
            <div class="split">
                <ul class="lines">
                    <?php foreach ($cartSummary['items'] as $it): ?>
                        <li class="line">
                            <img src="<?= esc($it['image_path']) ?>" alt="">
                            <div>
                                <a class="line-name" href="/product/<?= esc($it['product_slug']) ?>"><?= esc($it['product_name']) ?></a>
                                <p class="line-meta">
                                    <?= esc($it['colour_name']) ?>, size <?= esc($it['size_name']) ?>
                                    <?php if (! empty($it['added_from_studio'])): ?> &middot; styled in the Studio<?php endif; ?>
                                </p>
                                <?php if (isset($it['in_stock']) && ! $it['in_stock']): ?>
                                    <p class="line-meta is-error">Stock has changed. Please adjust the quantity.</p>
                                <?php endif; ?>
                                <div class="line-actions">
                                    <span class="fox-qty">
                                        <button type="button" class="fox-cart-qty" data-item-id="<?= (int) $it['item_id'] ?>" data-qty="<?= (int) $it['quantity'] - 1 ?>" aria-label="Decrease quantity">−</button>
                                        <b><?= (int) $it['quantity'] ?></b>
                                        <button type="button" class="fox-cart-qty" data-item-id="<?= (int) $it['item_id'] ?>" data-qty="<?= (int) $it['quantity'] + 1 ?>" aria-label="Increase quantity">+</button>
                                    </span>
                                    <button type="button" class="fox-cart-remove line-remove" data-item-id="<?= (int) $it['item_id'] ?>">Remove</button>
                                </div>
                            </div>
                            <strong class="line-total"><?= fox_price($it['line_total']) ?></strong>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <aside class="panel">
                    <h2>Summary</h2>
                    <form id="fox-coupon-form" class="inline-form">
                        <input type="text" name="code" placeholder="Discount code" aria-label="Discount code" value="<?= esc($cartSummary['coupon_code'] ?? '') ?>">
                        <button type="submit">Apply</button>
                    </form>
                    <dl class="totals">
                        <div><dt>Subtotal</dt><dd><?= fox_price($cartSummary['subtotal']) ?></dd></div>
                        <?php if ($cartSummary['discount'] > 0): ?>
                            <div><dt>Discount (<?= esc($cartSummary['coupon_code']) ?>)</dt><dd>−<?= fox_price($cartSummary['discount']) ?></dd></div>
                        <?php endif; ?>
                        <div><dt>Shipping</dt><dd><?= $cartSummary['shipping'] > 0 ? fox_price($cartSummary['shipping']) : 'Complimentary' ?></dd></div>
                        <div class="is-total"><dt>Total</dt><dd><?= fox_price($cartSummary['total']) ?></dd></div>
                    </dl>
                    <a href="/checkout" class="fox-btn is-block"><?= $customerUser ? 'Continue to order' : 'Sign in to submit order' ?></a>
                    <p class="fine"><?= $customerUser ? 'Orders are confirmed directly via WhatsApp. No payment is taken online.' : 'Please sign in to your account to submit your order.' ?></p>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    function fail(xhr) {
        window.FoxApp.toast((xhr.responseJSON && xhr.responseJSON.message) || 'Something went wrong.', true);
    }
    function done(res) {
        if (res.success) {
            if (res.data && res.data.cart && window.FoxApp.renderMiniCart) {
                window.FoxApp.renderMiniCart(res.data.cart);
            }
            location.reload();
        } else {
            window.FoxApp.toast(res.message, true);
        }
    }
    jQuery('.lines').on('click', '.fox-cart-qty', function () {
        var $b = jQuery(this);
        if ($b.prop('disabled')) return;
        $b.prop('disabled', true);
        jQuery.post('/api/cart/update', { item_id: $b.data('item-id'), quantity: $b.data('qty') })
            .done(done).fail(fail).always(function () { $b.prop('disabled', false); });
    });
    jQuery('.lines').on('click', '.fox-cart-remove', function () {
        var $b = jQuery(this);
        if ($b.prop('disabled')) return;
        $b.prop('disabled', true).text('Removing…');
        jQuery.post('/api/cart/remove', { item_id: $b.data('item-id') })
            .done(done).fail(function (xhr) { $b.prop('disabled', false).text('Remove'); fail(xhr); });
    });
    jQuery('#fox-coupon-form').on('submit', function (e) {
        e.preventDefault();
        jQuery.post('/api/cart/coupon', { code: jQuery(this).find('input[name="code"]').val() }).done(done).fail(fail);
    });
});
</script>

<?= $this->endSection() ?>
