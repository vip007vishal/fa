<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use Config\Database;

class StudioAdminController extends BaseController
{
    public function index(): string
    {
        $db = Database::connect();

        $items = $db->table('style_studio_items ssi')
            ->select('ssi.*, p.name AS product_name, p.is_published')
            ->join('products p', 'p.id = ssi.product_id')
            ->orderBy('ssi.slot', 'ASC')
            ->orderBy('ssi.sort_order', 'ASC')
            ->get()
            ->getResultArray();

        $themes  = $db->table('style_studio_themes')->orderBy('sort_order', 'ASC')->get()->getResultArray();
        $curated = $db->table('curated_outfits')->orderBy('sort_order', 'ASC')->get()->getResultArray();
        $licences = $db->table('asset_licence_records')->orderBy('id', 'DESC')->get()->getResultArray();

        $counts = [
            'top'      => count(array_filter($items, fn ($i) => $i['slot'] === 'top' && $i['is_active'])),
            'bottom'   => count(array_filter($items, fn ($i) => $i['slot'] === 'bottom' && $i['is_active'])),
            'footwear' => count(array_filter($items, fn ($i) => $i['slot'] === 'footwear' && $i['is_active'])),
            'themes'   => count(array_filter($themes, fn ($t) => $t['is_active'])),
        ];

        return view('admin/studio/index', [
            'pageTitle' => 'FOX Style Studio Management — Admin',
            'activeNav' => 'studio',
            'items'     => $items,
            'themes'    => $themes,
            'curated'   => $curated,
            'licences'  => $licences,
            'counts'    => $counts,
        ]);
    }

    public function toggleItem(int $id)
    {
        $db = Database::connect();
        $item = $db->table('style_studio_items')->where('id', $id)->get()->getRowArray();
        if ($item) {
            $db->table('style_studio_items')->where('id', $id)->update([
                'is_active'  => $item['is_active'] ? 0 : 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
        return redirect()->to('/admin/style-studio')->with('success', 'Studio item status updated.');
    }

    public function toggleTheme(int $id)
    {
        $db = Database::connect();
        $theme = $db->table('style_studio_themes')->where('id', $id)->get()->getRowArray();
        if ($theme) {
            $db->table('style_studio_themes')->where('id', $id)->update([
                'is_active'  => $theme['is_active'] ? 0 : 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
        return redirect()->to('/admin/style-studio')->with('success', 'Studio theme updated.');
    }
}
