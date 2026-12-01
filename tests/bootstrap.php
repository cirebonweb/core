<?php

declare(strict_types=1);

$app = getenv('CRB_TEST_APP');
if ($app === false || ! is_file($app . '/app/Config/Paths.php') || is_file($app . '/.env')) {
    throw new RuntimeException('CRB_TEST_APP must point to an isolated appstarter without a .env file.');
}

define('HOMEPATH', realpath($app) . DIRECTORY_SEPARATOR);
require HOMEPATH . 'vendor/codeigniter4/framework/system/Test/bootstrap.php';

$core = getenv('CRB_TEST_CORE') ?: dirname(__DIR__);
$loader = require HOMEPATH . 'vendor/autoload.php';
$loader->addPsr4('Cirebonweb\\', $core . '/src', true);
helper(['auth', 'setting']);
require $core . '/src/Helpers/crb_akses_helper.php';
require $core . '/src/Helpers/crb_menu_helper.php';