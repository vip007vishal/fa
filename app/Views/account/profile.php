<?= $this->extend('account/shell') ?>
<?= $this->section('account') ?>

<header class="page-head"><h1 class="display">My profile</h1></header>

<dl class="acc-facts">
    <div><dt>Email</dt><dd><?= esc($user['email']) ?><?= $user['email_verified_at'] ? ' (verified)' : '' ?></dd></div>
    <div><dt>Client since</dt><dd><?= $user['created_at'] ? esc(date('d F Y', strtotime($user['created_at']))) : '—' ?></dd></div>
    <div><dt>Account status</dt><dd><?= esc(ucfirst($user['status'])) ?></dd></div>
</dl>

<section class="acc-block">
    <h2 class="sub">Your details</h2>
    <?php if (session('errors')): ?>
        <div class="notice is-error" role="alert"><?= implode('<br>', array_map('esc', (array) session('errors'))) ?></div>
    <?php endif; ?>
    <form method="post" action="/account/profile" class="form-grid acc-form">
        <?= csrf_field() ?>
        <label class="field is-half"><span>Full name</span><input type="text" name="name" value="<?= esc(old('name') ?? $user['name']) ?>" required maxlength="120" autocomplete="name"></label>
        <label class="field is-half"><span>Phone</span><input type="tel" name="phone" value="<?= esc(old('phone') ?? $user['phone']) ?>" required maxlength="20" autocomplete="tel"></label>
        <label class="field"><span>Email</span><input type="email" value="<?= esc($user['email']) ?>" readonly aria-describedby="email-hint">
            <small class="hint" id="email-hint">Your sign-in email is protected. Contact the concierge if it needs to change.</small></label>
        <div class="field"><button type="submit" class="fox-btn">Save details</button></div>
    </form>
</section>

<section class="acc-block" id="password">
    <h2 class="sub">Change password</h2>
    <?php if (session('passwordErrors')): ?>
        <div class="notice is-error" role="alert"><?= implode('<br>', array_map('esc', (array) session('passwordErrors'))) ?></div>
    <?php endif; ?>
    <form method="post" action="/account/password" class="form-grid acc-form">
        <?= csrf_field() ?>
        <label class="field"><span>Current password</span><input type="password" name="current_password" required autocomplete="current-password"></label>
        <label class="field is-half"><span>New password</span><input type="password" name="new_password" required minlength="8" maxlength="72" autocomplete="new-password"></label>
        <label class="field is-half"><span>Confirm new password</span><input type="password" name="confirm_password" required minlength="8" maxlength="72" autocomplete="new-password"></label>
        <div class="field"><button type="submit" class="fox-btn">Change password</button></div>
    </form>
</section>

<?= $this->endSection() ?>
