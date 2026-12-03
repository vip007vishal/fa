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

        $categoryCounts = array_column($this->db->table('products')
            ->select('category_id, COUNT(*) AS total')
            ->where('is_published', 1)
            ->where('deleted_at IS NULL')
            ->groupBy('category_id')
            ->get()
            ->getResultArray(), 'total', 'category_id');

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
            'categoryCounts' => $categoryCounts,
            'studioData'     => $studioData,
        ]));
    }

    public function page(string $slug): string
    {
        $pages = [
            'about' => [
                'title'   => 'About FOX APPARELS',
                'eyebrow' => 'THE HOUSE',
                'lead'    => 'Wear your own story.',
                'body'    => 'FOX APPARELS designs for the wardrobe you actually live in: clean tailoring, soft knitwear and footwear with a point of view. Every piece is chosen to pair easily with the others, which is why you can put them together yourself in the FOX Style Studio.',
            ],
            'contact' => [
                'title'   => 'Concierge & Contact',
                'eyebrow' => 'CLIENT SERVICES',
                'lead'    => 'Personal styling & order assistance.',
                'body'    => 'Reach our client concierge at ' . fox_setting('contact_email', 'concierge@foxapparels.com') . ' or call ' . fox_setting('contact_phone', '+91 22 4000 8899') . ' Monday through Saturday, 10:00 AM to 7:00 PM IST.',
            ],
            'size-guide' => [
                'title'   => 'Size & Fit Guide',
                'eyebrow' => 'TAILORING MEASUREMENTS',
                'lead'    => 'Sizing across tops, bottoms and footwear.',
                'body'    => 'Tops: XS to XL. Bottoms: waist in inches (26 to 36). Footwear: UK sizing (UK 3 to UK 11). The sizes offered for each piece, and their availability, are shown on its product page.',
            ],
            'faq' => [
                'title'   => 'Frequently Asked Questions',
                'eyebrow' => 'INFORMATION',
                'lead'    => 'Answers regarding orders, sizing, and the FOX Style Studio.',
                'body'    => 'Orders submitted through FOX APPARELS are confirmed by our atelier concierge prior to dispatch. You may track any order using your unique FOX order reference and email address.',
            ],
            'shipping-policy' => [
                'title'   => 'Shipping Policy',
                'eyebrow' => 'DISPATCH & DELIVERY',
                'lead'    => 'Complimentary Pan-India shipping on orders above ₹2,999.',
                'body'    => 'Confirmed orders are carefully packed and dispatched within 24–48 business hours. Standard express delivery takes 3–5 business days across India.',
            ],
            'return-policy' => [
                'title'   => 'Returns & Exchanges',
                'eyebrow' => 'CLIENT ASSURANCE',
                'lead'    => '14-day unworn return and size exchange window.',
                'body'    => 'Garments must be returned unworn, unwashed, and with all original FOX APPARELS tags intact. Exchanges for alternate sizes are prioritised subject to variant availability.',
            ],
            'cancellation-policy' => [
                'title'   => 'Cancellation Policy',
                'eyebrow' => 'ORDER MODIFICATIONS',
                'lead'    => 'Flexible cancellation before dispatch.',
                'body'    => 'Orders in Pending Confirmation or Confirmed status may be cancelled directly from your account or by contacting our concierge prior to shipment.',
            ],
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

        $page = $pages[$slug] ?? $pages['about'];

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
        foreach (['', 'shop', 'collections', 'new-arrivals', 'trending', 'best-sellers', 'offers', 'about', 'contact'] as $u) {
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
