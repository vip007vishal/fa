<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// Storefront & Editorial Pages
$routes->get('/', 'Store\HomeController::index');
$routes->get('sitemap.xml', 'Store\HomeController::sitemap');
$routes->get('about', 'Store\HomeController::page/about');
$routes->get('contact', 'Store\HomeController::page/contact');
$routes->get('size-guide', 'Store\HomeController::page/size-guide');
$routes->get('faq', 'Store\HomeController::page/faq');
$routes->get('shipping-policy', 'Store\HomeController::page/shipping-policy');
$routes->get('return-policy', 'Store\HomeController::page/return-policy');
$routes->get('cancellation-policy', 'Store\HomeController::page/cancellation-policy');
$routes->get('privacy-policy', 'Store\HomeController::page/privacy-policy');
$routes->get('terms', 'Store\HomeController::page/terms');

// Catalogue, Collections & Product Pages
$routes->get('shop', 'Catalogue\ShopController::index');
$routes->get('collections', 'Catalogue\ShopController::collections');
$routes->get('collections/(:segment)', 'Catalogue\ShopController::collectionDetail/$1');
$routes->get('category/(:segment)', 'Catalogue\ShopController::category/$1');
$routes->get('new-arrivals', 'Catalogue\ShopController::curatedList/new-arrivals');
$routes->get('trending', 'Catalogue\ShopController::curatedList/trending');
$routes->get('best-sellers', 'Catalogue\ShopController::curatedList/best-sellers');
$routes->get('offers', 'Catalogue\ShopController::curatedList/offers');
$routes->get('product/(:segment)', 'Catalogue\ShopController::detail/$1');

// Cart, Wishlist & Order Submission (No Payment)
$routes->get('cart', 'Cart\CartController::index');
$routes->get('wishlist', 'Cart\CartController::wishlist');
$routes->get('checkout', 'Orders\CheckoutController::index');
$routes->post('checkout/submit', 'Orders\CheckoutController::submit');
$routes->get('order-confirmation/(:segment)', 'Orders\CheckoutController::confirmation/$1');
$routes->match(['get', 'post'], 'track-order', 'Orders\CheckoutController::track');

// Storefront AJAX API
$routes->group('api', static function ($routes) {
    $routes->get('search', 'Catalogue\ShopController::ajaxSearch');
    $routes->get('products/filter', 'Catalogue\ShopController::ajaxFilter');
    $routes->get('cart', 'Cart\CartController::ajaxGet');
    $routes->post('cart/add', 'Cart\CartController::ajaxAdd');
    $routes->post('cart/update', 'Cart\CartController::ajaxUpdate');
    $routes->post('cart/coupon', 'Cart\CartController::ajaxApplyCoupon');
    $routes->post('wishlist/toggle', 'Cart\CartController::ajaxWishlistToggle');
    $routes->post('newsletter', 'Cart\CartController::ajaxNewsletter');
    $routes->post('studio/shuffle', 'Cart\CartController::ajaxStudioShuffle');
    $routes->post('studio/add-look', 'Cart\CartController::ajaxStudioAddLook');
    $routes->post('studio/save-look', 'Cart\CartController::ajaxStudioSaveLook');
});

// Customer Account
$routes->get('account/login', 'Account\AccountController::loginForm');
$routes->post('account/login', 'Account\AccountController::loginPost');
$routes->get('account/register', 'Account\AccountController::registerForm');
$routes->post('account/register', 'Account\AccountController::registerPost');
$routes->get('account/logout', 'Account\AccountController::logout');

$routes->group('account', ['filter' => 'customer_auth'], static function ($routes) {
    $routes->get('/', 'Account\AccountController::dashboard');
    $routes->get('orders', 'Account\AccountController::orders');
    $routes->get('orders/(:segment)', 'Account\AccountController::orderDetail/$1');
    $routes->post('profile', 'Account\AccountController::profilePost');
    $routes->post('addresses', 'Account\AccountController::addressPost');
});

// Administration Auth
$routes->get('admin/login', 'Admin\AdminAuthController::loginForm');
$routes->post('admin/login', 'Admin\AdminAuthController::loginPost');
$routes->get('admin/logout', 'Admin\AdminAuthController::logout');

// Administration Application
$routes->group('admin', ['filter' => 'admin_auth'], static function ($routes) {
    $routes->get('/', 'Admin\DashboardController::index');
    $routes->get('products', 'Admin\ProductAdminController::products');
    $routes->get('products/create', 'Admin\ProductAdminController::createForm');
    $routes->post('products/store', 'Admin\ProductAdminController::store');
    $routes->get('products/edit/(:num)', 'Admin\ProductAdminController::editForm/$1');
    $routes->post('products/update/(:num)', 'Admin\ProductAdminController::update/$1');
    $routes->get('categories', 'Admin\ProductAdminController::categories');

    $routes->get('inventory', 'Admin\ProductAdminController::inventory');
    $routes->post('inventory/adjust', 'Admin\ProductAdminController::adjustStock');
    $routes->get('inventory/export', 'Admin\ProductAdminController::exportInventoryCsv');

    $routes->get('orders', 'Admin\OrderAdminController::index');
    $routes->get('orders/(:num)', 'Admin\OrderAdminController::detail/$1');
    $routes->post('orders/(:num)/status', 'Admin\OrderAdminController::updateStatus/$1');
    $routes->get('customers', 'Admin\OrderAdminController::customers');

    $routes->get('style-studio', 'Admin\StudioAdminController::index');
    $routes->post('style-studio/item/(:num)/toggle', 'Admin\StudioAdminController::toggleItem/$1');
    $routes->post('style-studio/item/store', 'Admin\StudioAdminController::storeItem');
    $routes->post('style-studio/item/(:num)/update', 'Admin\StudioAdminController::updateItem/$1');
    $routes->post('style-studio/theme/(:num)/toggle', 'Admin\StudioAdminController::toggleTheme/$1');

    $routes->get('cms', 'Admin\CmsAdminController::index');
    $routes->post('cms/section/(:num)', 'Admin\CmsAdminController::updateSection/$1');
    $routes->get('coupons', 'Admin\CmsAdminController::coupons');
    $routes->post('coupons/store', 'Admin\CmsAdminController::storeCoupon');
    $routes->get('settings', 'Admin\CmsAdminController::settings');
    $routes->post('settings/save', 'Admin\CmsAdminController::saveSettings');
});
