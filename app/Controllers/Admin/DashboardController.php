<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use Config\Database;

class DashboardController extends BaseController
{
    public function index(): string
    {
        $db = Database::connect();

        $totalOrders      = $db->table('orders')->countAllResults();
        $pendingOrders    = $db->table('orders')->where('status', 'pending_confirmation')->countAllResults();
        $processingOrders = $db->table('orders')->whereIn('status', ['confirmed', 'processing', 'packed'])->countAllResults();
        $shippedOrders    = $db->table('orders')->whereIn('status', ['shipped', 'out_for_delivery'])->countAllResults();
        $deliveredOrders  = $db->table('orders')->where('status', 'delivered')->countAllResults();

        $orderValueRow = $db->table('orders')
            ->selectSum('total_amount', 'total_val')
            ->whereNotIn('status', ['cancelled', 'rejected'])
            ->get()
            ->getRowArray();
        $submittedOrderValue = (float) ($orderValueRow['total_val'] ?? 0);

        $totalProducts     = $db->table('products')->where('deleted_at IS NULL', null, false)->countAllResults();
        $publishedProducts = $db->table('products')->where('is_published', 1)->where('deleted_at IS NULL', null, false)->countAllResults();
        $draftProducts     = $db->table('products')->where('is_published', 0)->where('deleted_at IS NULL', null, false)->countAllResults();
        $archivedProducts  = $db->table('products')->where('deleted_at IS NOT NULL', null, false)->countAllResults();

        $lowStockVariants   = $db->table('product_variants')->where('(stock_on_hand - reserved_stock) > 0 AND (stock_on_hand - reserved_stock) <= low_stock_threshold', null, false)->countAllResults();
        $outOfStockVariants = $db->table('product_variants')->where('(stock_on_hand - reserved_stock) <= 0', null, false)->countAllResults();
        $customersCount     = $db->table('users')->where('is_admin', 0)->where('deleted_at IS NULL', null, false)->countAllResults();
        $activeOffers       = $db->table('coupons')->where('is_active', 1)->countAllResults();
        $activeThemes       = $db->table('style_studio_themes')->where('is_active', 1)->countAllResults();

        $recentOrders = $db->table('orders')->orderBy('created_at', 'DESC')->limit(8)->get()->getResultArray();

        $lowStockItems = $db->table('product_variants pv')
            ->select('pv.id, pv.sku, pv.stock_on_hand, pv.reserved_stock, pv.low_stock_threshold, p.id AS product_id, p.name AS product_name, pc.name AS colour_name, ps.name AS size_name')
            ->join('products p', 'p.id = pv.product_id')
            ->join('product_colours pc', 'pc.id = pv.colour_id')
            ->join('product_sizes ps', 'ps.id = pv.size_id')
            ->where('p.deleted_at IS NULL', null, false)
            ->where('(pv.stock_on_hand - pv.reserved_stock) <= pv.low_stock_threshold', null, false)
            ->orderBy('(pv.stock_on_hand - pv.reserved_stock)', 'ASC')
            ->limit(8)
            ->get()
            ->getResultArray();

        $recentProducts = $db->table('products p')
            ->select('p.id, p.name, p.sku, p.regular_price, p.sale_price, p.is_published, p.updated_at, c.name AS category_name')
            ->join('categories c', 'c.id = p.category_id', 'left')
            ->where('p.deleted_at IS NULL', null, false)
            ->orderBy('p.updated_at', 'DESC')
            ->limit(6)
            ->get()
            ->getResultArray();

        return view('admin/dashboard', [
            'pageTitle'           => 'Dashboard — FOX APPARELS Admin',
            'activeNav'           => 'dashboard',
            'totalOrders'         => $totalOrders,
            'pendingOrders'       => $pendingOrders,
            'processingOrders'    => $processingOrders,
            'shippedOrders'       => $shippedOrders,
            'deliveredOrders'     => $deliveredOrders,
            'submittedOrderValue' => $submittedOrderValue,
            'totalProducts'       => $totalProducts,
            'publishedProducts'   => $publishedProducts,
            'draftProducts'       => $draftProducts,
            'archivedProducts'    => $archivedProducts,
            'lowStockVariants'    => $lowStockVariants,
            'outOfStockVariants'  => $outOfStockVariants,
            'customersCount'      => $customersCount,
            'activeOffers'        => $activeOffers,
            'activeThemes'        => $activeThemes,
            'recentOrders'        => $recentOrders,
            'lowStockItems'       => $lowStockItems,
            'recentProducts'      => $recentProducts,
            'maintenanceMode'     => fox_setting('storefront_maintenance', '0') === '1',
        ]);
    }
}
