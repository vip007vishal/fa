<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<div style="margin-bottom:1.25rem;">
    <a href="/admin/orders" class="adm-btn adm-btn-sm">&larr; Back to Orders</a>
</div>

<div style="display:grid;grid-template-columns:1.3fr 0.9fr;gap:1.5rem;">
    <div class="adm-card">
        <h2 style="margin-top:0;">Order <?= esc($order['order_reference']) ?></h2>
        <p style="color:var(--adm-muted);">
            Submitted <?= esc(date('d M Y, h:i A', strtotime($order['created_at']))) ?> &middot;
            Current Status: <span class="adm-badge adm-badge-gold"><?= esc($statusLabels[$order['status']] ?? $order['status']) ?></span>
        </p>

        <h3>Delivery Address</h3>
        <p>
            <strong><?= esc($order['customer_name']) ?></strong> (<?= esc($order['customer_email']) ?> / <?= esc($order['customer_phone']) ?>)<br>
            <?= esc($order['shipping_address_line1']) ?><br>
            <?= esc($order['shipping_city']) ?>, <?= esc($order['shipping_state']) ?> — <?= esc($order['shipping_pin_code']) ?>
        </p>

        <h3>Items</h3>
        <table class="adm-table">
            <thead><tr><th>Product</th><th>SKU</th><th>Variant</th><th>Qty</th><th>Line Total</th></tr></thead>
            <tbody>
                <?php foreach ($items as $it): ?>
                    <tr>
                        <td><?= esc($it['product_name']) ?></td>
                        <td><code><?= esc($it['sku']) ?></code></td>
                        <td><?= esc($it['colour_name']) ?> / <?= esc($it['size_name']) ?></td>
                        <td><?= (int) $it['quantity'] ?></td>
                        <td><?= fox_price($it['line_total']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div style="text-align:right;margin-top:1rem;font-size:1.1rem;">
            <strong>Order Total: <?= fox_price($order['total_amount']) ?></strong>
        </div>
    </div>

    <div class="adm-card">
        <h3 style="margin-top:0;">Update Status &amp; Dispatch</h3>
        <form method="post" action="/admin/orders/<?= (int) $order['id'] ?>/status" style="display:grid;gap:0.9rem;">
            <?= csrf_field() ?>
            <div>
                <label>New Status</label>
                <select name="status" class="adm-select">
                    <?php foreach ($statusLabels as $k => $lbl): ?>
                        <option value="<?= esc($k) ?>" <?= ($order['status'] === $k) ? 'selected' : '' ?>><?= esc($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label>Courier Name</label>
                <input type="text" name="courier_name" class="adm-input" value="<?= esc($order['courier_name'] ?? '') ?>">
            </div>
            <div>
                <label>Tracking Number</label>
                <input type="text" name="tracking_number" class="adm-input" value="<?= esc($order['tracking_number'] ?? '') ?>">
            </div>
            <div>
                <label>Tracking URL</label>
                <input type="url" name="tracking_url" class="adm-input" value="<?= esc($order['tracking_url'] ?? '') ?>">
            </div>
            <div>
                <label>Status Note</label>
                <textarea name="note" rows="2" class="adm-textarea" placeholder="Optional note for history..."></textarea>
            </div>
            <button type="submit" class="adm-btn adm-btn-primary">Update Order</button>
        </form>

        <h4 style="margin-top:2rem;">Status History</h4>
        <?php foreach ($history as $h): ?>
            <div style="padding:0.5rem 0;border-bottom:1px solid var(--adm-border);font-size:0.82rem;">
                <strong><?= esc($statusLabels[$h['to_status']] ?? $h['to_status']) ?></strong>
                <div><?= esc($h['note']) ?></div>
                <small style="color:var(--adm-muted);"><?= esc($h['created_at']) ?></small>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?= $this->endSection() ?>
