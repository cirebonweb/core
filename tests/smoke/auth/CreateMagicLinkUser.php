<?php

declare(strict_types=1);

use CodeIgniter\Boot;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Models\UserModel;
use Config\Paths;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$app = getenv('CRB_SMOKE_APP');
$username = getenv('CRB_SMOKE_USER');
if (! $app || ! is_file($app . '/app/Config/Paths.php') || ! preg_match('/^mltest[a-f0-9]{12}$/D', $username ?: '')) {
    exit(1);
}

define('ENVIRONMENT', 'development');
define('FCPATH', $app . '/public/');
chdir(FCPATH);
require $app . '/app/Config/Paths.php';
$paths = new Paths();
require $paths->systemDirectory . '/Boot.php';
Boot::bootConsole($paths);

$db = config('Database')->default;
if (env('CI_ENVIRONMENT') !== 'development' || $db['hostname'] !== '127.0.0.1' || $db['database'] !== 'cirebonweb_app') {
    exit(1);
}

$users = model(UserModel::class);
$user = new User([
    'username' => $username,
    'email'    => $username . '@example.invalid',
    'password' => 'Q!7' . bin2hex(random_bytes(24)),
    'active'   => 1,
]);

exit($users->insert($user) ? 0 : 1);