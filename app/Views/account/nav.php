<?php
$name = trim((string) ($customerUser['name'] ?? ''));
$initials = implode('', array_map(static fn ($part) => mb_substr($part, 0, 1), array_slice(preg_split('/\s+/', $name) ?: [], 0, 2)));
$links = [
    'overview'  => ['/account', 'Overview'],
    'profile'   => ['/account/profile', 'My Profile'],
    'addresses' => ['/account/addresses', 'My Addresses'],
    'orders'    => ['/account/orders', 'My Orders'],
    'looks'     => ['/account/looks', 'Saved Looks'],
    'wishlist'  => ['/wishlist', 'Wishlist'],
];
?>
<aside class="acc-side">
    <div class="acc-id">
        <span class="acc-avatar" aria-hidden="true"><?= esc($initials) ?></span>
        <div><strong><?= esc($name) ?></strong><small><?= esc($customerUser['email'] ?? '') ?></small></div>
    </div>
    <nav class="acc-nav" aria-label="Account">
        <?php foreach ($links as $key => [$href, $label]): ?>
            <a href="<?= $href ?>"<?= $accountSection === $key ? ' aria-current="page"' : '' ?>><?= $label ?></a>
        <?php endforeach; ?>
        <a href="/account/logout" class="is-out">Sign Out</a>
    </nav>
</aside>
