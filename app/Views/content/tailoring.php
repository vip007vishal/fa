<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>
<article class="page ed">
    <div class="container ed-wrap">
        <?= view('content/head', [
            'eyebrow' => 'Tailoring & Fit',
            'heading' => 'Fit is how a piece <em>lives</em> with you.',
            'lead'    => 'A size gets a garment on. Fit decides how it hangs, how you move in it and what it sits well beside.',
            'image'   => '/assets/images/homepage/hero-editorial.jpg',
            'alt'     => 'Dark buttoned shirt worn with pleated grey trousers',
            'focus'   => '76% 10%',
        ]) ?>

        <div class="ed-cols">
            <nav class="ed-index" aria-label="On this page">
                <a href="#philosophy">Philosophy of fit</a>
                <a href="#silhouettes">Silhouettes</a>
                <a href="#fits">Relaxed, regular, tailored</a>
                <a href="#size">Choosing a size</a>
                <a href="#pieces">Product fit notes</a>
                <a href="#measure">Measuring yourself</a>
                <a href="#styling">Styling &amp; concierge</a>
            </nav>

            <div class="prose">
                <section id="philosophy">
                    <h2 class="sub">The philosophy of fit</h2>
                    <p>Good fit is quiet. Shoulders sit where yours do, fabric falls without pulling, and you can sit, reach and walk without rearranging anything. Which cut achieves that depends on your proportions and on how you like clothes to feel, so no single fit is the correct one.</p>
                </section>

                <section id="silhouettes">
                    <h2 class="sub">Understanding silhouettes</h2>
                    <p>A silhouette is the outline of the whole outfit. A useful starting point is contrast: a fuller top over a narrow trouser or skirt, or a close top over a wide leg. Matching volumes also works, but reads more deliberate. Footwear finishes the line, so check the hem against the shoe you expect to wear.</p>
                </section>

                <section id="fits">
                    <h2 class="sub">Relaxed, regular and tailored</h2>
                    <p>These are general terms; the exact room in each differs from piece to piece.</p>
                    <dl class="ed-terms">
                        <div><dt>Relaxed fit</dt><dd>Extra room through the body, shoulder or leg. Soft and easy, and comfortable over layers. If you want less volume, ask before sizing down, because the shoulder and length change too.</dd></div>
                        <div><dt>Regular fit</dt><dd>Follows the body with moderate ease: neither close nor loose. The most forgiving choice when you are unsure.</dd></div>
                        <div><dt>Tailored fit</dt><dd>Shaped closer through chest, waist or hip, with a defined line. Leaves less room for heavy layers, so measure carefully.</dd></div>
                    </dl>
                </section>

                <section id="size">
                    <h2 class="sub">Choosing the right size</h2>
                    <ol>
                        <li>Take your measurements (below).</li>
                        <li>Compare them with a similar garment you already own and like, laid flat.</li>
                        <li>Open the product page to see which sizes that piece is offered in and which are available.</li>
                        <li>If you fall between sizes, decide how you want it to feel and <a href="/contact">ask the concierge</a> about that specific piece.</li>
                    </ol>
                    <p><a class="fox-link" href="/size-guide">Open the size guide</a></p>
                </section>

                <section id="pieces">
                    <h2 class="sub">Product-specific fit information</h2>
                    <?php if ($fits): ?>
                        <p>Fit as recorded for pieces in the current collection:</p>
                        <?php foreach ($fits as $fit => $pieces): ?>
                            <h3><?= esc($fit) ?></h3>
                            <ul class="ed-pieces">
                                <?php foreach ($pieces as $piece): ?>
                                    <li><a href="/product/<?= esc($piece['slug'], 'url') ?>"><?= esc($piece['name']) ?></a><?php $cloth = trim(($piece['fabric'] ?? '') ?: ($piece['material'] ?? '')); ?><?= $cloth !== '' ? ' <span>' . esc($cloth) . '</span>' : '' ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>Individual fit notes have not been published for the current pieces yet. Where a piece has a recorded fit, fabric or care note, it appears on its product page. For anything not listed there, please confirm with the concierge before ordering.</p>
                    <?php endif; ?>
                </section>

                <section id="measure">
                    <h2 class="sub">Measuring yourself</h2>
                    <p>Use a soft tape over light clothing, keep it level and snug without pulling, and note each figure in centimetres or inches. For tops, measure chest, shoulder width and sleeve length; for bottoms, waist, hip and inseam; for shoes, foot length.</p>
                    <p><a class="fox-link" href="/size-guide#measure">Step-by-step measuring</a></p>
                </section>

                <section id="styling">
                    <h2 class="sub">Personal styling assistance</h2>
                    <p>The <a href="/style-studio">Style Studio</a> lets you place a top, a bottom and footwear side by side before deciding. It previews how pieces look together; it does not predict how they will fit you.</p>
                    <p>If you need alterations or a particular fit service, please confirm with the concierge what is possible. Do not assume it is included with an order.</p>
                    <?= view('content/concierge', ['text' => 'Tell us the piece, your usual size and your measurements.']) ?>
                </section>
            </div>
        </div>

        <?= view('content/related', ['links' => ['size', 'care', 'studio', 'contact']]) ?>
    </div>
</article>
<?= $this->endSection() ?>
