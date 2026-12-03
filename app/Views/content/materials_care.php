<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>
<?php $link = static fn (array $cats) => implode(', ', array_map(static fn ($slug, $name) => '<a href="/category/' . esc($slug, 'url') . '">' . esc($name) . '</a>', array_keys($cats), $cats)); ?>
<article class="page ed">
    <div class="container ed-wrap">
        <?= view('content/head', [
            'eyebrow' => 'Materials & Care',
            'heading' => 'Keep the pieces you <em>keep wearing</em>',
            'lead'    => 'Start with the care note on the product page and the label sewn into the piece. They take priority over any general advice.',
            'image'   => '/assets/images/homepage/collection-intro.jpg',
            'alt'     => 'Ivory overshirt worn with dark pleated trousers',
            'focus'   => '50% 18%',
        ]) ?>

        <section aria-labelledby="care-title">
            <h2 class="sub" id="care-title">Care notes in the current collection</h2>
            <?php if ($care): ?>
                <ul class="ed-care">
                    <?php foreach ($care as $instruction => $categories): ?>
                        <li><p><?= esc($instruction) ?></p><span>Appears on pieces in <?= $link($categories) ?></span></li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>No care notes have been published yet. Follow the sewn-in label, or ask the concierge.</p>
            <?php endif; ?>
        </section>

        <section class="ed-section" aria-labelledby="materials-title">
            <h2 class="sub" id="materials-title">Materials and fabrics</h2>
            <?php if ($materials): ?>
                <dl class="ed-terms">
                    <?php foreach ($materials as $name => $info): ?>
                        <div><dt><?= esc($name) ?></dt><dd>Used in <?= $link($info['categories']) ?>.<?php foreach ($info['care'] ?? [] as $note): ?> <?= esc($note) ?><?php endforeach; ?></dd></div>
                    <?php endforeach; ?>
                </dl>
            <?php else: ?>
                <p>Material and fabric details have not been published for the current pieces yet. Check the label when your piece arrives, or ask the concierge before ordering if a particular fibre matters to you. We do not give washing advice for a material that has not been identified.</p>
            <?php endif; ?>
        </section>

        <section class="ed-section prose" aria-labelledby="general-title">
            <h2 class="sub" id="general-title">General habits</h2>
            <h3>Read the washing label</h3>
            <p>It states whether a piece can be washed, dry cleaned, ironed or steamed. When the label and your instinct disagree, follow the label. If there is no label or it is unclear, ask before cleaning.</p>
            <h3>Storage</h3>
            <p>Put pieces away clean and completely dry, somewhere ventilated and out of direct sunlight. Give structured jackets a shaped hanger; folding knitwear helps it keep its shape.</p>
            <h3>Gentle steaming</h3>
            <p>Where the label allows it, steam can relax creases with less pressure than an iron. Test on a hidden area, keep the steamer moving and let the piece dry before wearing or storing it.</p>
            <h3>Footwear</h3>
            <p>Remove surface dust with a soft dry cloth, let shoes air between wears and keep them away from direct heat. Check the material before applying any cream, spray or water.</p>
            <?= view('content/concierge', ['text' => 'Unsure how to treat a piece? Send us its style code.']) ?>
        </section>

        <?= view('content/related', ['links' => ['tailoring', 'size', 'faq', 'shop']]) ?>
    </div>
</article>
<?= $this->endSection() ?>
