<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>
<section class="fox-section surface-obsidian">
    <div class="container">
        <span class="eyebrow">CURATED EDITS</span>
        <h1 class="section-title">Collections</h1>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:2rem;margin-top:2.5rem;">
            <?php foreach ($collections as $c): ?>
                <a href="/collections/<?= esc($c['slug']) ?>" style="display:block;border:1px solid var(--fox-border-dark);background:var(--fox-charcoal);overflow:hidden;">
                    <div style="aspect-ratio:4/5;overflow:hidden;">
                        <img src="<?= esc($c['banner_image'] ?: '/assets/images/homepage/collection-intro.jpg') ?>" alt="<?= esc($c['name']) ?>" style="width:100%;height:100%;object-fit:cover;">
                    </div>
                    <div style="padding:1.5rem;">
                        <h2 style="font-family:var(--font-display);font-size:1.85rem;margin:0 0 0.4rem;"><?= esc($c['name']) ?></h2>
                        <p style="color:var(--fox-stone);margin:0;font-size:0.9rem;"><?= esc($c['subtitle']) ?></p>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
