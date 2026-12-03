<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>
<?php
$groups = [
    'tops'     => ['Tops', 'Jackets, knitwear and shirts', 'Letter sizes'],
    'bottoms'  => ['Bottoms', 'Trousers and skirts', 'Waist size, inches'],
    'footwear' => ['Footwear', 'Shoes', 'UK sizing'],
];
$measures = [
    ['Chest', 'cm / in', 'Around the fullest part of your chest, under the arms, tape level across the back. Breathe normally.'],
    ['Shoulder width', 'cm / in', 'Across your upper back, from the edge of one shoulder to the edge of the other.'],
    ['Sleeve length', 'cm / in', 'From the shoulder edge, down the slightly bent arm, to the wrist bone.'],
    ['Waist', 'cm / in', 'Around your natural waist, the narrowest part of the torso. For low-rise cuts, also measure where the waistband will sit.'],
    ['Hip', 'cm / in', 'Around the fullest part of the hips and seat, feet together.'],
    ['Inseam', 'cm / in', 'From the top of the inner leg to where you want the hem. Measuring a well-fitting pair laid flat is often easier.'],
    ['Foot length', 'cm / in', 'Stand on paper, mark the heel and longest toe, and measure between the marks. Measure both feet and use the longer one.'],
];
?>
<article class="page ed">
    <div class="container ed-wrap">
        <?= view('content/head', [
            'eyebrow' => 'Size & Fit Guide',
            'heading' => 'Find your <em>size</em>',
            'lead'    => 'The sizes we offer, and how to take the measurements that help you choose between them.',
        ]) ?>

        <section aria-labelledby="sizes-title">
            <h2 class="sub" id="sizes-title">Available sizes</h2>
            <div class="ed-sizes">
                <?php foreach ($groups as $key => [$name, $covers, $unit]): if (empty($sizes[$key])) { continue; } ?>
                    <div class="ed-size-block">
                        <h3><?= esc($name) ?></h3>
                        <p><?= esc($covers) ?> &middot; <?= esc($unit) ?></p>
                        <ul aria-label="<?= esc($name) ?> sizes">
                            <?php foreach ($sizes[$key] as $size): ?><li><?= esc($size['name']) ?></li><?php endforeach; ?>
                        </ul>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="muted">Not every piece is made in every size. The product page shows the sizes and availability for that piece.</p>
        </section>

        <section id="measure" class="ed-section" aria-labelledby="measure-title">
            <h2 class="sub" id="measure-title">How to measure</h2>
            <p>Use a soft measuring tape over light clothing. Keep it level and snug, not tight. Write down each figure with its unit.</p>
            <dl class="ed-measures">
                <?php foreach ($measures as [$name, $unit, $how]): ?>
                    <div><dt><?= esc($name) ?> <small><?= $unit ?></small></dt><dd><?= esc($how) ?></dd></div>
                <?php endforeach; ?>
            </dl>
        </section>

        <section class="ed-section prose" aria-labelledby="compare-title">
            <h2 class="sub" id="compare-title">Comparing with a size chart</h2>
            <p>We have not published garment measurement charts yet, so this page lists size names only. To compare, ask the concierge for the measurements of the specific piece, then:</p>
            <ol>
                <li>Check whether the figures given are body measurements or garment measurements. A garment is usually larger than the body it fits, by an amount that depends on the cut.</li>
                <li>Compare like with like, in the same unit.</li>
                <li>Match the measurement that matters most first: chest or shoulder for jackets, waist or hip for trousers and skirts, foot length for shoes.</li>
            </ol>
            <?= view('content/concierge', ['text' => 'Ask for measurements of a specific piece before you order.']) ?>
        </section>

        <?= view('content/related', ['links' => ['tailoring', 'care', 'returns', 'faq']]) ?>
    </div>
</article>
<?= $this->endSection() ?>
