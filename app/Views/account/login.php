<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>
<section class="page auth">
    <figure><img src="/assets/images/homepage/hero-editorial.jpg" alt="" loading="lazy"></figure>
    <div class="auth-form">
        <h1 class="display">Sign in</h1>
        <form method="post" action="/account/login" class="form-grid">
            <?= csrf_field() ?>
            <label class="field"><span>Email address</span><input type="email" name="email" autocomplete="email" required value="<?= esc(old('email')) ?>"></label>
            <label class="field"><span>Password</span><input type="password" name="password" autocomplete="current-password" required></label>
            <div class="field"><button type="submit" class="fox-btn is-block">Sign in</button></div>
        </form>
        <p>New here? <a href="/account/register">Create an account</a></p>
        <div class="auth-admin-portal">
            <span>Administrator?</span>
            <a href="/admin/login">Sign in to the admin portal</a>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
