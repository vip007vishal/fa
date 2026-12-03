<?php
/** Shared mapping fields for adding and editing a Studio garment. */
$item = $item ?? [];
$selected = $selected ?? [];
$options = [
    'slot'      => ['Slot', ['top' => 'Top', 'bottom' => 'Bottom', 'footwear' => 'Footwear']],
    'audience'  => ['Audience', ['unisex' => 'Unisex', 'women' => 'Women', 'men' => 'Men']],
    'lightness' => ['Lightness', ['dark' => 'Dark', 'medium' => 'Medium', 'light' => 'Light']],
    'formality' => ['Formality', ['formal' => 'Formal', 'smart_casual' => 'Smart casual', 'casual' => 'Casual', 'lounge' => 'Lounge']],
];
?>
<div class="adm-form-grid">
    <?php foreach ($options as $name => [$label, $values]): ?>
        <div>
            <label><?= $label ?></label>
            <select name="<?= $name ?>" class="adm-select">
                <?php foreach ($values as $value => $text): ?>
                    <option value="<?= $value ?>" <?= ($item[$name] ?? '') === $value ? 'selected' : '' ?>><?= $text ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endforeach; ?>
    <div><label>Colour family</label><input type="text" name="colour_family" class="adm-input" required value="<?= esc($item['colour_family'] ?? '') ?>" placeholder="black, ivory, blue"></div>
    <div><label>Scale (0.5 to 1.6)</label><input type="number" name="scale_factor" class="adm-input" step="0.01" min="0.5" max="1.6" value="<?= esc($item['scale_factor'] ?? '1.00') ?>"></div>
    <div><label>Horizontal offset (px)</label><input type="number" name="offset_x" class="adm-input" min="-200" max="200" value="<?= (int) ($item['offset_x'] ?? 0) ?>"></div>
    <div><label>Vertical offset (px)</label><input type="number" name="offset_y" class="adm-input" min="-200" max="200" value="<?= (int) ($item['offset_y'] ?? 0) ?>"></div>
    <div><label>Sort order</label><input type="number" name="sort_order" class="adm-input" min="0" value="<?= (int) ($item['sort_order'] ?? 100) ?>"></div>
    <div>
        <label>Moods</label>
        <?php foreach ($moods as $m): ?>
            <label class="adm-check"><input type="checkbox" name="moods[]" value="<?= (int) $m['id'] ?>" <?= in_array((int) $m['id'], $selected, true) ? 'checked' : '' ?>> <?= esc($m['name']) ?></label>
        <?php endforeach; ?>
    </div>
</div>
