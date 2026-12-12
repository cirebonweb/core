<?php

namespace Cirebonweb\Config;

use CodeIgniter\Router\RouteCollection;

/**
 * Builder route milik core.
 *
 * Konvensi URL: semua halaman core berada di bawah `vendor/` dengan path DATAR
 * (tidak bersarang), supaya lebih ringkas dan mudah dibaca:
 *
 *   vendor/user-list        vendor/setting-umum
 *   vendor/user-login       vendor/setting-cache
 *   vendor/log-email        vendor/setting-optimasi
 *
 * Endpoint AJAX memakai bentuk `<halaman>/<aksi>`, contoh
 * `vendor/setting-umum/simpan-situs` atau `vendor/user-list/tabel`.
 *
 * Halaman milik project TIDAK memakai prefiks `vendor/`, sehingga dari URL
 * saja sudah jelas mana core mana project.
 *
 * OVERRIDE CONTROLLER
 * -------------------
 * Controller core memakai method `public` (wajib: CI4 menolak method non-public
 * sebagai target route) sehingga dapat di-override project. Perlakuan di APP:
 *
 * 1. Ubah view/JS saja          -> cukup file di APP, controller tidak perlu.
 * 2. Ubah sebagian perilaku     -> buat App\Controllers\Profil extends
 *    Cirebonweb\Controllers\Profil, override method, lalu arahkan grup route
 *    ke namespace APP:
 *
 *       $crb->profil()->routes($routes, [
 *           'namespace' => 'App\\Controllers',
 *           'filter'    => 'crbAkses:profil',
 *       ]);
 *
 * 3. Tambah data/endpoint      -> override hook `profilData()`,
 *    `infoValidationRules()`, `profilView()`, atau tambah method baru di
 *    App\Controllers\Profil berikut route-nya sendiri.
 *
 * Jangan menduplikasi seluruh isi controller core: perbaikan bug dari core
 * tidak akan diterima lagi oleh APP.
 *
 * Contoh pendaftaran route dan filter APP ada di `src/Publish/Config/Routes.php`.
 */
class CrbRoutes
{
    protected string $namespace = 'Cirebonweb\Controllers';

    /**
     * Prefiks URL untuk seluruh halaman bawaan core.
     */
    public const VENDOR = 'vendor';

    /**
     * Namespace controller core; dapat diganti namespace APP saat registrasi grup route.
     */
    public const NAMESPACE = 'Cirebonweb\\Controllers';

    protected array $routes = [];
    protected string $group = '';

    /**
     * Builder utama, mengisi daftar route secara singkat.
     */
    protected function set(string $group, array $routes): self
    {
        $this->group = $group;
        $this->routes = $routes;
        return $this;
    }

    public function dropdown(): self
    {
        return $this->set('dropdown', [
            ['get', 'dropdown/(:segment)', 'Dropdown::getList/$1']
        ]);
    }

    public function auditHistory(\CodeIgniter\Router\RouteCollection $routes): void
    {
        helper('crb_akses');
        $namespace = ['namespace' => 'Cirebonweb\\Controllers'];
        if (\Cirebonweb\Libraries\AuditHistory::enabled('user')) {
            $routes->get('vendor/log-user', 'Log\\History::users', $namespace + ['filter' => 'crbAkses:vendor.log-user,lihat,session,users.audit.read']);
        }
        if (\Cirebonweb\Libraries\AuditHistory::enabled('profile')) {
            $routes->get('profil/riwayat', 'Log\\History::profile', $namespace + ['filter' => 'crbAkses:profil,lihat,session']);
        }
    }

    public function profil(): self
    {
        return $this->set('profil', [
            ['get',  'profil', 'Profil::index'],
            ['post', 'profil/update-foto', 'Profil::updateFoto'],
            ['post', 'profil/update-akun', 'Profil::updateAkun'],
            ['post', 'profil/update-info', 'Profil::updateInfo'],
            ['get',  'profil/get-perangkat', 'Profil::getPerangkat'],
            ['post', 'profil/get-perangkat', 'Profil::getPerangkat'],
            ['post', 'profil/logout-perangkat', 'Profil::logoutPerangkat']
        ]);
    }

    public function statistik(): self
    {
        $v = self::VENDOR;

        return $this->set('statistik', [
            ['get', $v . '/statistik/user-list', 'Statistik::userList'],
            ['get', $v . '/statistik/user-login', 'Statistik::userLogin'],
            ['get', $v . '/statistik/log-email', 'Statistik::logEmail']
        ]);
    }

    public function userList(): self
    {
        $u = self::VENDOR . '/user-list';

        return $this->set('userList', [
            ['get',  $u, 'User\UserList::index'],
            ['post', $u . '/tabel', 'User\UserList::tabel'],
            ['get', $u . '/tabel', 'User\UserList::tabel'],
            ['post', $u . '/get-id', 'User\UserList::getId'],
            ['post', $u . '/get-akun', 'User\UserList::getAkun'],
            ['post', $u . '/simpan', 'User\UserList::simpan'],
            ['post', $u . '/update', 'User\UserList::update'],
            ['post', $u . '/update-grup', 'User\UserList::updateGrup'],
            ['post', $u . '/update-status', 'User\UserList::updateStatus'],
        ]);
    }

    public function userLogin(): self
    {
        $u = self::VENDOR . '/user-login';

        return $this->set('userLogin', [
            ['get',  $u, 'User\UserLogin::index'],
            ['post', $u . '/tabel', 'User\UserLogin::tabel'],
            ['post', $u . '/hapus', 'User\UserLogin::hapus'],
            ['post', $u . '/reset', 'User\UserLogin::reset'],
            ['post', $u . '/refresh', 'User\UserLogin::refresh'],
        ]);
    }

    public function settingUmum(): self
    {
        $u = self::VENDOR . '/setting-umum';

        return $this->set('settingUmum', [
            ['get',  self::VENDOR . '/setting', 'Setting\Umum::index'],
            ['get',  $u, 'Setting\Umum::index'],
            ['post', $u . '/simpan-sistem', 'Setting\Umum::simpanSistem'],
            ['post', $u . '/simpan-situs', 'Setting\Umum::simpanSitus'],
            ['post', $u . '/simpan-smtp', 'Setting\Umum::simpanSmtp'],
            ['post', $u . '/tes-smtp', 'Setting\Umum::tesSmtp'],
            ['post', $u . '/simpan-logo-warna', 'Setting\UmumLogo::simpanLogoWarna'],
            ['post', $u . '/simpan-logo-putih', 'Setting\UmumLogo::simpanLogoPutih'],
            ['post', $u . '/simpan-logo-ikon', 'Setting\UmumLogo::simpanLogoIkon'],
            ['post', $u . '/simpan-logo-ikon32', 'Setting\UmumLogo::simpanLogoIkon32'],
            ['post', $u . '/simpan-logo-ikon180', 'Setting\UmumLogo::simpanLogoIkon180'],
            ['post', $u . '/simpan-logo-ikon192', 'Setting\UmumLogo::simpanLogoIkon192'],
        ]);
    }

    public function settingCache(): self
    {
        $u = self::VENDOR . '/setting-cache';

        return $this->set('settingCache', [
            ['get',  $u, 'Setting\Cache::index'],
            ['post', $u . '/tabel', 'Setting\Cache::tabel'],
            ['post', $u . '/simpan', 'Setting\Cache::simpan'],
            ['post', $u . '/hapus', 'Setting\Cache::hapus'],
            ['post', $u . '/hapus-expired', 'Setting\Cache::hapusExpired'],
        ]);
    }

    public function settingOptimasi(): self
    {
        $u = self::VENDOR . '/setting-optimasi';

        return $this->set('settingOptimasi', [
            ['get',  $u, 'Setting\Optimasi::index'],
            ['get',  $u . '/get-info', 'Setting\Optimasi::getInfo'],
            ['post', $u . '/hapus-log', 'Setting\Optimasi::hapusLog'],
            ['post', $u . '/hapus-debug', 'Setting\Optimasi::hapusDebug'],
            ['post', $u . '/db-optimasi', 'Setting\Optimasi::dbOptimasi'],
            ['post', $u . '/db-tabel', 'Setting\Optimasi::dbTabel'],
            ['post', $u . '/db-analisis', 'Setting\Optimasi::dbAnalisis'],
            ['post', $u . '/db-refresh', 'Setting\Optimasi::dbRefresh'],
        ]);
    }

    public function log(): self
    {
        $u = self::VENDOR . '/log-email';

        return $this->set('log', [
            ['get',  self::VENDOR . '/log', 'Log\Email::index'],
            ['get',  $u, 'Log\Email::index'],
            ['post', $u . '/tabel', 'Log\Email::tabel'],
            ['post', $u . '/hapus', 'Log\Email::hapus'],
            ['post', $u . '/reset', 'Log\Email::reset'],
            ['post', $u . '/refresh', 'Log\Email::refresh'],
        ]);
    }

    public function auth(): self
    {
        return $this->set('auth', [
            ['get',  'magic-link', 'Auth\MagicLink::loginView'],
            ['post', 'magic-link', 'Auth\MagicLink::loginAction'],
            ['get',  'verify-magic-link', 'Auth\MagicLink::verify']
        ]);
    }

    /**
     * Daftar route modul dalam bentuk array terstruktur (tanpa mendaftarkannya).
     * Dipakai project yang ingin mendaftarkan ulang hanya sebagian route saja,
     * mis. mengganti satu endpoint core dengan controller APP.
     *
     * Contoh di app/Config/Routes.php:
     *
     *   $routes->post(
     *       'profil/update-info',
     *       'Profil::updateInfo',
     *       ['filter' => 'crbAkses:profil']
     *   );
     *
     * @return list<array{method: string, path: string, handler: string}>
     */
    public function daftarRute(): array
    {
        $hasil = [];
        foreach ($this->routes as [$method, $path, $handler]) {
            if ($handler !== 'User\UserList::getAkun') {
                $hasil[] = ['method' => $method, 'path' => $path, 'handler' => $handler];
            }
        }

        return $hasil;
    }

    /**
     * Registrasi semua route ke sistem CI4.
     */
    public function routes(RouteCollection $routes, array $options = []): void
    {
        $options = array_merge(['namespace' => $this->namespace], $options);

        $routes->group('', $options, function ($routes) {
            foreach ($this->routes as $route) {
                if ($route[2] !== 'User\UserList::getAkun') {
                    $routes->{$route[0]}($route[1], $route[2]);
                }
            }
        });
    }

    /** Opt-in route set. Keep legacy routes() and daftarRute() unchanged. */
    public function routesV2(RouteCollection $routes, array $options = []): void
    {
        // Match explicit handler names, never infer the grant from the HTTP verb.
        if (crb_access_version() !== 2) {
            throw new \LogicException('Registrasi route v2 memerlukan accessVersion 2.');
        }
        $policies = [
            'dropdown' => ['getList/$1' => 'dropdown,lihat,api'],
            'profil' => [
                'index' => 'profil,lihat,session', 'updateFoto' => 'profil,kelola,api',
                'updateAkun' => 'profil,kelola,api', 'updateInfo' => 'profil,kelola,api',
                'getPerangkat' => 'profil,lihat,api', 'logoutPerangkat' => 'profil,kelola,api',
            ],
            'statistik' => [
                'userList' => 'vendor.user-list,lihat,api', 'userLogin' => 'vendor.user-login,lihat,api',
                'logEmail' => 'vendor.log-email,lihat,api',
            ],
            'userList' => ['index' => 'vendor.user-list,lihat,session', 'tabel' => 'vendor.user-list,lihat,api',
                'getId' => 'vendor.user-list,kelola,api,users.edit', 'getAkun' => 'vendor.user-list,kelola,api,users.edit',
                'simpan' => 'vendor.user-list,kelola,api,users.create', 'update' => 'vendor.user-list,kelola,api,users.edit',
                'updateGrup' => 'vendor.user-list,kelola,api,users.edit', 'updateStatus' => 'vendor.user-list,kelola,api,users.edit'],
            'userLogin' => ['index' => 'vendor.user-login,lihat,session', 'tabel' => 'vendor.user-login,lihat,api',
                'hapus' => 'vendor.user-login,kelola,api', 'reset' => 'vendor.user-login,kelola,api',
                'refresh' => 'vendor.user-login,kelola,api'],
            'settingUmum' => ['index' => 'vendor.setting-umum,lihat,session',
                'simpanSistem' => 'vendor.setting-umum,kelola,api', 'simpanSitus' => 'vendor.setting-umum,kelola,api',
                'simpanSmtp' => 'vendor.setting-umum,kelola,api', 'tesSmtp' => 'vendor.setting-umum,kelola,api',
                'simpanLogoWarna' => 'vendor.setting-umum,kelola,api', 'simpanLogoPutih' => 'vendor.setting-umum,kelola,api',
                'simpanLogoIkon' => 'vendor.setting-umum,kelola,api', 'simpanLogoIkon32' => 'vendor.setting-umum,kelola,api',
                'simpanLogoIkon180' => 'vendor.setting-umum,kelola,api', 'simpanLogoIkon192' => 'vendor.setting-umum,kelola,api'],
            'settingCache' => ['index' => 'vendor.setting-cache,lihat,session', 'tabel' => 'vendor.setting-cache,lihat,api',
                'simpan' => 'vendor.setting-cache,kelola,api', 'hapus' => 'vendor.setting-cache,kelola,api',
                'hapusExpired' => 'vendor.setting-cache,kelola,api'],
            'settingOptimasi' => ['index' => 'vendor.setting-optimasi,kelola,session',
                'getInfo' => 'vendor.setting-optimasi,kelola,api', 'hapusLog' => 'vendor.setting-optimasi,kelola,api',
                'hapusDebug' => 'vendor.setting-optimasi,kelola,api', 'dbOptimasi' => 'vendor.setting-optimasi,kelola,api',
                'dbTabel' => 'vendor.setting-optimasi,kelola,api', 'dbAnalisis' => 'vendor.setting-optimasi,kelola,api',
                'dbRefresh' => 'vendor.setting-optimasi,kelola,api'],
            'log' => ['index' => 'vendor.log-email,kelola,session', 'tabel' => 'vendor.log-email,kelola,api',
                'hapus' => 'vendor.log-email,kelola,api', 'reset' => 'vendor.log-email,kelola,api',
                'refresh' => 'vendor.log-email,kelola,api'],
        ];
        if (! isset($policies[$this->group]) || array_key_exists('filter', $options)) {
            throw new \InvalidArgumentException('Gunakan grup akses v2 yang dikenal tanpa override filter grup.');
        }

        $policy = $policies[$this->group];
        $options += ['namespace' => $this->namespace];
        foreach ($this->routes as [$verb, $path, $handler]) {
            [, $method] = explode('::', $handler, 2);
            if (! array_key_exists($method, $policy)) {
                throw new \LogicException('Endpoint CORE belum diklasifikasikan untuk v2.');
            }
            if ($policy[$method] !== null) {
                if ($this->group === 'userList' && in_array($method, ['getAkun', 'simpan', 'update', 'updateStatus'], true)
                    && ! \Cirebonweb\Libraries\UserAccountAdministration::enabled()) {
                    continue;
                }
                if ($this->group === 'profil' && in_array($method, ['updateAkun', 'updateInfo', 'updateFoto'], true)
                    && ! \Cirebonweb\Libraries\UserAudit::allowsUncoveredWriter()) {
                    $covered = match ($method) {
                        'updateInfo' => \Cirebonweb\Libraries\UserAudit::allowsAuditedProfileInfo(),
                        'updateFoto' => \Cirebonweb\Libraries\UserAudit::allowsAuditedProfilePhoto(),
                        default => false,
                    };
                    if (! $covered || $options['namespace'] !== 'Cirebonweb\\Controllers') {
                        continue;
                    }
                }
                $routes->{$verb}($path, $handler, ['filter' => 'crbAkses:' . $policy[$method]] + $options);
            }
        }
    }
}
