<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use Config\Database;

class DashboardController extends BaseController
{
    public function index(): string
    {
        $db = Database::connect();

        $totalOrders     = $db->table('orders')->countAllResults();
        $pendingOrders   = $db->table('orders')->where('status', 'pending_confirmation')->countAllResults();
        $processingOrders = $db->table('orders')->whereIn('status', ['confirmed', 'processing', 'packed'])->countAllResults();
        $shippedOrders   = $db->table('orders')->whereIn('status', ['shipped', 'out_for_delivery'])->countAllResults();
        $deliveredOrders = $db->table('orders')->where('status', 'delivered')->countAllResults();

        $orderValueRow = $db->table('orders')
            ->selectSum('total_amount', 'total_val')
            ->whereNotIn('status', ['cancelled', 'rejected'])
            ->get()
            ->getRowArray();
        $submittedOrderValue = (float) ($orderValueRow['total_val'] ?? 0);

        $publishedProducts = $db->table('products')->where('is_published', 1)->where('deleted_at IS NULL')->countAllResults();
        $lowStockVariants  = $db->table('product_variants')->where('(stock_on_hand - reserved_stock) > 0 AND (stock_on_hand - reserved_stock) <= low_stock_threshold', null, false)->countAllResults();
        $outOfStockVariants = $db->table('product_variants')->where('(stock_on_hand - reserved_stock) <= 0', null, false)->countAllResults();
        $customersCount    = $db->table('users')->where('is_admin', 0)->countAllResults();

        $recentOrders = $db->table('orders')->orderBy('created_at', 'DESC')->limit(8)->get()->getResultArray();

        $statusBreakdown = $db->table('orders')
            ->select('status, COUNT(*) AS cnt')
            ->groupBy('status')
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
            'publishedProducts'   => $publishedProducts,
            'lowStockVariants'    => $lowStockVariants,
            'outOfStockVariants'  => $outOfStockVariants,
            'customersCount'      => $customersCount,
            'recentOrders'        => $recentOrders,
            'statusBreakdown'     => $statusBreakdown,
        ]);
    }
}
