<div class="saved-looks">
    <?php foreach ($looks as $lk): ?>
        <a class="saved-look" href="/style-studio?look=<?= esc($lk['share_code'], 'url') ?>">
            <span class="saved-look-stack">
                <?php foreach ($lk['pieces'] as $piece): ?><img src="<?= esc($piece['image']) ?>" alt="<?= esc($piece['name']) ?>" loading="lazy"><?php endforeach; ?>
            </span>
            <strong><?= esc($lk['title']) ?></strong>
            <?php foreach ($lk['pieces'] as $piece): ?><small><?= esc($piece['name']) ?><?= $piece['size'] ? ', ' . esc($piece['size']) : '' ?></small><?php endforeach; ?>
            <small class="saved-date">Saved <?= esc(date('d M Y', strtotime($lk['created_at']))) ?></small>
            <span class="look-actions">Open in Studio</span>
        </a>
    <?php endforeach; ?>
</div>
