<?php
/**
 * FOX Style Studio — three independent garment reels.
 * One widget, three presentations: "home" carries the outfit summary, "shop" is a
 * full-width showroom with only the outfit price and an add-to-bag button, and
 * "full" is the standalone page: the showroom plus sizes and saving in a panel.
 * All clothing is real product photography; JavaScript only positions and filters it.
 *
 * @var array  $studioData from StyleStudioService::getStudioData()
 * @var string $context    'home', 'shop' or 'full'
 */
$context = in_array($context ?? 'shop', ['home', 'full'], true) ? $context : 'shop';
$isHome  = $context === 'home';
$isFull  = $context === 'full';
$themes = $studioData['themes'] ?? [];
$moods  = $studioData['moods'] ?? [];
$slots  = $studioData['slots'] ?? ['top' => [], 'bottom' => [], 'footwear' => []];
$labels = ['top' => 'Top', 'bottom' => 'Bottom', 'footwear' => 'Footwear'];

$icons = [
    'bag'     => '<path d="M3 4h2.2l2.3 11.2h10.2L20 7.5H6"/><circle cx="9" cy="19.5" r="1.3"/><circle cx="17" cy="19.5" r="1.3"/>',
    'shuffle' => '<path d="M3 7h3.5c5 0 6 10 11 10H21M3 17h3.5c1.7 0 2.9-1.2 3.9-2.9M13.6 9.9C14.6 8.2 15.8 7 17.5 7H21M18 4l3 3-3 3M18 14l3 3-3 3"/>',
    'lock'    => '<rect x="5" y="11" width="14" height="9" rx="1.5"/><path class="shackle" d="M8 11V8a4 4 0 0 1 8 0v3"/>',
];
$icon = static fn (string $name) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">' . $icons[$name] . '</svg>';
?>
<section id="fox-style-studio" class="studio" aria-label="FOX Style Studio outfit builder" data-context="<?= $context ?>" data-logged-in="<?= empty($isLoggedIn) ? '0' : '1' ?>">

    <div class="studio-stage" data-stage>
        <div class="studio-glow" aria-hidden="true"></div>

        <div class="studio-words" aria-hidden="true">
            <?php foreach ($themes as $th): ?>
                <span data-word="<?= (int) $th['id'] ?>"><?= esc(trim(str_replace(['Warm ', 'Soft ', 'Pale ', 'Subtle ', 'Deep ', 'Near '], '', $th['name']))) ?></span>
            <?php endforeach; ?>
        </div>

        <div class="studio-top">
            <h2 class="studio-name">Style <em>Studio</em></h2>

            <?php if ($isFull): ?>
            <div class="studio-lead">
                <a class="studio-back" href="/shop" data-studio-back aria-label="Leave the Style Studio" title="Leave the Studio">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6"/></svg>
                </a>
            <?php endif; ?>
            <label class="studio-mood">
                <span>Mood</span>
                <select data-mood aria-label="Mood" data-fox-select>
                    <option value="">Any</option>
                    <?php foreach ($moods as $m): ?>
                        <option value="<?= (int) $m['id'] ?>"><?= esc(str_replace(' Edit', '', $m['name'])) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <?php if ($isFull): ?></div><?php endif; ?>

            <div class="studio-backdrops" role="group" aria-label="Backdrop">
                <button type="button" class="studio-auto is-active" data-theme="" aria-pressed="true">Auto</button>
                <?php foreach ($themes as $th): ?>
                    <button type="button" class="studio-swatch" data-theme="<?= (int) $th['id'] ?>" aria-pressed="false"
                            style="--swatch: <?= esc($th['bg_hex'], 'attr') ?>" title="<?= esc($th['name'], 'attr') ?>" aria-label="<?= esc($th['name'], 'attr') ?> backdrop"></button>
                <?php endforeach; ?>
            </div>
        </div>

        <?php foreach ($labels as $slot => $label): ?>
            <div class="reel-hit" data-row="<?= $slot ?>" tabindex="0" role="group" aria-roledescription="carousel"
                 aria-label="<?= $label ?> — drag, swipe or use the arrow keys"></div>
        <?php endforeach; ?>

        <div class="reel-layer">
            <?php foreach ($labels as $slot => $label): ?>
                <?php foreach ($slots[$slot] as $idx => $item): ?>
                    <div class="garment" data-row="<?= $slot ?>" data-idx="<?= $idx ?>">
                        <img data-src="<?= esc($item['webp_image_path'] ?: $item['transparent_image_path']) ?>"
                             alt="<?= esc($item['product_name']) ?>" draggable="false" decoding="async"
                             style="transform: translate(<?= (int) $item['offset_x'] ?>px, <?= (int) $item['offset_y'] ?>px) scale(<?= (float) $item['scale_factor'] ?>)">
                    </div>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>

        <?php foreach ($labels as $slot => $label): ?>
            <?php if ($isHome): ?>
                <div class="reel-tag" data-tag="<?= $slot ?>" aria-live="polite">
                    <i></i><span data-tag-name></span><strong data-tag-price></strong>
                </div>
            <?php endif; ?>

            <div class="reel-ctl" data-ctl="<?= $slot ?>" role="group" aria-label="<?= $label ?> controls">
                <div class="reel-side">
                    <button type="button" class="reel-btn" data-shuffle="<?= $slot ?>" aria-label="Shuffle <?= $slot ?> only" title="Shuffle <?= $slot ?>"><?= $icon('shuffle') ?></button>
                    <span class="reel-label" aria-hidden="true"><?= $label ?></span>
                </div>
                <button type="button" class="reel-btn" data-lock="<?= $slot ?>" aria-pressed="false" aria-label="Lock <?= $slot ?>" title="Lock <?= $slot ?>"><?= $icon('lock') ?></button>
            </div>
        <?php endforeach; ?>

        <div class="studio-dock">
            <?php if (! $isHome): ?>
                <div class="studio-buy">
                    <span class="fox-sr">Outfit total</span>
                    <strong data-total aria-live="polite"></strong>
                    <button type="button" class="studio-cart" data-add-look aria-label="Add this three-piece outfit to your bag" title="Add the outfit to your bag">
                        <?= $icon('bag') ?><i aria-hidden="true"></i>
                    </button>
                </div>
                <?php if ($isFull): ?>
                    <button type="button" class="studio-sizes" data-open-summary aria-expanded="false">Sizes <span data-sizes-line></span></button>
                <?php endif; ?>
            <?php endif; ?>

            <div class="studio-play">
                <button type="button" class="studio-shuffle" data-shuffle="">
                    <span class="studio-die" aria-hidden="true"><?= $icon('shuffle') ?></span>
                    Shuffle
                </button>

                <div class="studio-audience" role="radiogroup" aria-label="Show pieces for">
                    <i aria-hidden="true"></i>
                    <button type="button" role="radio" data-audience="women" aria-checked="true">Women</button>
                    <button type="button" role="radio" data-audience="men" aria-checked="false">Men</button>
                </div>
            </div>

            <?php if ($isHome): ?>
                <span class="studio-hint">Drag any row to restyle</span>

                <div class="studio-mini">
                    <button type="button" class="studio-mini-total" data-open-summary aria-expanded="false">
                        <small>Sizes <span data-sizes-line></span></small>
                        <strong data-total></strong>
                    </button>
                    <button type="button" class="studio-add" data-add-look>Add the look</button>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($isHome || $isFull): ?>
    <aside class="studio-summary" aria-label="Your look">
        <header>
            <div>
                <p>Your look</p>
                <h3 data-look-name>Composing…</h3>
            </div>
            <button type="button" class="studio-summary-close" data-close-summary aria-label="Close details">&times;</button>
        </header>

        <ol>
            <?php foreach ($labels as $slot => $label): ?>
                <li data-piece="<?= $slot ?>">
                    <div class="piece-head">
                        <span><?= $label ?></span>
                        <span data-piece-stock></span>
                    </div>
                    <div class="piece-line">
                        <a href="#" data-piece-name></a>
                        <strong data-piece-price></strong>
                    </div>
                    <div class="piece-sizes" role="group" aria-label="<?= $label ?> size"></div>
                </li>
            <?php endforeach; ?>
        </ol>

        <footer>
            <div class="studio-total"><span>The look</span><strong data-total></strong></div>
            <button type="button" class="studio-add" data-add-look>Add the look</button>
            <button type="button" class="studio-save" data-save-look>Save the look</button>
        </footer>
    </aside>
    <?php endif; ?>

    <noscript><p class="studio-noscript">The Style Studio needs JavaScript. You can still <a href="/shop#catalogue">browse the full catalogue</a>.</p></noscript>
    <script type="application/json" data-studio-json><?= json_encode($studioData, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
</section>
