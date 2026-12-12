<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Publik
$routes->get('/', 'Home::index');
$routes->get('events', 'Home::events');
$routes->get('events/(:segment)', 'Home::show/$1');

// Autentikasi
$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::attempt');
$routes->get('register', 'Auth::register');
$routes->post('register', 'Auth::store');
$routes->post('logout', 'Auth::logout');
$routes->get('forgot-password', 'Auth::forgot');
$routes->post('forgot-password', 'Auth::sendReset');
$routes->get('reset-password/(:segment)', 'Auth::reset/$1');
$routes->post('reset-password', 'Auth::doReset');
$routes->get('dashboard', 'Auth::home', ['filter' => 'auth']);

// Callback payment gateway: tanpa sesi dan tanpa CSRF, wajib header X-Signature
$routes->post('webhooks/payment', 'Webhook::payment');

// Customer
$routes->group('my', ['filter' => ['auth', 'role:customer']], static function ($routes) {
    $routes->get('/', 'Customer::dashboard');
    $routes->get('checkout/(:segment)', 'Customer::checkout/$1');
    $routes->post('bookings', 'Customer::book');
    $routes->get('bookings', 'Customer::bookings');
    $routes->get('bookings/(:segment)', 'Customer::booking/$1');
    $routes->post('bookings/(:segment)/cancel', 'Customer::cancel/$1');
    $routes->post('bookings/(:segment)/pay', 'Customer::pay/$1');
    $routes->get('payments/(:segment)', 'Customer::payment/$1');
    $routes->post('payments/(:segment)/simulate', 'Customer::simulate/$1');
    $routes->get('bookings/(:segment)/receipt', 'Customer::receipt/$1');
    $routes->get('tickets', 'Customer::tickets');
    $routes->get('tickets/(:segment)/pdf', 'Customer::ticketPdf/$1');
    $routes->get('profile', 'Customer::profile');
    $routes->post('profile', 'Customer::saveProfile');
    $routes->post('profile/password', 'Customer::savePassword');
});

// Portal pengelola
$routes->group('admin', ['filter' => 'auth', 'namespace' => 'App\Controllers\Admin'], static function ($routes) {
    $staff = ['filter' => 'role:admin,organizer,officer'];
    $mgr   = ['filter' => 'role:admin,organizer'];
    $adm   = ['filter' => 'role:admin'];

    $routes->get('/', 'Dashboard::index', $staff);

    $routes->get('users', 'Users::index', $adm);
    $routes->get('users/new', 'Users::form', $adm);
    $routes->get('users/(:num)/edit', 'Users::form/$1', $adm);
    $routes->post('users/save', 'Users::save', $adm);
    $routes->post('users/(:num)/toggle', 'Users::toggle/$1', $adm);
    $routes->post('users/(:num)/delete', 'Users::delete/$1', $adm);

    $routes->get('categories', 'Categories::index', $adm);
    $routes->post('categories', 'Categories::save', $adm);
    $routes->post('categories/(:num)/delete', 'Categories::delete/$1', $adm);

    $routes->get('events', 'Events::index', $mgr);
    $routes->get('events/new', 'Events::form', $mgr);
    $routes->get('events/(:num)/edit', 'Events::form/$1', $mgr);
    $routes->post('events/save', 'Events::save', $mgr);
    $routes->post('events/(:num)/status', 'Events::status/$1', $mgr);
    $routes->post('events/(:num)/delete', 'Events::delete/$1', $mgr);
    $routes->get('events/(:num)/tickets', 'Events::tickets/$1', $mgr);
    $routes->post('events/(:num)/tickets', 'Events::saveTicket/$1', $mgr);
    $routes->post('events/(:num)/tickets/(:num)/delete', 'Events::deleteTicket/$1/$2', $mgr);

    $routes->get('bookings', 'Transactions::bookings', $mgr);
    $routes->get('bookings/(:segment)', 'Transactions::booking/$1', $mgr);
    $routes->get('payments', 'Transactions::payments', $mgr);
    $routes->post('payments/(:num)/confirm', 'Transactions::confirm/$1', $adm);
    $routes->get('e-tickets', 'Transactions::tickets', $mgr);
    $routes->post('e-tickets/(:num)/cancel', 'Transactions::cancelTicket/$1', $mgr);

    $routes->get('checkin', 'Checkin::index', $staff);
    $routes->post('checkin/validate', 'Checkin::check', $staff);

    $routes->get('reports', 'Reports::index', $mgr);
    $routes->get('reports/(:segment)/(:segment)', 'Reports::export/$1/$2', $mgr);

    $routes->get('settings', 'Settings::index', $adm);
    $routes->post('settings', 'Settings::save', $adm);
    $routes->get('activity', 'Settings::logs', $adm);
});
