<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<div class="adm-head">
    <h1>Restock <?= esc($product['name']) ?></h1>
    <a href="/admin/products" class="adm-btn">Back to products</a>
</div>

<form method="post" action="/admin/products/<?= (int) $product['id'] ?>/restock" class="adm-card" id="adm-restock">
    <?= csrf_field() ?>
    <div class="adm-filters">
        <label>Movement
            <select name="movement_type" class="adm-select">
                <option value="addition">New stock received</option>
                <option value="return_restock">Customer return</option>
            </select>
        </label>
        <label>Reason <input type="text" name="reason" class="adm-input" maxlength="255" placeholder="Supplier delivery" value="<?= esc(old('reason') ?? '') ?>"></label>
        <label>Same quantity for ticked rows <input type="number" min="0" class="adm-input" data-fill-value></label>
        <button type="button" class="adm-btn" data-fill>Fill ticked rows</button>
    </div>

    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead>
                <tr>
                    <th><input type="checkbox" data-check-all aria-label="Tick every variant"></th>
                    <th>Variant</th><th>SKU</th><th class="num">On hand</th><th class="num">Reserved</th><th class="num">Available</th><th>Add units</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($variants as $v): $id = (int) $v['id']; ?>
                    <tr>
                        <td><input type="checkbox" data-row-check aria-label="Tick <?= esc($v['colour_name'] . ' ' . $v['size_name'], 'attr') ?>"></td>
                        <td><?= esc($v['colour_name']) ?> / <?= esc($v['size_name']) ?><?= $v['is_active'] ? '' : ' <span class="adm-badge">Inactive</span>' ?></td>
                        <td><code><?= esc($v['sku']) ?></code></td>
                        <td class="num"><?= (int) $v['stock_on_hand'] ?></td>
                        <td class="num"><?= (int) $v['reserved_stock'] ?></td>
                        <td class="num"><?= max(0, (int) $v['stock_on_hand'] - (int) $v['reserved_stock']) ?></td>
                        <td><input type="number" min="0" step="1" name="quantity[<?= $id ?>]" class="adm-input adm-qty" value="<?= esc(old('quantity.' . $id) ?? '') ?>" aria-label="Units to add"></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <button type="submit" class="adm-btn adm-btn-primary">Add stock</button>
</form>

<?= $this->endSection() ?>
