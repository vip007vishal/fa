<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>
<section class="page auth">
    <figure><img src="/assets/images/homepage/collection-intro.jpg" alt="" loading="lazy"></figure>
    <div class="auth-form">
        <h1 class="display">Create an account</h1>
        <?php if ($errs = session()->getFlashdata('errors')): ?>
            <div class="notice is-error" role="alert"><?php foreach ($errs as $e): ?><div><?= esc($e) ?></div><?php endforeach; ?></div>
        <?php endif; ?>
        <form method="post" action="/account/register" class="form-grid">
            <?= csrf_field() ?>
            <label class="field"><span>Full name</span><input type="text" name="name" autocomplete="name" required value="<?= esc(old('name')) ?>"></label>
            <label class="field"><span>Email address</span><input type="email" name="email" autocomplete="email" required value="<?= esc(old('email')) ?>"></label>
            <label class="field"><span>Phone number</span><input type="tel" name="phone" autocomplete="tel" required value="<?= esc(old('phone')) ?>"></label>
            <label class="field"><span>Password (at least 8 characters)</span><input type="password" name="password" autocomplete="new-password" required minlength="8"></label>
            <div class="field"><button type="submit" class="fox-btn is-block">Create account</button></div>
        </form>
        <p>Already registered? <a href="/account/login">Sign in</a></p>
    </div>
</section>
<?= $this->endSection() ?>
