<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>
<section class="fox-section surface-obsidian">
    <div class="container" style="max-width:480px;">
        <span class="eyebrow">CLIENT ACCOUNT</span>
        <h1 class="section-title">Sign In</h1>
        <form method="post" action="/account/login" style="display:grid;gap:1.15rem;">
            <?= csrf_field() ?>
            <div>
                <label style="display:block;font-size:0.75rem;letter-spacing:0.14em;text-transform:uppercase;margin-bottom:0.4rem;">Email Address</label>
                <input type="email" name="email" class="fox-input" required value="<?= esc(old('email')) ?>">
            </div>
            <div>
                <label style="display:block;font-size:0.75rem;letter-spacing:0.14em;text-transform:uppercase;margin-bottom:0.4rem;">Password</label>
                <input type="password" name="password" class="fox-input" required>
            </div>
            <button type="submit" class="btn-fox btn-fox-gold" style="width:100%;">Sign In</button>
        </form>
        <p style="margin-top:1.5rem;color:var(--fox-stone);font-size:0.9rem;">
            New to FOX APPARELS? <a href="/account/register" style="color:var(--fox-gold-light);text-decoration:underline;">Create an account</a>
        </p>
    </div>
</section>
<?= $this->endSection() ?>
