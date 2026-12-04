<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// Storefront & Editorial Pages
$routes->get('/', 'Store\HomeController::index');
$routes->get('sitemap.xml', 'Store\HomeController::sitemap');
$routes->get('about', 'Store\ContentController::about');
$routes->get('contact', 'Store\ContentController::contact');
$routes->get('tailoring', 'Store\ContentController::tailoring');
$routes->get('materials-care', 'Store\ContentController::materialsCare');
$routes->get('size-guide', 'Store\ContentController::sizeGuide');
$routes->get('faq', 'Store\ContentController::faq');
$routes->get('shipping-policy', 'Store\ContentController::shipping');
$routes->get('return-policy', 'Store\ContentController::returns');
$routes->get('cancellation-policy', 'Store\ContentController::cancellation');
$routes->get('privacy-policy', 'Store\HomeController::page/privacy-policy');
$routes->get('terms', 'Store\HomeController::page/terms');

// Catalogue, Collections & Product Pages
$routes->get('shop', 'Catalogue\ShopController::index');
$routes->get('collections', 'Catalogue\ShopController::collections');
$routes->get('collections/(:segment)', 'Catalogue\ShopController::collectionDetail/$1');
$routes->get('accessories', 'Catalogue\ShopController::accessories');
$routes->get('category/(:segment)', 'Catalogue\ShopController::category/$1');
$routes->get('new-arrivals', 'Catalogue\ShopController::curatedList/new-arrivals');
$routes->get('trending', 'Catalogue\ShopController::curatedList/trending');
$routes->get('best-sellers', 'Catalogue\ShopController::curatedList/best-sellers');
$routes->get('offers', 'Catalogue\ShopController::curatedList/offers');
$routes->get('product/(:segment)', 'Catalogue\ShopController::detail/$1');

// Cart, Wishlist & Order Submission (No Payment)
$routes->get('cart', 'Cart\CartController::index');
$routes->get('wishlist', 'Cart\CartController::wishlist');
$routes->get('style-studio', 'Catalogue\ShopController::studio');
$routes->get('checkout', 'Orders\CheckoutController::index', ['filter' => 'customer_auth']);
$routes->post('checkout/submit', 'Orders\CheckoutController::submit', ['filter' => 'customer_auth']);
$routes->get('order-confirmation/(:segment)', 'Orders\CheckoutController::confirmation/$1', ['filter' => 'customer_auth']);
$routes->match(['get', 'post'], 'track-order', 'Orders\CheckoutController::track');

// Storefront AJAX API
$routes->group('api', static function ($routes) {
    $routes->get('search', 'Catalogue\ShopController::ajaxSearch');
    $routes->get('products/filter', 'Catalogue\ShopController::ajaxFilter');
    $routes->get('cart', 'Cart\CartController::ajaxGet');
    $routes->post('cart/add', 'Cart\CartController::ajaxAdd');
    $routes->post('cart/update', 'Cart\CartController::ajaxUpdate');
    $routes->post('cart/remove', 'Cart\CartController::ajaxRemove');
    $routes->post('cart/coupon', 'Cart\CartController::ajaxApplyCoupon');
    $routes->post('wishlist/toggle', 'Cart\CartController::ajaxWishlistToggle');
    $routes->post('wishlist/remove', 'Cart\CartController::ajaxWishlistRemove');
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
    $routes->get('profile', 'Account\AccountController::profile');
    $routes->post('profile', 'Account\AccountController::profilePost');
    $routes->post('password', 'Account\AccountController::passwordPost');
    $routes->get('addresses', 'Account\AccountController::addresses');
    $routes->post('addresses', 'Account\AccountController::addressSave');
    $routes->post('addresses/(:num)', 'Account\AccountController::addressSave/$1');
    $routes->post('addresses/(:num)/default', 'Account\AccountController::addressDefault/$1');
    $routes->post('addresses/(:num)/delete', 'Account\AccountController::addressDelete/$1');
    $routes->get('looks', 'Account\AccountController::looks');
});

// Administration Auth
$routes->get('admin/login', 'Admin\AdminAuthController::loginForm');
$routes->post('admin/login', 'Admin\AdminAuthController::loginPost');
$routes->match(['get', 'post'], 'admin/logout', 'Admin\AdminAuthController::logout');

// Administration Application
$routes->group('admin', ['filter' => 'admin_auth'], static function ($routes) {
    $routes->get('/', 'Admin\DashboardController::index');
    $routes->get('products', 'Admin\ProductAdminController::products');
    $routes->get('products/create', 'Admin\ProductAdminController::createForm');
    $routes->post('products/store', 'Admin\ProductAdminController::store');
    $routes->get('products/edit/(:num)', 'Admin\ProductAdminController::editForm/$1');
    $routes->post('products/update/(:num)', 'Admin\ProductAdminController::update/$1');
    $routes->post('products/(:num)/publish', 'Admin\ProductAdminController::togglePublish/$1');
    $routes->post('products/(:num)/feature', 'Admin\ProductAdminController::toggleFeatured/$1');
    $routes->post('products/(:num)/out-of-stock', 'Admin\ProductAdminController::outOfStock/$1');
    $routes->get('products/(:num)/restock', 'Admin\ProductAdminController::restockForm/$1');
    $routes->post('products/(:num)/restock', 'Admin\ProductAdminController::restock/$1');
    $routes->post('products/(:num)/archive', 'Admin\ProductAdminController::archive/$1');
    $routes->post('products/(:num)/restore', 'Admin\ProductAdminController::restore/$1');
    $routes->get('csrf-token', 'Admin\ProductAdminController::csrfToken');
    $routes->get('categories', 'Admin\ProductAdminController::categories');
    $routes->post('categories/store', 'Admin\ProductAdminController::storeCategory');
    $routes->post('categories/(:num)/update', 'Admin\ProductAdminController::updateCategory/$1');
    $routes->post('categories/(:num)/toggle', 'Admin\ProductAdminController::toggleCategory/$1');
    $routes->post('categories/(:num)/delete', 'Admin\ProductAdminController::deleteCategory/$1');

    $routes->get('inventory', 'Admin\ProductAdminController::inventory');
    $routes->post('inventory/adjust', 'Admin\ProductAdminController::adjustStock');
    $routes->get('inventory/export', 'Admin\ProductAdminController::exportInventoryCsv');

    $routes->get('orders', 'Admin\OrderAdminController::index');
    $routes->get('orders/(:num)', 'Admin\OrderAdminController::detail/$1');
    $routes->post('orders/(:num)/status', 'Admin\OrderAdminController::updateStatus/$1');
    $routes->get('customers', 'Admin\OrderAdminController::customers');
    $routes->get('customers/(:num)', 'Admin\OrderAdminController::customerDetail/$1');
    $routes->post('customers/(:num)/toggle', 'Admin\OrderAdminController::toggleCustomerStatus/$1');

    $routes->get('style-studio', 'Admin\StudioAdminController::index');
    $routes->post('style-studio/item/(:num)/toggle', 'Admin\StudioAdminController::toggleItem/$1');
    $routes->post('style-studio/item/store', 'Admin\StudioAdminController::storeItem');
    $routes->post('style-studio/item/(:num)/update', 'Admin\StudioAdminController::updateItem/$1');
    $routes->post('style-studio/item/(:num)/delete', 'Admin\StudioAdminController::deleteItem/$1');
    $routes->post('style-studio/theme/store', 'Admin\StudioAdminController::storeTheme');
    $routes->post('style-studio/theme/(:num)/update', 'Admin\StudioAdminController::updateTheme/$1');
    $routes->post('style-studio/theme/(:num)/toggle', 'Admin\StudioAdminController::toggleTheme/$1');
    $routes->post('style-studio/theme/(:num)/default', 'Admin\StudioAdminController::setDefaultTheme/$1');
    $routes->post('style-studio/theme/(:num)/delete', 'Admin\StudioAdminController::deleteTheme/$1');
    $routes->post('style-studio/mood/store', 'Admin\StudioAdminController::storeMood');
    $routes->post('style-studio/mood/(:num)/update', 'Admin\StudioAdminController::updateMood/$1');
    $routes->post('style-studio/mood/(:num)/delete', 'Admin\StudioAdminController::deleteMood/$1');
    $routes->post('style-studio/curated/store', 'Admin\StudioAdminController::storeCurated');
    $routes->post('style-studio/curated/(:num)/update', 'Admin\StudioAdminController::updateCurated/$1');
    $routes->post('style-studio/curated/(:num)/delete', 'Admin\StudioAdminController::deleteCurated/$1');

    $routes->get('cms', 'Admin\CmsAdminController::index');
    $routes->post('cms/section/(:num)', 'Admin\CmsAdminController::updateSection/$1');
    $routes->post('cms/marquee/store', 'Admin\CmsAdminController::storeMarquee');
    $routes->post('cms/marquee/(:num)/update', 'Admin\CmsAdminController::updateMarquee/$1');
    $routes->post('cms/marquee/(:num)/delete', 'Admin\CmsAdminController::deleteMarquee/$1');
    $routes->get('coupons', 'Admin\CmsAdminController::coupons');
    $routes->post('coupons/store', 'Admin\CmsAdminController::storeCoupon');
    $routes->post('coupons/(:num)/update', 'Admin\CmsAdminController::updateCoupon/$1');
    $routes->post('coupons/(:num)/toggle', 'Admin\CmsAdminController::toggleCoupon/$1');
    $routes->post('coupons/(:num)/delete', 'Admin\CmsAdminController::deleteCoupon/$1');
    $routes->post('subscribers/(:num)/toggle', 'Admin\CmsAdminController::toggleSubscriber/$1');
    $routes->get('settings', 'Admin\CmsAdminController::settings');
    $routes->post('settings/save', 'Admin\CmsAdminController::saveSettings');
    $routes->post('settings/shipping/(:num)', 'Admin\CmsAdminController::saveShippingZone/$1');
});
