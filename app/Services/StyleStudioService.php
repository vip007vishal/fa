<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

class StyleStudioService
{
    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * Load all active themes, moods, and slot items (Top, Bottom, Footwear) from MySQL.
     */
    public function getStudioData(?int $lockProductId = null, ?string $initialSlot = null): array
    {
        $themes = $this->db->table('style_studio_themes')
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->get()
            ->getResultArray();

        $moods = $this->db->table('style_studio_moods')
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->get()
            ->getResultArray();

        $itemsRaw = $this->db->table('style_studio_items ssi')
            ->select('ssi.*, p.name AS product_name, p.slug AS product_slug, p.sku AS product_sku,
                      p.regular_price, p.sale_price, p.fit, p.fabric, p.occasion,
                      c.name AS category_name, c.slug AS category_slug')
            ->join('products p', 'p.id = ssi.product_id')
            ->join('categories c', 'c.id = p.category_id')
            ->where('ssi.is_active', 1)
            ->where('ssi.is_sample_demo', 0)
            ->where('p.is_published', 1)
            ->where('p.deleted_at IS NULL')
            ->orderBy('ssi.sort_order', 'ASC')
            ->orderBy('ssi.id', 'ASC')
            ->get()
            ->getResultArray();

        $itemIds = array_column($itemsRaw, 'id');
        $productIds = array_unique(array_column($itemsRaw, 'product_id'));

        // Fetch variants for all studio products
        $variantsByProduct = [];
        if (! empty($productIds)) {
            $variants = $this->db->table('product_variants pv')
                ->select('pv.id, pv.product_id, pv.colour_id, pv.size_id, pv.sku,
                          pv.regular_price_override, pv.sale_price_override,
                          pv.stock_on_hand, pv.reserved_stock, pv.is_active,
                          pc.name AS colour_name, pc.hex_code AS colour_hex, pc.colour_family, pc.lightness,
                          ps.name AS size_name, ps.code AS size_code, ps.sort_order AS size_order')
                ->join('product_colours pc', 'pc.id = pv.colour_id')
                ->join('product_sizes ps', 'ps.id = pv.size_id')
                ->whereIn('pv.product_id', $productIds)
                ->where('pv.is_active', 1)
                ->orderBy('ps.sort_order', 'ASC')
                ->get()
                ->getResultArray();

            foreach ($variants as $v) {
                $v['available_stock'] = max(0, (int) $v['stock_on_hand'] - (int) $v['reserved_stock']);
                $variantsByProduct[(int) $v['product_id']][] = $v;
            }
        }

        // Fetch mood IDs & tag IDs per studio item
        $moodsByItem = [];
        $tagsByItem  = [];
        if (! empty($itemIds)) {
            foreach ($this->db->table('style_studio_item_moods')->whereIn('studio_item_id', $itemIds)->get()->getResultArray() as $m) {
                $moodsByItem[(int) $m['studio_item_id']][] = (int) $m['mood_id'];
            }
            foreach ($this->db->table('style_studio_item_tags')->whereIn('studio_item_id', $itemIds)->get()->getResultArray() as $t) {
                $tagsByItem[(int) $t['studio_item_id']][] = (int) $t['tag_id'];
            }
        }

        $slots = ['top' => [], 'bottom' => [], 'footwear' => []];
        $lockedProductFound = null;

        foreach ($itemsRaw as $item) {
            $pid = (int) $item['product_id'];
            $variants = $variantsByProduct[$pid] ?? [];
            $totalAvail = array_sum(array_column($variants, 'available_stock'));

            $regular = (float) $item['regular_price'];
            $sale    = $item['sale_price'] !== null ? (float) $item['sale_price'] : null;
            $effectivePrice = ($sale !== null && $sale > 0 && $sale < $regular) ? $sale : $regular;

            $formatted = [
                'studio_item_id'         => (int) $item['id'],
                'product_id'             => $pid,
                'product_name'           => $item['product_name'],
                'product_slug'           => $item['product_slug'],
                'category_name'          => $item['category_name'],
                'slot'                   => $item['slot'],
                'audience'               => $item['audience'] ?? 'unisex',
                'transparent_image_path' => $item['transparent_image_path'],
                'webp_image_path'        => $item['webp_image_path'],
                'dominant_colour_hex'    => $item['dominant_colour_hex'],
                'colour_family'          => $item['colour_family'],
                'lightness'              => $item['lightness'],
                'formality'              => $item['formality'],
                'style_type'             => $item['style_type'],
                'occasion'               => $item['occasion'],
                'preferred_theme_id'     => $item['preferred_theme_id'] ? (int) $item['preferred_theme_id'] : null,
                'scale_factor'           => (float) $item['scale_factor'],
                'offset_x'               => (int) $item['offset_x'],
                'offset_y'               => (int) $item['offset_y'],
                'regular_price'          => $regular,
                'effective_price'        => $effectivePrice,
                'total_available'        => $totalAvail,
                'in_stock'               => $totalAvail > 0,
                'mood_ids'               => $moodsByItem[(int) $item['id']] ?? [],
                'tag_ids'                => $tagsByItem[(int) $item['id']] ?? [],
                'variants'               => $variants,
            ];

            if ($lockProductId && $pid === $lockProductId) {
                $lockedProductFound = [
                    'slot'  => $item['slot'],
                    'index' => count($slots[$item['slot']]),
                ];
            }

            if (isset($slots[$item['slot']])) {
                $slots[$item['slot']][] = $formatted;
            }
        }

        // Curated outfits
        $curated = $this->db->table('curated_outfits')
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->get()
            ->getResultArray();

        return [
            'themes'         => $themes,
            'moods'          => $moods,
            'slots'          => $slots,
            'curated'        => $curated,
            'locked_initial' => $lockedProductFound,
            'initial_slot'   => $initialSlot,
        ];
    }

    /**
     * Build the deterministic alternating Light/Dark theme cycle from all active DB themes.
     * Core 8-step sequence:
     * Warm Ivory -> Espresso Atelier -> Soft Porcelain -> Deep Charcoal ->
     * Pale Neutral -> Near Black -> Subtle Champagne -> Espresso Atelier.
     * Additional active admin-created themes are interleaved by contrast_mode.
     */
    public function buildThemeCycle(array $themes): array
    {
        if (empty($themes)) {
            return [];
        }

        $bySlug = [];
        foreach ($themes as $t) {
            if (! isset($t['is_active']) || (int) $t['is_active'] === 1) {
                $bySlug[$t['slug']] = $t;
            }
        }
        if (empty($bySlug)) {
            return [];
        }

        $coreSequence = [
            'warm-ivory',
            'espresso-atelier',
            'soft-porcelain',
            'deep-charcoal',
            'pale-neutral',
            'near-black',
            'subtle-champagne',
            'espresso-atelier',
        ];
        $coreSlugs = array_unique($coreSequence);

        $cycle = [];
        foreach ($coreSequence as $slug) {
            if (isset($bySlug[$slug])) {
                $cycle[] = $bySlug[$slug];
            }
        }

        $extraLight = [];
        $extraDark  = [];
        foreach ($bySlug as $slug => $theme) {
            if (in_array($slug, $coreSlugs, true)) {
                continue;
            }
            if (($theme['contrast_mode'] ?? 'dark') === 'light') {
                $extraLight[] = $theme;
            } else {
                $extraDark[] = $theme;
            }
        }

        // Interleave any extra admin-created themes in light/dark pairs so alternation stays unbroken
        $maxExtra = max(count($extraLight), count($extraDark));
        for ($i = 0; $i < $maxExtra; $i++) {
            if (isset($extraLight[$i])) {
                $cycle[] = $extraLight[$i];
            }
            if (isset($extraDark[$i])) {
                $cycle[] = $extraDark[$i];
            }
        }

        // Ensure strict light/dark alternation if any core theme was disabled
        if (count($cycle) > 1) {
            $normalized = [$cycle[0]];
            for ($i = 1; $i < count($cycle); $i++) {
                $prevMode = $normalized[count($normalized) - 1]['contrast_mode'] ?? 'light';
                $curMode  = $cycle[$i]['contrast_mode'] ?? 'dark';
                if ($curMode !== $prevMode) {
                    $normalized[] = $cycle[$i];
                } else {
                    // Find an opposite-mode active theme to bridge if available
                    $bridge = null;
                    foreach ($bySlug as $cand) {
                        if (($cand['contrast_mode'] ?? 'dark') !== $prevMode) {
                            $bridge = $cand;
                            break;
                        }
                    }
                    if ($bridge !== null) {
                        $normalized[] = $bridge;
                    }
                    $normalized[] = $cycle[$i];
                }
            }
            $cycle = $normalized;
        }

        return $cycle;
    }

    /**
     * Advance one step in the deterministic light/dark theme cycle.
     */
    public function nextThemeInCycle(array $themes, ?int $currentCycleIndex = null): array
    {
        $cycle = $this->buildThemeCycle($themes);
        if (empty($cycle)) {
            return ['theme' => null, 'cycle_index' => 0, 'cycle_length' => 0];
        }
        $len  = count($cycle);
        $next = $currentCycleIndex === null ? 0 : (($currentCycleIndex + 1) % $len);

        return [
            'theme'        => $cycle[$next],
            'cycle_index'  => $next,
            'cycle_length' => $len,
        ];
    }

    /**
     * Deterministic backdrop selector (aligned with the active cycle).
     */
    public function evaluateTheme(array $selectedItems, array $themes): ?array
    {
        $cycle = $this->buildThemeCycle($themes);
        return $cycle[0] ?? ($themes[0] ?? null);
    }

    /**
     * Smart outfit shuffle with compatibility scoring, lock support, and recent history avoidance.
     */
    public function shuffleOutfit(array $studioData, array $currentIndices, array $locks, ?int $moodId = null, ?string $targetSlot = null, array $recentCombos = [], ?string $audience = null, ?int $themeCycleIndex = null): array
    {
        $slots = $studioData['slots'];
        if (empty($slots['top']) || empty($slots['bottom']) || empty($slots['footwear'])) {
            return ['success' => false, 'message' => 'Studio catalogue is incomplete.'];
        }

        if ($targetSlot !== null && ! isset($slots[$targetSlot])) {
            return ['success' => false, 'message' => 'Unknown studio category.'];
        }
        if ($targetSlot !== null ? ! empty($locks[$targetSlot]) : (! empty($locks['top']) && ! empty($locks['bottom']) && ! empty($locks['footwear']))) {
            return ['success' => false, 'message' => 'Unlock a piece to shuffle it.'];
        }
        if (! in_array($audience, ['women', 'men'], true)) {
            $audience = null;
        }
        foreach (array_keys($slots) as $slot) {
            $i = $currentIndices[$slot] ?? 0;
            $currentIndices[$slot] = (is_numeric($i) && isset($slots[$slot][(int) $i])) ? (int) $i : 0;
        }
        $fits = static fn (array $item): bool => $audience === null || in_array($item['audience'] ?? 'unisex', ['unisex', $audience], true);

        $slotsToShuffle = $targetSlot ? [$targetSlot] : ['top', 'bottom', 'footwear'];
        $newIndices = $currentIndices;

        // Pick anchor formality from locked item if any
        $anchorFormality = null;
        foreach (['top', 'bottom', 'footwear'] as $s) {
            if (! empty($locks[$s]) && isset($slots[$s][$currentIndices[$s]])) {
                $anchorFormality = $slots[$s][$currentIndices[$s]]['formality'];
                break;
            }
        }

        for ($attempt = 0; $attempt < 12; $attempt++) {
            $candidateIndices = $currentIndices;

            foreach ($slotsToShuffle as $slot) {
                if (! empty($locks[$slot])) {
                    continue;
                }

                $pool = [];
                foreach ($slots[$slot] as $idx => $item) {
                    if (! $item['in_stock'] || ! $fits($item)) {
                        continue;
                    }
                    // Avoid staying on the exact same item if others exist
                    if (count($slots[$slot]) > 1 && $idx === ($currentIndices[$slot] ?? -1)) {
                        continue;
                    }

                    $score = 10;
                    if ($moodId && in_array($moodId, $item['mood_ids'], true)) {
                        $score += 25;
                    }
                    if ($anchorFormality && $item['formality'] === $anchorFormality) {
                        $score += 20;
                    }
                    // Penalize formal + lounge clash
                    if ($anchorFormality === 'formal' && $item['formality'] === 'lounge') {
                        $score -= 15;
                    }
                    if ($anchorFormality === 'lounge' && $item['formality'] === 'formal') {
                        $score -= 15;
                    }

                    $pool[] = ['index' => $idx, 'weight' => max(1, $score), 'formality' => $item['formality']];
                }

                if (empty($pool)) {
                    // Fallback to any in-stock item
                    foreach ($slots[$slot] as $idx => $item) {
                        if ($item['in_stock'] && $fits($item)) {
                            $pool[] = ['index' => $idx, 'weight' => 1, 'formality' => $item['formality']];
                        }
                    }
                }

                if (empty($pool)) {
                    return ['success' => false, 'message' => 'No in-stock items available for ' . strtoupper($slot) . '.'];
                }

                $picked = $this->weightedRandomPick($pool);
                $candidateIndices[$slot] = $picked['index'];
                if (! $anchorFormality) {
                    $anchorFormality = $picked['formality'];
                }
            }

            $comboKey = $candidateIndices['top'] . '-' . $candidateIndices['bottom'] . '-' . $candidateIndices['footwear'];
            if (! in_array($comboKey, $recentCombos, true) || $attempt === 11) {
                $newIndices = $candidateIndices;
                break;
            }
        }

        $nextTheme = $this->nextThemeInCycle($studioData['themes'], $themeCycleIndex);

        return [
            'success'           => true,
            'indices'           => $newIndices,
            'recommended_theme' => $nextTheme['theme'],
            'theme_cycle_index' => $nextTheme['cycle_index'],
            'combo_key'         => $newIndices['top'] . '-' . $newIndices['bottom'] . '-' . $newIndices['footwear'],
        ];
    }

    protected function weightedRandomPick(array $pool): array
    {
        $totalWeight = array_sum(array_column($pool, 'weight'));
        $rand = random_int(1, max(1, $totalWeight));
        $running = 0;
        foreach ($pool as $entry) {
            $running += $entry['weight'];
            if ($rand <= $running) {
                return $entry;
            }
        }
        return $pool[0];
    }

    /**
     * Save a 3-piece look. Every item must be an active piece in the right slot and
     * every chosen variant must belong to that piece.
     */
    public function saveLook(int $userId, string $sessionId, array $data): array
    {
        $row = [];
        foreach (['top', 'bottom', 'footwear'] as $slot) {
            $item = $this->db->table('style_studio_items')
                ->where('id', (int) ($data[$slot . '_item_id'] ?? 0))
                ->where('slot', $slot)
                ->where('is_active', 1)
                ->get()
                ->getRowArray();
            if (! $item) {
                return ['success' => false, 'message' => 'One of these pieces is no longer available.'];
            }

            $variantId = (int) ($data[$slot . '_variant_id'] ?? 0);
            if ($variantId && ! $this->db->table('product_variants')->where('id', $variantId)->where('product_id', $item['product_id'])->countAllResults()) {
                return ['success' => false, 'message' => 'A selected size does not match its piece.'];
            }

            $row[$slot . '_item_id']    = (int) $item['id'];
            $row[$slot . '_variant_id'] = $variantId ?: null;
        }

        $shareCode = strtoupper(bin2hex(random_bytes(4)));
        $this->db->table('saved_looks')->insert($row + [
            'share_code' => $shareCode,
            'user_id'    => $userId,
            'session_id' => $sessionId,
            'title'      => mb_substr(trim((string) ($data['title'] ?? '')), 0, 140) ?: 'My Look',
            'theme_id'   => ! empty($data['theme_id']) ? (int) $data['theme_id'] : null,
            'mood_id'    => ! empty($data['mood_id']) ? (int) $data['mood_id'] : null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return [
            'success'    => true,
            'share_code' => $shareCode,
            'share_url'  => base_url('style-studio?look=' . $shareCode),
        ];
    }

    public function getSavedLookByCode(string $shareCode): ?array
    {
        $look = $this->db->table('saved_looks')->where('share_code', $shareCode)->get()->getRowArray();
        return $look ?: null;
    }
}
