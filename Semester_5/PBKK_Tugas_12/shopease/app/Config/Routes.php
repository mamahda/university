<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'HomeController::index');
$routes->get('about', 'HomeController::about');
$routes->get('contact', 'HomeController::contact');
$routes->post('contact', 'HomeController::kirimPesan');
$routes->get('produk', 'StoreController::index');
$routes->get('produk/(:segment)', 'StoreController::show/$1');

// Autentikasi
$routes->get('register', 'AuthController::register');
$routes->post('register', 'AuthController::store');
$routes->get('login', 'AuthController::login');
$routes->post('login', 'AuthController::authenticate');
$routes->post('logout', 'AuthController::logout');

// Halaman yang dijaga filter auth
$routes->get('profil', 'AccountController::profil', ['filter' => 'auth']);
$routes->get('admin', 'AdminController::index', ['filter' => 'auth:admin']);
$routes->group('operator', ['filter' => 'auth:operator'], static function ($routes) {
    $routes->get('/', 'OperatorController::index');
});

// Product Management: admin dan operator boleh melihat, menambah, dan mengubah.
// CSRF sudah aktif global untuk semua POST (Config/Filters.php).
$routes->group('admin', ['filter' => 'auth:admin,operator'], static function ($routes) {
    $routes->get('dashboard', 'ProductDashboardController::index');

    $routes->get('products', 'ProductController::index');
    $routes->get('products/create', 'ProductController::create');
    $routes->post('products/store', 'ProductController::store');
    $routes->get('products/detail/(:num)', 'ProductController::show/$1');
    $routes->get('products/edit/(:num)', 'ProductController::edit/$1');
    $routes->post('products/update/(:num)', 'ProductController::update/$1');
    $routes->post('images/primary/(:num)', 'ProductController::setPrimary/$1');

    $routes->get('categories', 'CategoryController::index');
    $routes->get('categories/create', 'CategoryController::create');
    $routes->post('categories/store', 'CategoryController::store');
    $routes->get('categories/edit/(:num)', 'CategoryController::edit/$1');
    $routes->post('categories/update/(:num)', 'CategoryController::update/$1');

    $routes->get('inventory', 'InventoryController::index');
    $routes->post('inventory/update/(:num)', 'InventoryController::update/$1');
});

// Penghapusan hanya untuk admin.
$routes->group('admin', ['filter' => 'auth:admin'], static function ($routes) {
    $routes->post('products/delete/(:num)', 'ProductController::delete/$1');
    $routes->post('categories/delete/(:num)', 'CategoryController::delete/$1');
    $routes->post('images/delete/(:num)', 'ProductController::deleteImage/$1');
});
