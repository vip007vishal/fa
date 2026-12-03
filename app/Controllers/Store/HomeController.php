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
        $sections = [];
        foreach ($sectionsRaw as $s) {
            $sections[$s['section_key']] = $s;
        }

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

        $newArrivals = $this->hydrateProducts($baseQuery()->where('p.is_new_arrival', 1)->orderBy('p.id', 'DESC')->limit(8)->get()->getResultArray());
        $trending    = $this->hydrateProducts($baseQuery()->where('p.is_trending', 1)->orderBy('p.views_count', 'DESC')->limit(4)->get()->getResultArray());
        $bestSellers = $this->hydrateProducts($baseQuery()->where('p.is_best_seller', 1)->orderBy('p.sales_count', 'DESC')->limit(4)->get()->getResultArray());
        $offers      = $this->hydrateProducts($baseQuery()->where('p.is_on_sale', 1)->orderBy('p.id', 'DESC')->limit(4)->get()->getResultArray());

        $lookProducts = $this->hydrateProducts($baseQuery()->whereIn('p.slug', ['espresso-knit-polo', 'champagne-tailored-chinos', 'espresso-penny-loafers'])->get()->getResultArray());

        $testimonials = $this->db->table('testimonials')
            ->where('is_approved', 1)
            ->where('is_featured', 1)
            ->orderBy('sort_order', 'ASC')
            ->limit(3)
            ->get()
            ->getResultArray();

        $studioService = new StyleStudioService($this->db);
        $studioData = $studioService->getStudioData();

        return view('homepage/index', $this->storeViewData([
            'pageTitle'    => 'FOX APPARELS — Luxury Menswear & Style Studio',
            'metaDesc'     => 'FOX APPARELS: Refined obsidian, ivory, and antique gold menswear. Explore our editorial collection and interactive FOX Style Studio.',
            'isHeroHeader' => true,
            'sections'     => $sections,
            'marquee'      => $marquee,
            'newArrivals'  => $newArrivals,
            'trending'     => $trending,
            'bestSellers'  => $bestSellers,
            'offers'       => $offers,
            'lookProducts' => $lookProducts,
            'testimonials' => $testimonials,
            'studioData'   => $studioData,
        ]));
    }

    public function page(string $slug): string
    {
        $pages = [
            'about' => [
                'title'   => 'About FOX APPARELS',
                'eyebrow' => 'THE HOUSE',
                'lead'    => 'A quieter kind of statement.',
                'body'    => 'FOX APPARELS is dedicated to considered menswear—combining architectural silhouettes, breathable natural fibres, and restrained antique-gold detailing. Every garment is engineered to pair effortlessly across our core obsidian, charcoal, ivory, and champagne stone palette.',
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
                'lead'    => 'Precision sizing across tops, bottoms, and footwear.',
                'body'    => 'Tops: S (Chest 38"), M (40"), L (42"), XL (44"), XXL (46"). Bottoms: Measured in waist inches (28, 30, 32, 34, 36) with a tailored modern taper. Footwear: Standard UK sizing (UK 7 to UK 11).',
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
