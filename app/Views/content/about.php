<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>
<article class="page ed">
    <div class="container ed-wrap">
        <?= view('content/head', [
            'eyebrow' => 'The house',
            'heading' => 'Wear your <em>own story</em>',
            'lead'    => 'FOX APPARELS is built around a wardrobe you actually live in: clean tailoring, soft knitwear and footwear with a point of view.',
            'image'   => '/assets/images/homepage/shop-the-look.jpg',
            'alt'     => 'A man in layered neutral clothing standing in a courtyard',
            'focus'   => '60% 30%',
        ]) ?>

        <div class="ed-pair prose">
            <section>
                <h2 class="sub">A wardrobe, not a costume</h2>
                <p>We think a piece earns its place when it can be worn more than one way. That is why we want each piece to sit comfortably next to others, so what you add works with what you already have.</p>
            </section>
            <section>
                <h2 class="sub">Tailoring in everyday life</h2>
                <p>Tailoring need not be formal. A structured jacket over soft knitwear, or a pleated trouser with a simple shirt, brings shape to an ordinary day without asking for an occasion. Our <a href="/tailoring">fit guide</a> explains how the cuts differ.</p>
            </section>
        </div>

        <section class="ed-section" aria-labelledby="three-title">
            <h2 class="sub" id="three-title">Three pieces, one look</h2>
            <ol class="ed-three">
                <li><strong>The top</strong><span>A jacket, knit or shirt sets the tone.</span></li>
                <li><strong>The bottom</strong><span>Trousers or a skirt give the line.</span></li>
                <li><strong>The footwear</strong><span>The shoe decides where the look can go.</span></li>
            </ol>
        </section>

        <section class="ed-section ed-feature">
            <div>
                <p class="fox-label">The Style Studio</p>
                <h2 class="display">Try the combination <em>first</em></h2>
                <p>The Studio puts all three side by side, using pieces from the shop. Swipe each row, lock what you love, shuffle the rest, then add the look to your bag or save it to your account.</p>
                <div class="actions">
                    <a class="fox-btn" href="/style-studio">Open the Style Studio</a>
                    <a class="fox-link" href="/shop">Browse the shop</a>
                </div>
            </div>
        </section>

        <?= view('content/related', ['links' => ['tailoring', 'care', 'faq', 'contact']]) ?>
    </div>
</article>
<?= $this->endSection() ?>
