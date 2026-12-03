<?php

namespace App\Controllers\Store;

/**
 * Editorial and client-service pages. Facts shown here come from the database
 * (sizes, product attributes, shipping zone, contact settings).
 */
class ContentController extends BaseStoreController
{
    private function content(string $view, string $title, string $description, array $data = []): string
    {
        return view('content/' . $view, $this->storeViewData($data + [
            'pageTitle'       => $title . ' — FOX APPARELS',
            'metaDescription' => $description,
            'contactEmail'    => fox_setting('contact_email'),
            'contactPhone'    => fox_setting('contact_phone'),
            'contactHours'    => fox_setting('contact_hours'),
            'zone'            => $this->db->table('shipping_zones')->where('is_active', 1)->orderBy('id', 'ASC')->get()->getRowArray(),
        ]));
    }

    public function tailoring(): string
    {
        $rows = $this->db->table('products')
            ->select('name, slug, fit, fabric, material')
            ->where('is_published', 1)->where('deleted_at', null)
            ->where("TRIM(COALESCE(fit, '')) <>", '')
            ->orderBy('name', 'ASC')->get()->getResultArray();

        $fits = [];
        foreach ($rows as $row) {
            $fits[ucfirst(strtolower(trim($row['fit'])))][] = $row;
        }
        ksort($fits);

        return $this->content('tailoring', 'Tailoring & Fit', 'How silhouettes and fits differ, how to choose a size and how to measure yourself.', ['fits' => $fits]);
    }

    public function sizeGuide(): string
    {
        $sizes = [];
        foreach ($this->db->table('product_sizes')->orderBy('sort_order', 'ASC')->get()->getResultArray() as $size) {
            $sizes[$size['size_group']][] = $size;
        }

        return $this->content('size_guide', 'Size & Fit Guide', 'Available sizes for tops, bottoms and footwear, and how to measure.', ['sizes' => $sizes]);
    }

    public function materialsCare(): string
    {
        $rows = $this->db->table('products p')
            ->select('c.name AS category, c.slug AS category_slug, p.material, p.fabric, p.care_instructions')
            ->join('categories c', 'c.id = p.category_id')
            ->where('p.is_published', 1)->where('p.deleted_at', null)
            ->orderBy('c.sort_order', 'ASC')->get()->getResultArray();

        $care = [];
        $materials = [];
        foreach ($rows as $row) {
            $instruction = trim((string) $row['care_instructions']);
            if ($instruction !== '') {
                $care[$instruction][$row['category_slug']] = $row['category'];
            }
            foreach (['material', 'fabric'] as $key) {
                $value = trim((string) $row[$key]);
                if ($value === '') {
                    continue;
                }
                $name = ucfirst(strtolower($value));
                $materials[$name]['categories'][$row['category_slug']] = $row['category'];
                if ($instruction !== '') {
                    $materials[$name]['care'][$instruction] = $instruction;
                }
            }
        }
        ksort($materials);

        return $this->content('materials_care', 'Materials & Care', 'Care notes recorded for FOX APPARELS pieces, with storage and label guidance.', ['care' => $care, 'materials' => $materials]);
    }

    public function faq(): string
    {
        return $this->content('faq', 'Questions & Answers', 'Products, sizing, the Style Studio, orders, delivery, returns, accounts and tracking.');
    }

    public function about(): string
    {
        return $this->content('about', 'About FOX APPARELS', 'The FOX APPARELS wardrobe idea and the Style Studio.');
    }

    public function contact(): string
    {
        return $this->content('contact', 'Concierge & Contact', 'Contact the FOX APPARELS concierge about sizing, styling and orders.');
    }

    public function shipping(): string
    {
        return $this->content('shipping', 'Shipping', 'Order confirmation, dispatch, delivery estimates and shipping charges.');
    }

    public function returns(): string
    {
        return $this->content('returns', 'Returns & Exchanges', 'The 14-day return and size exchange window and how to request it.');
    }

    public function cancellation(): string
    {
        return $this->content('cancellation', 'Cancellations', 'When an order can be cancelled and how to ask.');
    }
}
