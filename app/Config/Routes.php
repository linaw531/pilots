    <?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// ==============================
// ROUTE WEB UTAMA
// ==============================

// Halaman utama
$routes->get('login', 'Auth::index');
$routes->post('login', 'Auth::login');
$routes->post('logout', 'Auth::logout', ['filter' => 'operatorAuth']);
$routes->get('/', 'Home::index', ['filter' => 'operatorAuth']);
$routes->post('records', 'PilotRecords::create', ['filter' => 'operatorAuth']);
$routes->post('records/(:num)/update', 'PilotRecords::update/$1', ['filter' => 'operatorAuth']);
$routes->post('records/(:num)/delete', 'PilotRecords::delete/$1', ['filter' => 'operatorAuth']);

// Halaman tester API
$routes->get('pilots', 'Home::index', ['filter' => 'operatorAuth']);

$routes->get('health', static fn () => service('response')->setJSON(['status' => 'ok']));


$routes->group('api', ['filter' => 'apiToken'], static function ($routes): void {
    $resourceOptions = [
        'only'        => ['index', 'show', 'create', 'update', 'delete'],
        'placeholder' => '[0-9]+',
    ];

    $routes->resource('pilots', $resourceOptions + ['controller' => 'Api\Pilots']);
    $routes->resource('countries', $resourceOptions + ['controller' => 'Api\Countries']);
    $routes->resource('ranks', $resourceOptions + ['controller' => 'Api\Ranks']);
});