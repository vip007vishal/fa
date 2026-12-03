<?php /** Shared bag drawer, filled and operated by fox-app.js. @var array $cartSummary */ ?>
<div id="fox-drawer-backdrop" class="fox-drawer-backdrop"></div>

<aside id="fox-cart-drawer" class="fox-drawer" aria-label="Shopping bag">
    <div class="fox-drawer-head">
        <h2>Your bag <small>(<span id="fox-drawer-cart-count"><?= (int) ($cartSummary['item_count'] ?? 0) ?></span>)</small></h2>
        <button type="button" class="fox-close" data-close-drawers aria-label="Close">&times;</button>
    </div>
    <div id="fox-mini-cart-items" class="fox-drawer-body"></div>
    <div class="fox-drawer-foot">
        <div class="fox-line"><span>Subtotal</span><strong id="fox-mini-cart-subtotal"><?= fox_price($cartSummary['subtotal'] ?? 0) ?></strong></div>
        <div class="fox-drawer-actions">
            <a href="/cart" class="fox-btn is-ghost">View bag</a>
            <a href="/checkout" class="fox-btn">Submit order</a>
        </div>
    </div>
</aside>
