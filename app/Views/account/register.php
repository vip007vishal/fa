<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>
<section class="fox-section surface-obsidian">
    <div class="container" style="max-width:520px;">
        <span class="eyebrow">MEMBERSHIP</span>
        <h1 class="section-title">Create Account</h1>
        <?php if ($errs = session()->getFlashdata('errors')): ?>
            <div style="background:#3A1D19;border:1px solid #C95B4B;padding:1rem;margin-bottom:1.25rem;">
                <?php foreach ($errs as $e): ?><div><?= esc($e) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>
        <form method="post" action="/account/register" style="display:grid;gap:1.15rem;">
            <?= csrf_field() ?>
            <div>
                <label style="display:block;font-size:0.75rem;letter-spacing:0.14em;text-transform:uppercase;margin-bottom:0.4rem;">Full Name</label>
                <input type="text" name="name" class="fox-input" required value="<?= esc(old('name')) ?>">
            </div>
            <div>
                <label style="display:block;font-size:0.75rem;letter-spacing:0.14em;text-transform:uppercase;margin-bottom:0.4rem;">Email Address</label>
                <input type="email" name="email" class="fox-input" required value="<?= esc(old('email')) ?>">
            </div>
            <div>
                <label style="display:block;font-size:0.75rem;letter-spacing:0.14em;text-transform:uppercase;margin-bottom:0.4rem;">Phone Number</label>
                <input type="tel" name="phone" class="fox-input" required value="<?= esc(old('phone')) ?>">
            </div>
            <div>
                <label style="display:block;font-size:0.75rem;letter-spacing:0.14em;text-transform:uppercase;margin-bottom:0.4rem;">Password (min 8 characters)</label>
                <input type="password" name="password" class="fox-input" required minlength="8">
            </div>
            <button type="submit" class="btn-fox btn-fox-gold" style="width:100%;">Register</button>
        </form>
        <p style="margin-top:1.5rem;color:var(--fox-stone);font-size:0.9rem;">
            Already registered? <a href="/account/login" style="color:var(--fox-gold-light);text-decoration:underline;">Sign in</a>
        </p>
    </div>
</section>
<?= $this->endSection() ?>
