<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

$crb = service('cirebonweb');
$routes->setAutoRoute(false);

if (crb_access_version() === 2) {
    $routes->get('/', 'Home::index', ['filter' => 'crbAkses:home.dashboard,lihat,session']);

    // Route CORE memakai level eksplisit; kebijakan ditentukan CrbAkses APP.
    $crb->profil()->routesV2($routes);
    $crb->userList()->routesV2($routes);
    $crb->userLogin()->routesV2($routes);
    $crb->statistik()->routesV2($routes);
    $crb->settingUmum()->routesV2($routes);
    $crb->settingCache()->routesV2($routes);
    $crb->settingOptimasi()->routesV2($routes);
    $crb->log()->routesV2($routes);
    $crb->auditHistory($routes);
    $crb->dropdown()->routesV2($routes);
} else {
    $routes->get('/', 'Home::index', ['filter' => 'crbAkses:home.dashboard']);

    /**
     * Setiap grup route CORE memakai key modul yang sama dengan CrbAkses::$modules
     * dan key menu CORE terkait. Atur group pada app/Config/CrbAkses.php. Daftar
     * group kosong berarti modul publik.
     *
     * OVERRIDE HALAMAN CORE
     * ---------------------
     * Route CORE didaftarkan dengan namespace eksplisit Cirebonweb\Controllers.
     * Untuk memakai controller APP (mis. App\Controllers\Profil yang extends
     * Cirebonweb\Controllers\Profil), ganti namespace grupnya:
     *
     *   $crb->profil()->routes($routes, [
     *       'namespace' => 'App\\Controllers',
     *       'filter'    => 'crbAkses:profil',
     *   ]);
     */
    $crb->profil()->routes($routes, ['filter' => 'crbAkses:profil']);
    $crb->userList()->routes($routes, ['filter' => 'crbAkses:vendor.user-list']);
    $crb->userLogin()->routes($routes, ['filter' => 'crbAkses:vendor.user-login']);
    $crb->statistik()->routes($routes, ['filter' => 'crbAkses:vendor.statistik']);
    $crb->settingUmum()->routes($routes, ['filter' => 'crbAkses:vendor.setting-umum']);
    $crb->settingCache()->routes($routes, ['filter' => 'crbAkses:vendor.setting-cache']);
    $crb->settingOptimasi()->routes($routes, ['filter' => 'crbAkses:vendor.setting-optimasi']);
    $crb->log()->routes($routes, ['filter' => 'crbAkses:vendor.log-email']);
    $crb->dropdown()->routes($routes, ['filter' => 'crbAkses:dropdown']);
}

// Auth: login & magic link ditangani core, sisanya Shield.
if (\Cirebonweb\Libraries\UserAudit::allowsUncoveredWriter()) {
    service('auth')->routes($routes, ['except' => ['magic-link']]);
    $crb->auth()->routes($routes);
} else {
    service('auth')->routes($routes, ['only' => ['login', 'logout']]);
}
