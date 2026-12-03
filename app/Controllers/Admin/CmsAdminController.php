<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use Config\Database;

class CmsAdminController extends BaseController
{
    public function index(): string
    {
        $db = Database::connect();
        $sections = $db->table('homepage_sections')->orderBy('sort_order', 'ASC')->get()->getResultArray();
        $marquee  = $db->table('marquee_assets')->orderBy('sort_order', 'ASC')->get()->getResultArray();

        return view('admin/cms/index', [
            'pageTitle' => 'Homepage CMS — FOX APPARELS Admin',
            'activeNav' => 'cms',
            'sections'  => $sections,
            'marquee'   => $marquee,
        ]);
    }

    public function updateSection(int $id)
    {
        $db = Database::connect();
        $db->table('homepage_sections')->where('id', $id)->update([
            'eyebrow'          => trim((string) $this->request->getPost('eyebrow')),
            'title'            => trim((string) $this->request->getPost('title')),
            'subtitle'         => trim((string) $this->request->getPost('subtitle')),
            'body_text'        => trim((string) $this->request->getPost('body_text')),
            'cta_primary_text' => trim((string) $this->request->getPost('cta_primary_text')),
            'cta_primary_url'  => trim((string) $this->request->getPost('cta_primary_url')),
            'is_active'        => $this->request->getPost('is_active') ? 1 : 0,
            'updated_at'       => date('Y-m-d H:i:s'),
        ]);
        return redirect()->to('/admin/cms')->with('success', 'Homepage section updated.');
    }

    public function coupons(): string
    {
        $db = Database::connect();
        return view('admin/cms/coupons', [
            'pageTitle'   => 'Marketing & Coupons — Admin',
            'activeNav'   => 'coupons',
            'coupons'     => $db->table('coupons')->orderBy('id', 'DESC')->get()->getResultArray(),
            'subscribers' => $db->table('newsletter_subscribers')->orderBy('subscribed_at', 'DESC')->get()->getResultArray(),
        ]);
    }

    public function storeCoupon()
    {
        $db = Database::connect();
        $db->table('coupons')->insert([
            'code'             => strtoupper(trim((string) $this->request->getPost('code'))),
            'description'      => trim((string) $this->request->getPost('description')),
            'discount_type'    => (string) $this->request->getPost('discount_type'),
            'discount_value'   => (float) $this->request->getPost('discount_value'),
            'min_order_amount' => (float) ($this->request->getPost('min_order_amount') ?: 0),
            'is_active'        => 1,
            'created_at'       => date('Y-m-d H:i:s'),
            'updated_at'       => date('Y-m-d H:i:s'),
        ]);
        return redirect()->to('/admin/coupons')->with('success', 'Coupon created.');
    }

    public function settings(): string
    {
        $db = Database::connect();
        return view('admin/cms/settings', [
            'pageTitle' => 'Store Settings — Admin',
            'activeNav' => 'settings',
            'settings'  => $db->table('site_settings')->get()->getResultArray(),
            'logs'      => $db->table('admin_activity_logs')->orderBy('created_at', 'DESC')->limit(20)->get()->getResultArray(),
        ]);
    }

    public function saveSettings()
    {
        $db = Database::connect();
        $post = $this->request->getPost('settings') ?? [];
        foreach ($post as $key => $val) {
            $db->table('site_settings')->where('setting_key', $key)->update([
                'setting_value' => trim((string) $val),
                'updated_at'    => date('Y-m-d H:i:s'),
            ]);
        }
        return redirect()->to('/admin/settings')->with('success', 'Settings saved.');
    }
}
