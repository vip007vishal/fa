<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>

<?php $p = $product; ?>

<section class="fox-section surface-obsidian" style="padding-top:3rem;">
    <div class="container">
        <nav aria-label="Breadcrumb" style="font-size:0.74rem;letter-spacing:0.14em;text-transform:uppercase;color:var(--fox-grey);margin-bottom:2rem;">
            <a href="/">Home</a> / <a href="/category/<?= esc($p['category_slug']) ?>"><?= esc($p['category_name']) ?></a> / <span style="color:var(--fox-gold-light);"><?= esc($p['name']) ?></span>
        </nav>

        <div style="display:grid;grid-template-columns:1.1fr 0.9fr;gap:clamp(2rem,4vw,4.5rem);align-items:start;">
            <!-- Gallery -->
            <div style="display:grid;gap:1rem;">
                <?php foreach ($images as $img): ?>
                    <div style="aspect-ratio:4/5;background:var(--fox-charcoal);overflow:hidden;">
                        <img src="<?= esc($img['image_path']) ?>" alt="<?= esc($img['alt_text'] ?: $p['name']) ?>" style="width:100%;height:100%;object-fit:contain;">
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Product Info -->
            <div style="position:sticky;top:96px;">
                <span class="eyebrow"><?= esc($p['category_name']) ?> &middot; SKU <?= esc($p['sku']) ?></span>
                <h1 class="section-title" style="font-size:clamp(2rem,3.4vw,3.1rem);margin-bottom:0.75rem;"><?= esc($p['name']) ?></h1>

                <div style="display:flex;align-items:baseline;gap:1rem;margin-bottom:1.5rem;">
                    <span style="font-size:1.65rem;font-weight:600;color:var(--fox-gold-light);"><?= fox_price($p['effective_price']) ?></span>
                    <?php if (! empty($p['has_discount'])): ?>
                        <span class="fox-price-old" style="font-size:1.1rem;"><?= fox_price($p['regular_price']) ?></span>
                    <?php endif; ?>
                </div>

                <p style="color:var(--fox-stone);margin-bottom:2rem;"><?= esc($p['description']) ?></p>

                <!-- Variant Size Selector -->
                <div style="margin-bottom:1.75rem;">
                    <div style="display:flex;justify-content:space-between;margin-bottom:0.65rem;">
                        <span style="font-size:0.75rem;letter-spacing:0.16em;text-transform:uppercase;">Select Size</span>
                        <a href="/size-guide" style="font-size:0.75rem;color:var(--fox-gold);text-decoration:underline;">Size Guide</a>
                    </div>
                    <div id="pdp-size-list" style="display:flex;flex-wrap:wrap;gap:0.55rem;">
                        <?php $firstVar = null; foreach ($p['variants'] as $v): if ($firstVar === null && $v['available_stock'] > 0) $firstVar = $v['id']; ?>
                            <button type="button"
                                    class="fox-studio-size-btn <?= (int) $v['id'] === (int) $firstVar ? 'is-selected' : '' ?>"
                                    data-variant-id="<?= (int) $v['id'] ?>"
                                    data-stock="<?= (int) $v['available_stock'] ?>"
                                    style="padding:0.55rem 1rem;font-size:0.82rem;"
                                    <?= $v['available_stock'] <= 0 ? 'disabled' : '' ?>>
                                <?= esc($v['size_name']) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div style="display:grid;gap:0.85rem;margin-bottom:2rem;">
                    <button type="button" id="pdp-add-to-bag" data-variant-id="<?= (int) ($firstVar ?? 0) ?>" class="btn-fox btn-fox-gold" style="width:100%;">
                        Add to Bag
                    </button>
                    <?php if ($p['studio_slot'] !== 'none'): ?>
                        <a href="/shop?lock_product=<?= (int) $p['id'] ?>#fox-style-studio" class="btn-fox btn-fox-outline" style="width:100%;">
                            Style This With FOX Studio
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Specifications -->
                <div style="border-top:1px solid var(--fox-border-dark);padding-top:1.25rem;font-size:0.88rem;color:var(--fox-stone);display:grid;gap:0.45rem;">
                    <div><strong>Fabric:</strong> <?= esc($p['fabric'] ?: 'Signature Blend') ?></div>
                    <div><strong>Fit:</strong> <?= esc($p['fit'] ?: 'Tailored Modern') ?></div>
                    <div><strong>Occasion:</strong> <?= esc($p['occasion'] ?: 'All Occasions') ?></div>
                    <div><strong>Care:</strong> <?= esc($p['care_instructions'] ?: 'Dry clean or gentle cold wash.') ?></div>
                </div>
            </div>
        </div>

        <?php if (! empty($completeLook)): ?>
        <div style="margin-top:5rem;padding-top:3.5rem;border-top:1px solid var(--fox-border-dark);">
            <span class="eyebrow">PAIRING RECOMMENDATIONS</span>
            <h2 class="section-title">Complete <em>the Look</em></h2>
            <div class="fox-product-grid">
                <?php foreach ($completeLook as $cl): ?>
                    <?= view('components/product_card', ['product' => $cl, 'wishlistProductIds' => $wishlistProductIds]) ?>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    jQuery('#pdp-size-list').on('click', '.fox-studio-size-btn', function () {
        if (this.disabled) return;
        jQuery('#pdp-size-list .fox-studio-size-btn').removeClass('is-selected');
        jQuery(this).addClass('is-selected');
        jQuery('#pdp-add-to-bag').data('variant-id', jQuery(this).data('variant-id'));
    });

    jQuery('#pdp-add-to-bag').on('click', function () {
        var vid = jQuery(this).data('variant-id');
        if (!vid) {
            window.FoxApp.toast('Please select an available size.', true);
            return;
        }
        jQuery.post('/api/cart/add', { variant_id: vid, quantity: 1 }).done(function (res) {
            if (res.success) {
                window.FoxApp.renderMiniCart(res.data.cart);
                window.FoxApp.openCartDrawer();
                window.FoxApp.toast(res.message);
            } else {
                window.FoxApp.toast(res.message, true);
            }
        });
    });
});
</script>

<?= $this->endSection() ?>
