<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class CrbAkses extends BaseConfig
{
    public int $accessVersion = 1;
    public array $global = [];
    public array $globalExcept = [];
    public array $userGroupDelegation = [];
    public bool $userAuditEnabled = false;
    // Read-only opt-ins. Scope callback receives the eligible actor and returns 'all' or a nonempty list of target IDs.
    public ?\Closure $userHistoryScope = null;
    public bool $ownProfileHistory = false;
    // Internal command policy. No route is registered by configuring this property.
    public array $userGrantAdministration = [];

    /**
     * Kebijakan akses per modul.
     *
     * [] berarti publik; 'session' berarti semua user yang login; daftar group
     * berarti hanya anggota group tersebut. Semua key modul route dan menu
     * yang diperiksa harus memiliki entri pada daftar ini.
     * 'home.dashboard' => [] → dapat diakses publik tanpa login
     * 'home.dashboard' => ['admin', 'developer'] → hanya dapat diakses role admin dan developer
     * 'home.dashboard' => 'session' → dapat diakses semua role dan wajib login
     * @var array<string, list<string>|'session'>
     */
    public array $modules = [
        'home.dashboard'          => 'session',
        'profil'                  => 'session',
        'dropdown'                => 'session',
        'vendor.user-list'        => ['superadmin', 'developer'],
        'vendor.user-login'       => ['superadmin', 'admin', 'developer'],
        'vendor.statistik'        => ['superadmin'],
        'vendor.setting-umum'     => ['superadmin'],
        'vendor.setting-cache'    => ['superadmin'],
        'vendor.setting-optimasi' => ['superadmin', 'admin', 'developer'],
        'vendor.log-email'        => ['superadmin'],
    ];
}
