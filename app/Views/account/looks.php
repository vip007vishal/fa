<?= $this->extend('account/shell') ?>
<?= $this->section('account') ?>

<header class="page-head">
    <h1 class="display">Saved looks</h1>
    <p>Outfits you saved in the Style Studio, with the sizes you chose.</p>
</header>

<?php if (! $looks): ?>
    <div class="blank"><p>No saved looks yet.</p><a href="/style-studio" class="fox-btn">Open the Style Studio</a></div>
<?php else: ?>
    <?= view('account/look_cards', ['looks' => $looks], ['saveData' => false]) ?>
<?php endif; ?>

<?= $this->endSection() ?>
