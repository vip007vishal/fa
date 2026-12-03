<?php
$themes = $studioData['themes'] ?? [];
$moods  = $studioData['moods'] ?? [];
$slots  = $studioData['slots'] ?? ['top' => [], 'bottom' => [], 'footwear' => []];
?>
<section id="fox-style-studio" class="fox-studio-section" aria-label="FOX Style Studio Interactive Outfit Builder">
    <div class="fox-studio-spotlight"></div>

    <div class="container fox-studio-inner">
        <div class="fox-studio-header">
            <div>
                <span class="eyebrow">FOX STYLE STUDIO</span>
                <h2 class="fox-studio-title"><?= esc($studioHeading ?? 'THE PERFECT LOOK, REFINED.') ?></h2>
                <p class="fox-studio-subtitle">
                    <?= esc($studioSubheading ?? 'Three essentials. One complete expression. Browse Tops, Bottoms, and Footwear independently, lock favourites, or shuffle for curated harmony.') ?>
                </p>
            </div>
            <div style="text-align:right;">
                <div class="fox-theme-label">Active Backdrop</div>
                <div id="fox-studio-active-theme-name" style="font-family:var(--font-display);font-size:1.35rem;color:var(--studio-accent,#B69A61);">Obsidian Studio</div>
            </div>
        </div>

        <!-- Moods & Contrast-Aware Luxury Backdrop Selector -->
        <div class="fox-studio-controls-bar">
            <div class="fox-mood-pills" role="group" aria-label="Style Moods">
                <button type="button" class="fox-mood-pill is-active" data-mood-id="">All Edits</button>
                <?php foreach ($moods as $m): ?>
                    <button type="button" class="fox-mood-pill" data-mood-id="<?= (int) $m['id'] ?>"><?= esc($m['name']) ?></button>
                <?php endforeach; ?>
            </div>

            <div class="fox-theme-switcher" role="group" aria-label="Studio Backdrop Theme">
                <span class="fox-theme-label">Backdrop:</span>
                <button type="button" class="fox-theme-auto-btn is-active">Auto</button>
                <?php foreach ($themes as $th): ?>
                    <button type="button"
                            class="fox-theme-swatch"
                            data-theme-id="<?= (int) $th['id'] ?>"
                            style="background-color:<?= esc($th['bg_hex'], 'attr') ?>;"
                            title="<?= esc($th['name']) ?>"
                            aria-label="<?= esc($th['name']) ?>"></button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="fox-studio-workspace">
            <!-- Three Independent Horizontal Garment Tracks -->
            <div class="fox-studio-tracks">
                <?php foreach (['top' => '01 — TOP', 'bottom' => '02 — BOTTOM', 'footwear' => '03 — FOOTWEAR'] as $slotKey => $slotTitle): ?>
                <div class="fox-track-row" data-slot="<?= $slotKey ?>">
                    <div class="fox-track-head">
                        <span class="fox-track-label"><?= $slotTitle ?></span>
                        <div class="fox-track-actions">
                            <button type="button" class="fox-track-btn fox-shuffle-slot-btn" data-slot="<?= $slotKey ?>">
                                Shuffle
                            </button>
                            <button type="button" class="fox-track-btn fox-lock-btn" data-slot="<?= $slotKey ?>" aria-pressed="false">
                                <span>Lock</span>
                            </button>
                        </div>
                    </div>

                    <div class="fox-track-viewport">
                        <button type="button" class="fox-track-arrow prev" data-slot="<?= $slotKey ?>" aria-label="Previous <?= $slotKey ?>">&lsaquo;</button>
                        <div class="fox-track-scroller" data-slot="<?= $slotKey ?>">
                            <?php foreach ($slots[$slotKey] as $idx => $item): ?>
                                <div class="fox-garment-slide <?= $idx === 0 ? 'is-selected' : '' ?>" data-index="<?= $idx ?>">
                                    <div class="fox-garment-frame">
                                        <picture>
                                            <?php if (! empty($item['webp_image_path'])): ?>
                                                <source srcset="<?= esc($item['webp_image_path']) ?>" type="image/webp">
                                            <?php endif; ?>
                                            <img src="<?= esc($item['transparent_image_path']) ?>" alt="<?= esc($item['product_name']) ?>" class="fox-garment-img" loading="lazy">
                                        </picture>
                                    </div>
                                    <div class="fox-garment-caption"><?= esc($item['product_name']) ?></div>
                                    <div class="fox-garment-price"><?= fox_price($item['effective_price']) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" class="fox-track-arrow next" data-slot="<?= $slotKey ?>" aria-label="Next <?= $slotKey ?>">&rsaquo;</button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Selected Outfit Summary & Actions -->
            <aside class="fox-studio-panel">
                <span class="eyebrow">CURATED ENSEMBLE</span>
                <h3 class="fox-studio-panel-title">Your Selected Look</h3>

                <?php foreach (['top' => '01 / TOP', 'bottom' => '02 / BOTTOM', 'footwear' => '03 / FOOTWEAR'] as $slotKey => $label): ?>
                <div class="fox-selected-piece" data-slot="<?= $slotKey ?>">
                    <div class="fox-selected-piece-head">
                        <span class="fox-selected-slot"><?= $label ?></span>
                        <a href="#" class="fox-selected-link" style="font-size:0.7rem;color:var(--studio-accent,#B69A61);text-decoration:underline;">View Details</a>
                    </div>
                    <div class="fox-selected-piece-head">
                        <div class="fox-selected-name">Loading...</div>
                        <div class="fox-selected-price">₹0</div>
                    </div>
                    <div class="fox-selected-controls">
                        <span style="font-size:0.68rem;color:var(--studio-text-secondary,#D8C9AE);">Size:</span>
                        <div class="fox-selected-sizes" style="display:flex;flex-wrap:wrap;gap:0.35rem;"></div>
                    </div>
                </div>
                <?php endforeach; ?>

                <div class="fox-studio-total-row">
                    <span style="font-size:0.76rem;letter-spacing:0.16em;text-transform:uppercase;">Total Look</span>
                    <span id="fox-studio-total-price" class="fox-studio-total-amount">₹0</span>
                </div>

                <div class="fox-studio-cta-stack">
                    <button type="button" id="fox-add-look-btn" class="btn-fox btn-fox-gold" style="width:100%;">
                        Add the Look to Bag
                    </button>
                    <div class="fox-studio-cta-row">
                        <button type="button" id="fox-shuffle-all-btn" class="btn-fox btn-fox-outline" style="width:100%;padding:0.8rem;border-color:var(--studio-border,#39352C);color:var(--studio-text-primary,#F2EBDD);">
                            Shuffle Look
                        </button>
                        <button type="button" id="fox-save-look-btn" class="btn-fox btn-fox-outline" style="width:100%;padding:0.8rem;border-color:var(--studio-border,#39352C);color:var(--studio-text-primary,#F2EBDD);">
                            Save Look
                        </button>
                    </div>
                </div>
            </aside>
        </div>
    </div>
</section>

<script>
window.FOX_STUDIO_DATA = <?= json_encode($studioData, JSON_UNESCAPED_SLASHES) ?>;
</script>
