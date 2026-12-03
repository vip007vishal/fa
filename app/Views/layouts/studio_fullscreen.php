<!DOCTYPE html>
<html lang="en" class="studio-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#F5F2EA">
    <title><?= esc($pageTitle ?? 'FOX Style Studio') ?></title>
    <meta name="description" content="Compose a three-piece outfit from real FOX APPARELS pieces in the full-screen Style Studio.">
    <meta name="csrf-token" content="<?= esc(csrf_hash()) ?>">
    <link rel="canonical" href="<?= esc(current_url()) ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;0,600;1,300;1,400&family=Manrope:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="/assets/css/fox-design.css?v=6">
    <link rel="stylesheet" href="/assets/css/fox-studio.css?v=7">
</head>
<body class="studio-full">

<main id="fox-main">
    <?= $this->renderSection('content') ?>
</main>

<?= view('partials/cart_drawer', ['cartSummary' => $cartSummary ?? []]) ?>

<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<script src="/assets/js/fox-select.js?v=6"></script>
<script src="/assets/js/fox-app.js?v=6"></script>
<script src="/assets/js/fox-reel.js?v=6"></script>
<script src="/assets/js/fox-studio.js?v=6"></script>
</body>
</html>
