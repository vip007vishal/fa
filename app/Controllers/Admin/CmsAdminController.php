<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\AdminLogService;
use Config\Database;

class CmsAdminController extends BaseController
{
    public function index(): string
    {
        $db       = Database::connect();
        $sections = $db->table('homepage_sections')->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();
        $marquee  = $db->table('marquee_assets')->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();

        return view('admin/cms/index', [
            'pageTitle' => 'Campaigns & Homepage CMS — FOX APPARELS Admin',
            'activeNav' => 'cms',
            'sections'  => $sections,
            'marquee'   => $marquee,
        ]);
    }

    public function updateSection(int $id)
    {
        $db  = Database::connect();
        $sec = $db->table('homepage_sections')->where('id', $id)->get()->getRowArray();
        if (! $sec) {
            return redirect()->to('/admin/cms')->with('error', 'CMS section not found.');
        }

        $fields = [
            'eyebrow'            => trim((string) $this->request->getPost('eyebrow')),
            'title'              => trim((string) $this->request->getPost('title')),
            'subtitle'           => trim((string) $this->request->getPost('subtitle')),
            'body_text'          => trim((string) $this->request->getPost('body_text')),
            'cta_primary_text'   => trim((string) $this->request->getPost('cta_primary_text')),
            'cta_primary_url'    => trim((string) $this->request->getPost('cta_primary_url')),
            'cta_secondary_text' => trim((string) $this->request->getPost('cta_secondary_text')),
            'cta_secondary_url'  => trim((string) $this->request->getPost('cta_secondary_url')),
            'image_alt'          => trim((string) $this->request->getPost('image_alt')),
            'image_position'     => trim((string) $this->request->getPost('image_position')) ?: '50% 25%',
            'sort_order'         => (int) ($this->request->getPost('sort_order') ?: 0),
            'is_active'          => $this->request->getPost('is_active') ? 1 : 0,
            'updated_at'         => date('Y-m-d H:i:s'),
        ];

        $desktopUpload = $this->handleCampaignUpload('image_desktop_file', $sec['section_key'] . '-desktop');
        if ($desktopUpload['error'] !== null) {
            return redirect()->to('/admin/cms')->with('error', $desktopUpload['error']);
        }
        if ($desktopUpload['path'] !== null) {
            $fields['image_desktop'] = $desktopUpload['path'];
        }

        $mobileUpload = $this->handleCampaignUpload('image_mobile_file', $sec['section_key'] . '-mobile');
        if ($mobileUpload['error'] !== null) {
            return redirect()->to('/admin/cms')->with('error', $mobileUpload['error']);
        }
        if ($mobileUpload['path'] !== null) {
            $fields['image_mobile'] = $mobileUpload['path'];
        }

        $db->table('homepage_sections')->where('id', $id)->update($fields);
        AdminLogService::log('cms_section_updated', 'homepage_section', $id, $sec['section_key'], $db);

        return redirect()->to('/admin/cms')->with('success', 'Section "' . $sec['section_key'] . '" updated.');
    }

    private function handleCampaignUpload(string $fieldName, string $prefix): array
    {
        $file = $this->request->getFile($fieldName);
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return ['path' => null, 'error' => null];
        }
        if (! $file->isValid() || $file->hasMoved()) {
            return ['path' => null, 'error' => 'Invalid file upload for ' . $fieldName . '.'];
        }
        $ext = strtolower($file->guessExtension() ?: $file->getExtension());
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return ['path' => null, 'error' => 'Campaign images must be JPG, PNG, or WebP.'];
        }
        if ($file->getSizeByUnit('kb') > 5120) {
            return ['path' => null, 'error' => 'Campaign images must be 5 MB or smaller.'];
        }
        $dir = FCPATH . 'assets/images/homepage';
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $name = url_title($prefix, '-', true) . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
        $file->move($dir, $name);

        return ['path' => '/assets/images/homepage/' . $name, 'error' => null];
    }

    public function storeMarquee()
    {
        $label = trim((string) $this->request->getPost('label'));
        if ($label === '') {
            return redirect()->to('/admin/cms')->with('error', 'Marquee label is required.');
        }
        $db = Database::connect();
        $db->table('marquee_assets')->insert([
            'label'      => $label,
            'sublabel'   => trim((string) $this->request->getPost('sublabel')),
            'sort_order' => (int) ($this->request->getPost('sort_order') ?: 0),
            'is_active'  => $this->request->getPost('is_active') ? 1 : 0,
        ]);
        AdminLogService::log('marquee_created', 'marquee_asset', (int) $db->insertID(), $label, $db);
        return redirect()->to('/admin/cms')->with('success', 'Marquee item added.');
    }

    public function updateMarquee(int $id)
    {
        $label = trim((string) $this->request->getPost('label'));
        if ($label === '') {
            return redirect()->to('/admin/cms')->with('error', 'Marquee label is required.');
        }
        $db = Database::connect();
        $db->table('marquee_assets')->where('id', $id)->update([
            'label'      => $label,
            'sublabel'   => trim((string) $this->request->getPost('sublabel')),
            'sort_order' => (int) ($this->request->getPost('sort_order') ?: 0),
            'is_active'  => $this->request->getPost('is_active') ? 1 : 0,
        ]);
        AdminLogService::log('marquee_updated', 'marquee_asset', $id, $label, $db);
        return redirect()->to('/admin/cms')->with('success', 'Marquee item updated.');
    }

    public function deleteMarquee(int $id)
    {
        $db = Database::connect();
        $db->table('marquee_assets')->where('id', $id)->delete();
        AdminLogService::log('marquee_deleted', 'marquee_asset', $id, null, $db);
        return redirect()->to('/admin/cms')->with('success', 'Marquee item removed.');
    }

    public function coupons(): string
    {
        $db   = Database::connect();
        $subQ = trim((string) $this->request->getGet('sub_q'));

        $subBuilder = $db->table('newsletter_subscribers')->orderBy('subscribed_at', 'DESC');
        if ($subQ !== '') {
            $subBuilder->like('email', $subQ);
        }

        return view('admin/cms/coupons', [
            'pageTitle'   => 'Offers & Subscribers — FOX APPARELS Admin',
            'activeNav'   => 'coupons',
            'coupons'     => $db->table('coupons')->orderBy('id', 'DESC')->get()->getResultArray(),
            'subscribers' => $subBuilder->get()->getResultArray(),
            'subQuery'    => $subQ,
        ]);
    }

    public function storeCoupon()
    {
        $db   = Database::connect();
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $type = (string) $this->request->getPost('discount_type');
        $val  = (float) $this->request->getPost('discount_value');

        if ($code === '' || ! in_array($type, ['percentage', 'fixed'], true) || $val <= 0) {
            return redirect()->to('/admin/coupons')->with('error', 'Valid coupon code, type, and positive discount value are required.');
        }
        if ($type === 'percentage' && $val > 95) {
            return redirect()->to('/admin/coupons')->with('error', 'Percentage discount cannot exceed 95%.');
        }
        if ($db->table('coupons')->where('code', $code)->countAllResults()) {
            return redirect()->to('/admin/coupons')->with('error', 'Coupon code "' . $code . '" already exists.');
        }

        $now = date('Y-m-d H:i:s');
        $db->table('coupons')->insert([
            'code'                => $code,
            'description'         => trim((string) $this->request->getPost('description')),
            'discount_type'       => $type,
            'discount_value'      => $val,
            'min_order_amount'    => max(0, (float) ($this->request->getPost('min_order_amount') ?: 0)),
            'max_discount_amount' => $this->request->getPost('max_discount_amount') !== '' ? (float) $this->request->getPost('max_discount_amount') : null,
            'usage_limit'         => $this->request->getPost('usage_limit') !== '' ? (int) $this->request->getPost('usage_limit') : null,
            'starts_at'           => $this->request->getPost('starts_at') ?: null,
            'expires_at'          => $this->request->getPost('expires_at') ?: null,
            'is_active'           => $this->request->getPost('is_active') ? 1 : 0,
            'created_at'          => $now,
            'updated_at'          => $now,
        ]);
        AdminLogService::log('coupon_created', 'coupon', (int) $db->insertID(), $code, $db);

        return redirect()->to('/admin/coupons')->with('success', 'Offer code "' . $code . '" created.');
    }

    public function updateCoupon(int $id)
    {
        $db     = Database::connect();
        $coupon = $db->table('coupons')->where('id', $id)->get()->getRowArray();
        if (! $coupon) {
            return redirect()->to('/admin/coupons')->with('error', 'Coupon not found.');
        }

        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $type = (string) $this->request->getPost('discount_type');
        $val  = (float) $this->request->getPost('discount_value');
        if ($code === '' || ! in_array($type, ['percentage', 'fixed'], true) || $val <= 0) {
            return redirect()->to('/admin/coupons')->with('error', 'Valid coupon code, type, and positive discount value are required.');
        }
        if ($type === 'percentage' && $val > 95) {
            return redirect()->to('/admin/coupons')->with('error', 'Percentage discount cannot exceed 95%.');
        }
        if ($db->table('coupons')->where('code', $code)->where('id !=', $id)->countAllResults()) {
            return redirect()->to('/admin/coupons')->with('error', 'Another coupon already uses "' . $code . '".');
        }

        $db->table('coupons')->where('id', $id)->update([
            'code'                => $code,
            'description'         => trim((string) $this->request->getPost('description')),
            'discount_type'       => $type,
            'discount_value'      => $val,
            'min_order_amount'    => max(0, (float) ($this->request->getPost('min_order_amount') ?: 0)),
            'max_discount_amount' => $this->request->getPost('max_discount_amount') !== '' ? (float) $this->request->getPost('max_discount_amount') : null,
            'usage_limit'         => $this->request->getPost('usage_limit') !== '' ? (int) $this->request->getPost('usage_limit') : null,
            'starts_at'           => $this->request->getPost('starts_at') ?: null,
            'expires_at'          => $this->request->getPost('expires_at') ?: null,
            'is_active'           => $this->request->getPost('is_active') ? 1 : 0,
            'updated_at'          => date('Y-m-d H:i:s'),
        ]);
        AdminLogService::log('coupon_updated', 'coupon', $id, $code, $db);

        return redirect()->to('/admin/coupons')->with('success', 'Offer code "' . $code . '" updated.');
    }

    public function toggleCoupon(int $id)
    {
        $db     = Database::connect();
        $coupon = $db->table('coupons')->where('id', $id)->get()->getRowArray();
        if ($coupon) {
            $db->table('coupons')->where('id', $id)->update([
                'is_active'  => $coupon['is_active'] ? 0 : 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            AdminLogService::log('coupon_toggled', 'coupon', $id, $coupon['code'], $db);
        }
        return redirect()->to('/admin/coupons')->with('success', 'Offer status updated.');
    }

    public function deleteCoupon(int $id)
    {
        $db     = Database::connect();
        $coupon = $db->table('coupons')->where('id', $id)->get()->getRowArray();
        if (! $coupon) {
            return redirect()->to('/admin/coupons')->with('error', 'Coupon not found.');
        }
        if ((int) $coupon['used_count'] > 0) {
            $db->table('coupons')->where('id', $id)->update(['is_active' => 0, 'updated_at' => date('Y-m-d H:i:s')]);
            AdminLogService::log('coupon_archived', 'coupon', $id, $coupon['code'], $db);
            return redirect()->to('/admin/coupons')->with('success', 'Coupon "' . $coupon['code'] . '" has order usage history, so it was deactivated instead of deleted.');
        }
        $db->table('coupons')->where('id', $id)->delete();
        AdminLogService::log('coupon_deleted', 'coupon', $id, $coupon['code'], $db);
        return redirect()->to('/admin/coupons')->with('success', 'Coupon deleted.');
    }

    public function toggleSubscriber(int $id)
    {
        $db  = Database::connect();
        $sub = $db->table('newsletter_subscribers')->where('id', $id)->get()->getRowArray();
        if ($sub) {
            $next = $sub['status'] === 'subscribed' ? 'unsubscribed' : 'subscribed';
            $db->table('newsletter_subscribers')->where('id', $id)->update(['status' => $next]);
            AdminLogService::log('subscriber_' . $next, 'newsletter_subscriber', $id, $sub['email'], $db);
        }
        return redirect()->to('/admin/coupons')->with('success', 'Subscriber status updated.');
    }

    public function settings(): string
    {
        $db        = Database::connect();
        $logAction = trim((string) $this->request->getGet('log_action'));
        $logEntity = trim((string) $this->request->getGet('log_entity'));

        $rows = $db->table('site_settings')->get()->getResultArray();
        $map  = [];
        foreach ($rows as $r) {
            $map[$r['setting_key']] = $r['setting_value'];
        }

        $logBuilder = $db->table('admin_activity_logs l')
            ->select('l.*, u.name AS admin_name')
            ->join('users u', 'u.id = l.user_id', 'left')
            ->orderBy('l.created_at', 'DESC')
            ->limit(50);

        if ($logAction !== '') {
            $logBuilder->like('l.action', $logAction);
        }
        if ($logEntity !== '') {
            $logBuilder->where('l.entity_type', $logEntity);
        }

        return view('admin/cms/settings', [
            'pageTitle' => 'Global Settings & Appearance — FOX APPARELS Admin',
            'activeNav' => 'settings',
            'settings'  => $map,
            'zones'     => $db->table('shipping_zones')->orderBy('id', 'ASC')->get()->getResultArray(),
            'logs'      => $logBuilder->get()->getResultArray(),
            'logAction' => $logAction,
            'logEntity' => $logEntity,
        ]);
    }

    public function saveSettings()
    {
        $db  = Database::connect();
        $now = date('Y-m-d H:i:s');

        if ($this->request->getPost('reset_appearance')) {
            $appearanceDefaults = [
                'brand_primary_hex'   => '#171715',
                'brand_secondary_hex' => '#30221D',
                'brand_accent_hex'    => '#C3AE7D',
                'page_bg_hex'         => '#F5F2EA',
                'header_bg_hex'       => '#FAF9F5',
                'btn_bg_hex'          => '#171715',
                'btn_text_hex'        => '#F5F2EA',
                'border_hex'          => '#DCDAD1',
                'heading_font'        => 'Cormorant Garamond',
                'body_font'           => 'Manrope',
                'button_style'        => 'sharp',
                'card_style'          => 'editorial',
                'header_style'        => 'floating',
            ];
            foreach ($appearanceDefaults as $k => $v) {
                $this->upsertSetting($db, $k, $v, 'appearance', $now);
            }
            AdminLogService::log('appearance_reset', 'site_settings', null, 'Restored luxury ivory defaults', $db);
            return redirect()->to('/admin/settings#appearance')->with('success', 'Appearance restored to luxury ivory defaults.');
        }

        $post = (array) ($this->request->getPost('settings') ?? []);
        $hexKeys = ['brand_primary_hex', 'brand_secondary_hex', 'brand_accent_hex', 'page_bg_hex', 'header_bg_hex', 'btn_bg_hex', 'btn_text_hex', 'border_hex'];
        $enums   = [
            'heading_font' => ['Cormorant Garamond', 'Playfair Display'],
            'body_font'    => ['Manrope', 'Inter'],
            'button_style' => ['sharp', 'rounded'],
            'card_style'   => ['editorial', 'minimal'],
            'header_style' => ['floating', 'solid'],
            'studio_default_audience' => ['all', 'women', 'men', 'unisex'],
        ];

        foreach ($post as $key => $val) {
            $val = trim((string) $val);
            if (in_array($key, $hexKeys, true)) {
                if (! preg_match('/^#[0-9A-Fa-f]{6}$/', $val)) {
                    return redirect()->to('/admin/settings#appearance')->with('error', 'Invalid hex colour for ' . $key . '.');
                }
                $val = strtoupper($val);
            }
            if (isset($enums[$key]) && ! in_array($val, $enums[$key], true)) {
                return redirect()->to('/admin/settings#appearance')->with('error', 'Invalid option selected for ' . $key . '.');
            }
            $group = in_array($key, array_merge($hexKeys, ['heading_font', 'body_font', 'button_style', 'card_style', 'header_style']), true)
                ? 'appearance'
                : ($key === 'storefront_maintenance' ? 'system' : 'general');

            $this->upsertSetting($db, (string) $key, $val, $group, $now);
        }

        AdminLogService::log('settings_updated', 'site_settings', null, count($post) . ' setting(s) updated', $db);
        return redirect()->to('/admin/settings')->with('success', 'Settings saved.');
    }

    public function saveShippingZone(int $id)
    {
        $db   = Database::connect();
        $zone = $db->table('shipping_zones')->where('id', $id)->get()->getRowArray();
        if (! $zone) {
            return redirect()->to('/admin/settings#shipping')->with('error', 'Shipping zone not found.');
        }

        $db->table('shipping_zones')->where('id', $id)->update([
            'name'                    => trim((string) $this->request->getPost('name')) ?: $zone['name'],
            'flat_rate'               => max(0, (float) $this->request->getPost('flat_rate')),
            'free_shipping_threshold' => max(0, (float) $this->request->getPost('free_shipping_threshold')),
            'estimated_days'          => trim((string) $this->request->getPost('estimated_days')),
            'is_active'               => $this->request->getPost('is_active') ? 1 : 0,
        ]);
        AdminLogService::log('shipping_zone_updated', 'shipping_zone', $id, $zone['name'], $db);

        return redirect()->to('/admin/settings#shipping')->with('success', 'Shipping zone updated.');
    }

    private function upsertSetting($db, string $key, string $val, string $group, string $now): void
    {
        $exists = $db->table('site_settings')->where('setting_key', $key)->countAllResults();
        if ($exists) {
            $db->table('site_settings')->where('setting_key', $key)->update([
                'setting_value' => $val,
                'updated_at'    => $now,
            ]);
        } else {
            $db->table('site_settings')->insert([
                'setting_key'   => $key,
                'setting_value' => $val,
                'setting_group' => $group,
                'updated_at'    => $now,
            ]);
        }
    }
}
