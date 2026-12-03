<?php

namespace App\Controllers\Catalogue;

use App\Controllers\Store\BaseStoreController;
use App\Services\StyleStudioService;

class ShopController extends BaseStoreController
{
    public function index(): string
    {
        return $this->renderListing('FOX Style Studio & Shop', 'shop', null, true);
    }

    public function category(string $slug): string
    {
        $cat = $this->db->table('categories')->where('slug', $slug)->where('is_active', 1)->get()->getRowArray();
        if (! $cat) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        return $this->renderListing($cat['name'], 'category', $cat, $cat['studio_slot'] !== 'none', $cat['studio_slot']);
    }

    public function collections(): string
    {
        $heroSection = $this->db->table('homepage_sections')
            ->where('section_key', 'collections_hero')
            ->get()
            ->getRowArray();

        $collections = $this->db->table('collections')
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->get()
            ->getResultArray();

        $studioData = (new StyleStudioService($this->db))->getStudioData();
        $pieces     = [];
        foreach ($studioData['slots'] as $slotItems) {
            foreach ($slotItems as $item) {
                $pieces[(int) $item['studio_item_id']] = $item;
            }
        }
        $themesById = array_column($studioData['themes'], null, 'id');
        $moodsById  = array_column($studioData['moods'], null, 'id');

        $outfits = [];
        foreach ($studioData['curated'] as $co) {
            $tId = (int) $co['top_item_id'];
            $bId = (int) $co['bottom_item_id'];
            $fId = (int) $co['footwear_item_id'];
            if (! isset($pieces[$tId], $pieces[$bId], $pieces[$fId])) {
                continue;
            }
            $top      = $pieces[$tId];
            $bottom   = $pieces[$bId];
            $footwear = $pieces[$fId];
            $total    = (float) $top['effective_price'] + (float) $bottom['effective_price'] + (float) $footwear['effective_price'];
            $outfits[] = $co + [
                'top'            => $top,
                'bottom'         => $bottom,
                'footwear'       => $footwear,
                'combined_price' => $total,
                'theme'          => ! empty($co['theme_id']) ? ($themesById[(int) $co['theme_id']] ?? null) : null,
                'mood'           => ! empty($co['mood_id']) ? ($moodsById[(int) $co['mood_id']] ?? null) : null,
                'item_ids_param' => $tId . ',' . $bId . ',' . $fId,
            ];
        }

        $categories = $this->db->table('categories')
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->get()
            ->getResultArray();

        return view('catalogue/collections', $this->storeViewData([
            'pageTitle'      => 'Collections — FOX APPARELS',
            'fullscreenHero' => (int) ($heroSection['is_active'] ?? 1) === 1,
            'heroSection'    => $heroSection,
            'collections'    => $collections,
            'outfits'        => $outfits,
            'categories'     => $categories,
        ]));
    }

    public function collectionDetail(string $slug): string
    {
        $col = $this->db->table('collections')->where('slug', $slug)->where('is_active', 1)->get()->getRowArray();
        if (! $col) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $products = $this->db->table('products p')
            ->select('p.*, c.name AS category_name, c.slug AS category_slug')
            ->join('categories c', 'c.id = p.category_id')
            ->join('collection_products cp', 'cp.product_id = p.id')
            ->where('cp.collection_id', $col['id'])
            ->where('p.is_published', 1)
            ->where('p.deleted_at IS NULL')
            ->orderBy('cp.sort_order', 'ASC')
            ->get()
            ->getResultArray();

        return view('catalogue/collection_detail', $this->storeViewData([
            'pageTitle'  => $col['name'] . ' — FOX APPARELS',
            'collection' => $col,
            'products'   => $this->hydrateProducts($products),
        ]));
    }

    public function accessories(): string
    {
        $heroSection = $this->db->table('homepage_sections')
            ->where('section_key', 'accessories_hero')
            ->get()
            ->getRowArray();

        $cat     = $this->db->table('categories')->where('slug', 'accessories')->where('is_active', 1)->get()->getRowArray();
        $filters = $this->request->getGet();
        $result  = $this->queryFilteredProducts('accessories', $cat ?: null, $filters);

        $allAcc  = $this->queryFilteredProducts('accessories', $cat ?: null, [])['products'];
        $byGroup = ['sunglasses' => [], 'watches' => [], 'leather' => [], 'other' => []];
        foreach ($allAcc as $p) {
            $kw = strtolower((string) ($p['search_keywords'] ?? '') . ' ' . $p['name']);
            if (str_contains($kw, 'sunglass') || str_contains($kw, 'eyewear') || str_contains($kw, 'aviator') || str_contains($kw, 'cat-eye')) {
                $byGroup['sunglasses'][] = $p;
            } elseif (str_contains($kw, 'watch') || str_contains($kw, 'timepiece') || str_contains($kw, 'chronograph')) {
                $byGroup['watches'][] = $p;
            } elseif (str_contains($kw, 'belt') || str_contains($kw, 'wallet') || str_contains($kw, 'cardholder')) {
                $byGroup['leather'][] = $p;
            } else {
                $byGroup['other'][] = $p;
            }
        }

        $usedBy = static fn (string $column): string => 'id IN (SELECT pv.' . $column . ' FROM product_variants pv JOIN products p ON p.id = pv.product_id JOIN categories c ON c.id = p.category_id WHERE pv.is_active = 1 AND p.is_published = 1 AND c.slug = \'accessories\')';
        $colours = $this->db->table('product_colours')->where($usedBy('colour_id'), null, false)->orderBy('sort_order', 'ASC')->get()->getResultArray();
        $sizes   = $this->db->table('product_sizes')->where($usedBy('size_id'), null, false)->orderBy('sort_order', 'ASC')->get()->getResultArray();

        return view('catalogue/accessories', $this->storeViewData([
            'pageTitle'      => 'Accessories — FOX APPARELS',
            'fullscreenHero' => (int) ($heroSection['is_active'] ?? 1) === 1,
            'heroSection'    => $heroSection,
            'category'       => $cat,
            'products'       => $result['products'],
            'totalCount'     => $result['total'],
            'featured'       => array_slice($allAcc, 0, 4),
            'sunglasses'     => $byGroup['sunglasses'],
            'watches'        => $byGroup['watches'],
            'leatherGoods'   => $byGroup['leather'],
            'otherAcc'       => $byGroup['other'],
            'colours'        => $colours,
            'sizes'          => $sizes,
            'filters'        => $filters,
            'loadCatalogue'  => true,
        ]));
    }

    public function curatedList(string $type): string
    {
        $titles = [
            'new-arrivals' => 'New Arrivals',
            'trending'     => 'The Current Edit — Trending',
            'best-sellers' => 'The Signature Selection — Best Sellers',
            'offers'       => 'The Price Edit',
        ];
        return $this->renderListing($titles[$type] ?? 'Catalogue', $type, null, false);
    }

    /** The Studio on its own page: same engine and data, no site chrome. */
    public function studio(): string
    {
        $service = new StyleStudioService($this->db);
        $lockId = (int) $this->request->getGet('lock_product');
        $data = $service->getStudioData($lockId ?: null);
        $notice = null;

        if ($lockId && empty($data['locked_initial'])) {
            $product = $this->db->table('products')->where('id', $lockId)->where('is_published', 1)->where('deleted_at IS NULL')->get()->getRowArray();
            $notice = $product
                ? ['text' => $product['name'] . ' is not in the Style Studio yet.', 'href' => '/product/' . $product['slug'], 'link' => 'Back to the piece']
                : ['text' => 'That piece is not available.', 'href' => '/shop', 'link' => 'Browse the shop'];
        }

        $code = trim((string) $this->request->getGet('look'));
        if ($code !== '') {
            $look = $service->getSavedLookByCode($code);
            if (! $look) {
                $notice = ['text' => 'That saved look could not be found.', 'href' => '/account/looks', 'link' => 'Your saved looks'];
            } else {
                $data['restore'] = $this->restorePayload($look);
                foreach (['top', 'bottom', 'footwear'] as $slot) {
                    if (! in_array((int) $look[$slot . '_item_id'], array_column($data['slots'][$slot], 'studio_item_id'), true)) {
                        $notice = ['text' => 'A piece from this look is no longer available, so another is shown in its place.', 'href' => '/shop', 'link' => 'Browse the shop'];
                    }
                }
            }
        } elseif ($itemsParam = trim((string) $this->request->getGet('items'))) {
            $ids = array_values(array_filter(array_map('intval', explode(',', $itemsParam))));
            if (count($ids) === 3) {
                $data['restore'] = [
                    'top_item_id'      => $ids[0],
                    'bottom_item_id'   => $ids[1],
                    'footwear_item_id' => $ids[2],
                    'theme_id'         => $this->request->getGet('theme') ? (int) $this->request->getGet('theme') : null,
                    'title'            => trim((string) $this->request->getGet('title')) ?: null,
                ];
            }
        }

        return view('style-studio/fullscreen', $this->storeViewData([
            'pageTitle'  => 'FOX Style Studio',
            'studioData' => $data,
            'notice'     => $notice,
        ]));
    }

    /** What the browser needs to rebuild a saved look; ownership columns never leave the server. */
    private function restorePayload(array $look): array
    {
        return array_intersect_key($look, array_flip([
            'top_item_id', 'top_variant_id', 'bottom_item_id', 'bottom_variant_id',
            'footwear_item_id', 'footwear_variant_id', 'theme_id', 'title',
        ]));
    }

    protected function renderListing(string $heading, string $mode, ?array $category = null, bool $showStudio = false, ?string $initialSlot = null): string
    {
        $filters = $this->request->getGet();
        $result = $this->queryFilteredProducts($mode, $category, $filters);

        $studioData = null;
        if ($showStudio) {
            $studioService = new StyleStudioService($this->db);
            $lockProdId = $this->request->getGet('lock_product') ? (int) $this->request->getGet('lock_product') : null;
            $studioData = $studioService->getStudioData($lockProdId, $initialSlot);

            $code = (string) $this->request->getGet('look');
            if ($code !== '' && ($look = $studioService->getSavedLookByCode($code))) {
                $studioData['restore'] = $this->restorePayload($look);
            }
        }

        // Only offer colours and sizes that a published product actually carries.
        $usedBy = static fn (string $column): string => 'id IN (SELECT pv.' . $column . ' FROM product_variants pv JOIN products p ON p.id = pv.product_id WHERE pv.is_active = 1 AND p.is_published = 1)';
        $colours = $this->db->table('product_colours')->where($usedBy('colour_id'), null, false)->orderBy('sort_order', 'ASC')->get()->getResultArray();
        $sizes   = $this->db->table('product_sizes')->where($usedBy('size_id'), null, false)->orderBy('sort_order', 'ASC')->get()->getResultArray();

        $arrivalsHeroSection = null;
        if ($mode === 'new-arrivals') {
            $arrivalsHeroSection = $this->db->table('homepage_sections')
                ->where('section_key', 'new_arrivals_hero')
                ->get()
                ->getRowArray();
        }
        $arrivalsImage = ($arrivalsHeroSection['image_desktop'] ?? '') ?: fox_setting('new_arrivals_hero_image', '/assets/images/homepage/new-arrivals-campaign.jpg');

        return view('catalogue/shop', $this->storeViewData([
            'pageTitle'           => $heading . ' — FOX APPARELS',
            'heading'             => $heading,
            'mode'                => $mode,
            'category'            => $category,
            'products'            => $result['products'],
            'totalCount'          => $result['total'],
            'colours'             => $colours,
            'sizes'               => $sizes,
            'filters'             => $filters,
            'showStudio'          => $showStudio,
            'studioHero'          => $showStudio && $studioData !== null,
            'arrivalsHero'        => $mode === 'new-arrivals' && (int) ($arrivalsHeroSection['is_active'] ?? 1) === 1,
            'arrivalsHeroSection' => $arrivalsHeroSection,
            'arrivalsImage'       => $arrivalsImage,
            'loadCatalogue'       => true,
            'loadStudio'          => $showStudio && $studioData !== null,
            'studioData'          => $studioData,
        ]));
    }

    public function ajaxFilter()
    {
        $mode = (string) ($this->request->getGet('mode') ?: 'shop');
        $catSlug = $this->request->getGet('category');
        $category = $catSlug ? $this->db->table('categories')->where('slug', $catSlug)->get()->getRowArray() : null;

        $result = $this->queryFilteredProducts($mode, $category, $this->request->getGet());
        $wishlist = $this->storeViewData()['wishlistProductIds'];
        $html = '';
        foreach ($result['products'] as $p) {
            $html .= view('components/product_card', ['product' => $p, 'wishlistProductIds' => $wishlist], ['saveData' => false]);
        }

        return fox_json(true, 'Filtered', [
            'html'  => $html,
            'total' => $result['total'],
        ]);
    }

    protected function queryFilteredProducts(string $mode, ?array $category, array $filters): array
    {
        $builder = $this->db->table('products p')
            ->select('p.*, c.name AS category_name, c.slug AS category_slug')
            ->join('categories c', 'c.id = p.category_id')
            ->where('p.is_published', 1)
            ->where('p.deleted_at IS NULL');

        if ($category) {
            $builder->where('p.category_id', $category['id']);
        } elseif (! empty($filters['cat'])) {
            $builder->where('c.slug', $filters['cat']);
        }

        if ($mode === 'accessories') {
            $builder->where('c.slug', 'accessories');
        }
        if ($mode === 'new-arrivals') $builder->where('p.is_new_arrival', 1);
        if ($mode === 'trending')     $builder->where('p.is_trending', 1);
        if ($mode === 'best-sellers') $builder->where('p.is_best_seller', 1);
        if ($mode === 'offers' || ! empty($filters['on_sale'])) $builder->where('p.is_on_sale', 1);

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $builder->groupStart()
                ->like('p.name', $q)
                ->orLike('p.sku', $q)
                ->orLike('p.search_keywords', $q)
                ->orLike('c.name', $q)
                ->groupEnd();
        }
        if (! empty($filters['in_stock'])) {
            $builder->where('EXISTS (SELECT 1 FROM product_variants pv WHERE pv.product_id = p.id AND pv.is_active = 1 AND (pv.stock_on_hand - pv.reserved_stock) > 0)', null, false);
        }

        if (! empty($filters['colour'])) {
            $builder->where('EXISTS (SELECT 1 FROM product_variants pv JOIN product_colours pc ON pc.id = pv.colour_id WHERE pv.product_id = p.id AND pc.slug = ' . $this->db->escape($filters['colour']) . ')', null, false);
        }
        if (! empty($filters['size'])) {
            $builder->where('EXISTS (SELECT 1 FROM product_variants pv JOIN product_sizes ps ON ps.id = pv.size_id WHERE pv.product_id = p.id AND ps.code = ' . $this->db->escape($filters['size']) . ' AND (pv.stock_on_hand - pv.reserved_stock) > 0)', null, false);
        }
        if (! empty($filters['max_price'])) {
            $builder->where('COALESCE(p.sale_price, p.regular_price) <=', (float) $filters['max_price']);
        }

        $sort = $filters['sort'] ?? 'featured';
        match ($sort) {
            'newest'       => $builder->orderBy('p.id', 'DESC'),
            'price_asc'    => $builder->orderBy('COALESCE(p.sale_price, p.regular_price)', 'ASC', false),
            'price_desc'   => $builder->orderBy('COALESCE(p.sale_price, p.regular_price)', 'DESC', false),
            'best_sellers' => $builder->orderBy('p.sales_count', 'DESC'),
            default        => $builder->orderBy('p.is_featured', 'DESC')->orderBy('p.id', 'ASC'),
        };

        $rows = $builder->get()->getResultArray();
        return [
            'products' => $this->hydrateProducts($rows),
            'total'    => count($rows),
        ];
    }

    public function detail(string $slug): string
    {
        $product = $this->db->table('products p')
            ->select('p.*, c.name AS category_name, c.slug AS category_slug')
            ->join('categories c', 'c.id = p.category_id')
            ->where('p.slug', $slug)
            ->where('p.is_published', 1)
            ->where('p.deleted_at IS NULL')
            ->get()
            ->getRowArray();

        if (! $product) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $this->db->query('UPDATE products SET views_count = views_count + 1 WHERE id = ?', [$product['id']]);
        $hydrated = $this->hydrateProducts([$product])[0];

        $images = $this->db->table('product_images')
            ->where('product_id', $product['id'])
            ->orderBy('is_primary', 'DESC')
            ->orderBy('sort_order', 'ASC')
            ->get()
            ->getResultArray();

        $reviews = $this->db->table('product_reviews')
            ->where('product_id', $product['id'])
            ->where('is_approved', 1)
            ->orderBy('created_at', 'DESC')
            ->get()
            ->getResultArray();

        // Complete the Look: recommend from the other 2 slots
        $otherSlots = array_values(array_diff(['top', 'bottom', 'footwear'], [$product['studio_slot']]));
        $completeLook = [];
        if ($product['studio_slot'] !== 'none') {
            foreach ($otherSlots as $os) {
                $rec = $this->db->table('products p')
                    ->select('p.*, c.name AS category_name, c.slug AS category_slug')
                    ->join('categories c', 'c.id = p.category_id')
                    ->where('p.is_published', 1)
                    ->where('p.deleted_at IS NULL')
                    ->where('p.studio_slot', $os)
                    ->orderBy('p.is_featured', 'DESC')
                    ->limit(2)
                    ->get()
                    ->getResultArray();
                $completeLook = array_merge($completeLook, $this->hydrateProducts($rec));
            }
        }

        $related = $this->hydrateProducts($this->db->table('products p')
            ->select('p.*, c.name AS category_name, c.slug AS category_slug')
            ->join('categories c', 'c.id = p.category_id')
            ->where('p.is_published', 1)
            ->where('p.deleted_at IS NULL')
            ->where('p.category_id', $product['category_id'])
            ->where('p.id !=', $product['id'])
            ->orderBy('p.views_count', 'DESC')
            ->limit(4)
            ->get()
            ->getResultArray());

        return view('product/detail', $this->storeViewData([
            'related'      => $related,
            'pageTitle'    => $product['name'] . ' — FOX APPARELS',
            'metaDesc'     => $product['short_description'],
            'product'      => $hydrated,
            'images'       => $images,
            'reviews'      => $reviews,
            'completeLook' => $completeLook,
        ]));
    }

    public function ajaxSearch()
    {
        $q = trim((string) $this->request->getGet('q'));
        if (mb_strlen($q) < 2) {
            return fox_json(true, 'Too short', ['products' => []]);
        }

        $rows = $this->db->table('products p')
            ->select('p.*, c.name AS category_name, c.slug AS category_slug')
            ->join('categories c', 'c.id = p.category_id')
            ->where('p.is_published', 1)
            ->where('p.deleted_at IS NULL')
            ->groupStart()
                ->like('p.name', $q)
                ->orLike('p.sku', $q)
                ->orLike('p.search_keywords', $q)
                ->orLike('c.name', $q)
            ->groupEnd()
            ->limit(8)
            ->get()
            ->getResultArray();

        $hydrated = $this->hydrateProducts($rows);
        $out = [];
        foreach ($hydrated as $p) {
            $out[] = [
                'id'              => (int) $p['id'],
                'name'            => $p['name'],
                'slug'            => $p['slug'],
                'category_name'   => $p['category_name'],
                'effective_price' => $p['effective_price'],
                'image_path'      => $p['main_image'],
            ];
        }

        return fox_json(true, 'OK', ['products' => $out]);
    }
}
