<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>
<section class="fox-section surface-ivory">
    <div class="container" style="max-width:820px;">
        <span class="eyebrow"><?= esc($page['eyebrow']) ?></span>
        <h1 class="section-title"><?= esc($page['title']) ?></h1>
        <p style="font-family:var(--font-display);font-size:1.65rem;color:var(--fox-bronze);margin-bottom:2rem;">
            <?= esc($page['lead']) ?>
        </p>
        <div style="font-size:1.02rem;line-height:1.85;color:#2E2B25;">
            <?= nl2br(esc($page['body'])) ?>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
