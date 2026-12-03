<?php

namespace App\Controllers\Store;

use App\Services\StyleStudioService;

class HomeController extends BaseStoreController
{
    public function index(): string
    {
        $sectionsRaw = $this->db->table('homepage_sections')
            ->where('is_active', 1)
            ->where('status', 'published')
            ->get()
            ->getResultArray();
        $sections = array_column($sectionsRaw, null, 'section_key');

        $marquee = $this->db->table('marquee_assets')
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->get()
            ->getResultArray();

        $baseQuery = fn () => $this->db->table('products p')
            ->select('p.*, c.name AS category_name, c.slug AS category_slug')
            ->join('categories c', 'c.id = p.category_id')
            ->where('p.is_published', 1)
            ->where('p.deleted_at IS NULL');

        // Each edit alternates top, bottom and footwear so no section reads as a single category.
        $edit = function (string $flag, string $order, int $limit) use ($baseQuery): array {
            $bySlot = [];
            foreach ($baseQuery()->where('p.' . $flag, 1)->orderBy('p.' . $order, 'DESC')->orderBy('p.id', 'DESC')->get()->getResultArray() as $row) {
                $bySlot[$row['studio_slot']][] = $row;
            }
            $mixed = [];
            while ($bySlot !== [] && count($mixed) < $limit) {
                foreach (array_keys($bySlot) as $slot) {
                    $mixed[] = array_shift($bySlot[$slot]);
                    if ($bySlot[$slot] === []) {
                        unset($bySlot[$slot]);
                    }
                }
            }
            return $this->hydrateProducts(array_slice($mixed, 0, $limit));
        };

        $newArrivals = $edit('is_new_arrival', 'id', 10);
        $trending    = $edit('is_trending', 'views_count', 4);
        $bestSellers = $edit('is_best_seller', 'sales_count', 6);
        $featured    = $edit('is_featured', 'regular_price', 5);

        $studioData = (new StyleStudioService($this->db))->getStudioData();

        // Shop-the-look: curated outfits whose three pieces are still on sale.
        $pieces = [];
        foreach ($studioData['slots'] as $slotItems) {
            foreach ($slotItems as $item) {
                $pieces[$item['studio_item_id']] = $item;
            }
        }
        $looks = [];
        foreach ($studioData['curated'] as $outfit) {
            $set = [];
            foreach (['top_item_id', 'bottom_item_id', 'footwear_item_id'] as $key) {
                if (isset($pieces[(int) $outfit[$key]])) {
                    $set[] = $pieces[(int) $outfit[$key]];
                }
            }
            if (count($set) === 3) {
                $looks[] = $outfit + ['pieces' => $set];
            }
        }

        $categoryCards = $this->categoryCards();

        return view('homepage/index', $this->storeViewData([
            'pageTitle'      => 'FOX APPARELS — Wear your own story',
            'metaDesc'       => 'FOX APPARELS: considered tailoring, knitwear and footwear. Build your own outfit in the interactive FOX Style Studio.',
            'isHeroHeader'   => true,
            'bodyClass'      => 'is-home',
            'loadStudio'     => true,
            'sections'       => $sections,
            'marquee'        => $marquee,
            'newArrivals'    => $newArrivals,
            'featured'       => $featured,
            'trending'       => $trending,
            'bestSellers'    => $bestSellers,
            'looks'          => array_slice($looks, 0, 3),
            'categoryCards'  => $categoryCards,
            'studioData'     => $studioData,
        ]));
    }

    /**
     * Categories with how many pieces can be bought now and a picture of their own:
     * the category's image, else one of its products, else the shared editorial photograph.
     */
    private function categoryCards(): array
    {
        $categories = $this->db->table('categories')->where('is_active', 1)->orderBy('sort_order', 'ASC')->get()->getResultArray();

        $available = array_column($this->db->table('products p')
            ->select('p.category_id, COUNT(DISTINCT p.id) AS total')
            ->join('product_variants pv', 'pv.product_id = p.id AND pv.is_active = 1 AND pv.stock_on_hand > pv.reserved_stock')
            ->where('p.is_published', 1)
            ->where('p.deleted_at IS NULL')
            ->groupBy('p.category_id')
            ->get()->getResultArray(), 'total', 'category_id');

        return array_map(function (array $category) use ($available): array {
            $image = (string) ($category['image_path'] ?? '');
            if ($image === '' || ! is_file(FCPATH . ltrim($image, '/'))) {
                $row = $this->db->table('product_images pi')
                    ->select('pi.image_path')
                    ->join('products p', 'p.id = pi.product_id')
                    ->where('p.category_id', $category['id'])
                    ->where('p.is_published', 1)
                    ->where('p.deleted_at IS NULL')
                    ->orderBy('pi.is_primary', 'DESC')->orderBy('p.id', 'DESC')
                    ->get(1)->getRowArray();
                $image = $row['image_path'] ?? '/assets/images/homepage/collection-intro.jpg';
            }

            return $category + [
                'image'     => $image,
                'is_photo'  => str_contains($image, '/homepage/'),
                'available' => (int) ($available[$category['id']] ?? 0),
            ];
        }, $categories);
    }

    public function page(string $slug): string
    {
        $pages = [
            'privacy-policy' => [
                'title'   => 'Privacy Policy',
                'eyebrow' => 'DATA STEWARDSHIP',
                'lead'    => 'Respecting your personal information.',
                'body'    => 'FOX APPARELS collects only the contact and delivery details required to fulfil your orders, maintain your saved Style Studio looks, and provide requested client updates.',
            ],
            'terms' => [
                'title'   => 'Terms of Service',
                'eyebrow' => 'LEGAL',
                'lead'    => 'Conditions of storefront use.',
                'body'    => 'All product availability, pricing in Indian Rupees (₹), and order confirmations are subject to real-time inventory verification by FOX APPARELS.',
            ],
        ];

        $page = $pages[$slug] ?? $pages['terms'];

        return view('storefront/policy', $this->storeViewData([
            'pageTitle' => $page['title'] . ' — FOX APPARELS',
            'page'      => $page,
            'slug'      => $slug,
        ]));
    }

    public function sitemap()
    {
        $products = $this->db->table('products')->select('slug, updated_at')->where('is_published', 1)->get()->getResultArray();
        $categories = $this->db->table('categories')->select('slug')->where('is_active', 1)->get()->getResultArray();

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach (['', 'shop', 'collections', 'accessories', 'new-arrivals', 'trending', 'best-sellers', 'offers', 'style-studio', 'about', 'contact', 'tailoring', 'size-guide', 'materials-care', 'faq', 'shipping-policy', 'return-policy', 'cancellation-policy'] as $u) {
            $xml .= '<url><loc>' . esc(base_url($u)) . '</loc></url>' . "\n";
        }
        foreach ($categories as $c) {
            $xml .= '<url><loc>' . esc(base_url('category/' . $c['slug'])) . '</loc></url>' . "\n";
        }
        foreach ($products as $p) {
            $xml .= '<url><loc>' . esc(base_url('product/' . $p['slug'])) . '</loc></url>' . "\n";
        }
        $xml .= '</urlset>';

        return $this->response->setContentType('application/xml')->setBody($xml);
    }
}
