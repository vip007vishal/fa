<?= $this->extend('account/shell') ?>
<?= $this->section('account') ?>

<?php
$value = static fn (string $key, string $default = '') => old($key) ?? ($editing[$key] ?? $default);
$autocomplete = ['full_name' => 'name', 'phone' => 'tel', 'address_line1' => 'address-line1', 'address_line2' => 'address-line2', 'city' => 'address-level2', 'state' => 'address-level1', 'pin_code' => 'postal-code', 'country' => 'country-name'];
$half = ['label', 'full_name', 'phone', 'city', 'state', 'pin_code', 'country'];
?>

<header class="page-head"><h1 class="display">My addresses</h1></header>

<?php if (! $addresses): ?>
    <div class="acc-empty"><p>No saved address yet. Add one below and it will be offered at checkout.</p></div>
<?php else: ?>
    <div>
        <?php foreach ($addresses as $ad): $id = (int) $ad['id']; ?>
            <article class="acc-address">
                <div>
                    <strong><?= esc($ad['label']) ?></strong><?php if ($ad['is_default']): ?> <span class="status">Default</span><?php endif; ?>
                    <p><?= esc($ad['full_name']) ?> &middot; <?= esc($ad['phone']) ?><br>
                        <?= esc(implode(', ', array_filter([$ad['address_line1'], $ad['address_line2'], $ad['city'], $ad['state']]))) ?> <?= esc($ad['pin_code']) ?>, <?= esc($ad['country']) ?></p>
                </div>
                <div class="acc-actions">
                    <a href="/account/addresses?edit=<?= $id ?>#address-form">Edit</a>
                    <?php if (! $ad['is_default']): ?>
                        <form method="post" action="/account/addresses/<?= $id ?>/default"><?= csrf_field() ?><button type="submit">Make default</button></form>
                    <?php endif; ?>
                    <form method="post" action="/account/addresses/<?= $id ?>/delete" onsubmit="return confirm('Delete this address?')"><?= csrf_field() ?><button type="submit" class="is-danger">Delete</button></form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<section class="acc-block" id="address-form">
    <header><h2 class="sub"><?= $editing ? 'Edit address' : 'Add an address' ?></h2><?php if ($editing): ?><a href="/account/addresses">Cancel</a><?php endif; ?></header>
    <?php if (session('errors')): ?>
        <div class="notice is-error" role="alert"><?= implode('<br>', array_map('esc', (array) session('errors'))) ?></div>
    <?php endif; ?>
    <form method="post" action="/account/addresses<?= $editing ? '/' . (int) $editing['id'] : '' ?>" class="form-grid acc-form">
        <?= csrf_field() ?>
        <?php foreach (\App\Services\AddressService::FIELDS as $key => [$label, $required, $max]): ?>
            <label class="field<?= in_array($key, $half, true) ? ' is-half' : '' ?>">
                <span><?= $label ?><?= $required ? '' : ' <small class="muted">(optional)</small>' ?></span>
                <input type="<?= $key === 'phone' ? 'tel' : 'text' ?>" name="<?= $key ?>" value="<?= esc($value($key, $key === 'country' ? 'India' : '')) ?>"
                    maxlength="<?= $max ?>"<?= $required ? ' required' : '' ?><?= isset($autocomplete[$key]) ? ' autocomplete="' . $autocomplete[$key] . '"' : '' ?><?= $key === 'label' ? ' placeholder="Home, Office"' : '' ?>>
            </label>
        <?php endforeach; ?>
        <?php if (! ($editing && $addresses && (int) $addresses[0]['id'] === (int) $editing['id'])): ?>
            <label class="filters-check"><input type="checkbox" name="is_default" value="1" <?= old('is_default') ? 'checked' : '' ?>> Use as my default address</label>
        <?php endif; ?>
        <div class="field"><button type="submit" class="fox-btn"><?= $editing ? 'Save changes' : 'Add address' ?></button></div>
    </form>
</section>

<?= $this->endSection() ?>
