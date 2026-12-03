<?= $this->extend('layouts/storefront') ?>
<?= $this->section('content') ?>
<section class="page">
    <div class="container">
        <div class="acc">
            <?= view('account/nav', ['customerUser' => $customerUser, 'accountSection' => $accountSection], ['saveData' => false]) ?>
            <div class="acc-main">
                <?= $this->renderSection('account') ?>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
