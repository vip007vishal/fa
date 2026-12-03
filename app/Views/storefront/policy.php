<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>
<section class="page">
    <div class="container page-narrow prose">
        <p class="fox-label"><?= esc($page['eyebrow']) ?></p>
        <h1 class="display"><?= esc($page['title']) ?></h1>
        <p class="lead"><?= esc($page['lead']) ?></p>
        <div><?= nl2br(esc($page['body'])) ?></div>
    </div>
</section>
<?= $this->endSection() ?>
