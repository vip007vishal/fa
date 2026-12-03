<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>
<section class="page">
    <div class="container">
        <header class="page-head"><h1 class="display">Collections</h1><p>Edits of the catalogue, gathered around a palette or a way of dressing.</p></header>
        <div class="collections">
            <?php foreach ($collections as $c): ?>
                <?php $banner = $c['banner_image'] ?: '/assets/images/homepage/collection-intro.jpg'; ?>
                <a href="/collections/<?= esc($c['slug']) ?>" class="<?= str_contains($banner, '/garments/') ? 'is-cutout' : '' ?>">
                    <span><img src="<?= esc($banner) ?>" alt="" loading="lazy"></span>
                    <h2><?= esc($c['name']) ?></h2>
                    <p><?= esc($c['subtitle']) ?></p>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
