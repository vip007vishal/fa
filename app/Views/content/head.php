<?php /* Editorial page opening: eyebrow, heading, lead, optional photograph. */ ?>
<header class="ed-head<?= empty($image) ? '' : ' has-photo' ?>">
    <div class="ed-head-copy">
        <p class="fox-label"><?= esc($eyebrow) ?></p>
        <h1 class="display"><?= $heading /* trusted markup written in the view */ ?></h1>
        <p class="ed-lead"><?= esc($lead) ?></p>
    </div>
    <?php if (! empty($image)): ?>
        <figure><img src="<?= esc($image) ?>" alt="<?= esc($alt ?? '') ?>" style="object-position:<?= esc($focus ?? '50% 20%', 'attr') ?>"></figure>
    <?php endif; ?>
</header>
