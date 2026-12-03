<?= $this->extend('layouts/studio_fullscreen') ?>
<?= $this->section('content') ?>

<h1 class="fox-sr">FOX Style Studio</h1>

<?= view('style-studio/widget', ['studioData' => $studioData, 'isLoggedIn' => (bool) $customerUser, 'context' => 'full'], ['saveData' => false]) ?>

<?php if ($notice): ?>
    <div class="studio-notice" role="status">
        <p><?= esc($notice['text']) ?></p>
        <a href="<?= esc($notice['href'], 'attr') ?>"><?= esc($notice['link']) ?></a>
        <button type="button" onclick="this.parentNode.remove()" aria-label="Dismiss">&times;</button>
    </div>
<?php endif; ?>

<?= $this->endSection() ?>
