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
     * Contrast-aware, deterministic backdrop selector within the ivory/charcoal system.
     * Mirrored by autoTheme() in public/assets/js/fox-studio.js.
     */
    public function evaluateTheme(array $selectedItems, array $themes): ?array
    {
        if (empty($themes)) {
            return null;
        }

        $bySlug = array_column($themes, null, 'slug');
        $count = $dark = $light = $black = $strong = 0;

        foreach ($selectedItems as $item) {
            if (! $item) {
                continue;
            }
            $count++;
            $lightness = $item['lightness'] ?? 'medium';
            $family    = strtolower($item['colour_family'] ?? '');

            $dark  += $lightness === 'dark' ? 1 : 0;
            $light += $lightness === 'light' ? 1 : 0;
            $black += $lightness === 'dark' && in_array($family, ['black', 'navy'], true) ? 1 : 0;
            $strong += in_array($family, ['burgundy', 'blue', 'yellow', 'gold', 'brown'], true) ? 1 : 0;
        }

        $slug = match (true) {
            $light >= 2 && $dark === 0     => 'deep-charcoal',     // white / cream outfits
            $dark >= 2 && $light === 0     => $black >= 2 ? 'warm-ivory' : 'soft-porcelain',
            $dark >= 1 && $light >= 1      => 'pale-neutral',      // mixed contrast
            $strong >= 2                   => 'warm-ivory',
            default                        => $count > 1 ? 'subtle-champagne' : 'soft-porcelain',
        };

        return $bySlug[$slug] ?? $themes[0];
    }

    /**
     * Smart outfit shuffle with compatibility scoring, lock support, and recent history avoidance.
     */
    public function shuffleOutfit(array $studioData, array $currentIndices, array $locks, ?int $moodId = null, ?string $targetSlot = null, array $recentCombos = [], ?string $audience = null): array
    {
        $slots = $studioData['slots'];
        if (empty($slots['top']) || empty($slots['bottom']) || empty($slots['footwear'])) {
            return ['success' => false, 'message' => 'Studio catalogue is incomplete.'];
        }

        if ($targetSlot !== null && ! isset($slots[$targetSlot])) {
            return ['success' => false, 'message' => 'Unknown studio category.'];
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

        $selectedItems = [
            'top'      => $slots['top'][$newIndices['top']],
            'bottom'   => $slots['bottom'][$newIndices['bottom']],
            'footwear' => $slots['footwear'][$newIndices['footwear']],
        ];

        $recommendedTheme = $this->evaluateTheme($selectedItems, $studioData['themes']);

        return [
            'success'           => true,
            'indices'           => $newIndices,
            'recommended_theme' => $recommendedTheme,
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
