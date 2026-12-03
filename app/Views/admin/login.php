<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Sign In — FOX APPARELS</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Manrope:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/fox-admin.css">
</head>
<body style="margin:0;min-height:100vh;background:#111210;color:#F5F2EA;display:flex;align-items:center;justify-content:center;font-family:'Manrope',sans-serif;">

<div style="width:min(420px,92vw);background:#171715;border:1px solid #33342F;padding:2.5rem;">
    <div style="text-align:center;margin-bottom:2rem;">
        <div style="width:42px;height:42px;margin:0 auto 0.75rem;color:#C3AE7D;"><?= fox_emblem_svg('', '#C3AE7D') ?></div>
        <div style="font-family:'Cormorant Garamond',serif;font-size:1.75rem;letter-spacing:0.2em;">FOX APPARELS</div>
        <div style="font-size:0.72rem;letter-spacing:0.18em;text-transform:uppercase;color:#C3AE7D;">Administration</div>
    </div>

    <?php if (session()->getFlashdata('error')): ?>
        <div style="background:#7A2318;border:1px solid #C95B4B;padding:0.75rem;margin-bottom:1rem;font-size:0.85rem;">
            <?= esc(session()->getFlashdata('error')) ?>
        </div>
    <?php endif; ?>

    <form method="post" action="/admin/login" style="display:grid;gap:1.1rem;">
        <?= csrf_field() ?>
        <div>
            <label style="display:block;font-size:0.72rem;letter-spacing:0.14em;text-transform:uppercase;color:#DCDAD1;margin-bottom:0.35rem;">Admin Email</label>
            <input type="email" name="email" class="adm-input" required value="<?= esc(old('email')) ?>">
        </div>
        <div>
            <label style="display:block;font-size:0.72rem;letter-spacing:0.14em;text-transform:uppercase;color:#DCDAD1;margin-bottom:0.35rem;">Password</label>
            <input type="password" name="password" class="adm-input" required>
        </div>
        <button type="submit" class="adm-btn adm-btn-gold" style="width:100%;justify-content:center;padding:0.85rem;">Sign In</button>
    </form>
</div>

</body>
</html>
