<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class CrbAkses extends BaseConfig
{
    /**
     * Versi kebijakan hak akses.
     *
     * 1 = akses berdasarkan sesi dan group (bawaan).
     * 2 = akses bertingkat Lihat dan Kelola, dengan kebijakan v2 yang
     *     dikonfigurasi secara eksplisit pada APP.
     * Nilai selain 1 dan 2 tidak didukung.
     */
    public int $accessVersion = 1;

    /**
     * Hak akses global untuk group Shield pada mode v2.
     *
     * [] berarti tidak ada tambahan hak akses global.
     * Contoh: ['lihat' => ['admin'], 'kelola' => ['superadmin']].
     * Kelola mencakup Lihat. Hak global hanya berlaku pada modul terdaftar
     * yang tidak ditolak oleh kebijakan modul; pengecualian diatur pada globalExcept.
     * @var array{lihat?: list<string>, kelola?: list<string>}
     */
    public array $global = [];

    /**
     * Daftar modul yang dikecualikan dari hak akses global pada mode v2.
     *
     * Contoh: ['vendor.setting-umum', 'contoh.*'].
     * Gunakan key modul atau awalan modul dengan wildcard di bagian akhir.
     * Hak akses yang ditetapkan langsung pada modules tetap berlaku.
     * [] berarti tidak ada pengecualian.
     * @var list<string>
     */
    public array $globalExcept = [];

    /**
     * Kebijakan delegasi perubahan group pengguna melalui Daftar Pengguna pada mode v2.
     *
     * protected berisi group yang tidak boleh dikelola melalui delegasi.
     * byActorGroup memetakan group pelaku ke daftar group yang boleh diberikan.
     * Contoh: ['protected' => ['superadmin'], 'byActorGroup' => ['admin' => ['staf']]].
     * [] menonaktifkan delegasi. Pelaku tetap memerlukan hak Kelola,
     * permission users.edit, serta harus memenuhi pembatasan pelaku dan target.
     * @var array{protected?: list<string>, byActorGroup?: array<string, list<string>>}
     */
    public array $userGroupDelegation = [];

    /**
     * Mengaktifkan pencatatan audit perubahan pengguna dan profil yang didukung pada mode v2.
     *
     * false = tidak mencatat audit melalui mekanisme ini (bawaan).
     * true = mencatat perubahan yang sah dalam cakupan audit CORE.
     * Hak membaca riwayat diatur secara terpisah.
     */
    public bool $userAuditEnabled = false;

    /**
     * Menentukan cakupan pengguna yang boleh dilihat pada Riwayat Pengguna dalam mode v2.
     *
     * Closure menerima objek pengguna Shield yang memenuhi syarat akses dan
     * mengembalikan 'all' atau daftar ID pengguna yang diizinkan (maksimal 1000).
     * null, daftar kosong atau hasil tidak valid tidak memberikan akses.
     * Callback tidak boleh memiliki efek samping. Hak Lihat pada vendor.log-user
     * dan permission users.audit.read tetap diperlukan.
     * @var (\Closure(\CodeIgniter\Shield\Entities\User): ('all'|list<int>))|null
     */
    public ?\Closure $userHistoryScope = null;

    /**
     * Mengaktifkan fasilitas baca Riwayat Profil milik pengguna sendiri pada mode v2.
     *
     * false = fasilitas tidak aktif (bawaan).
     * true = pengguna dengan sesi yang memenuhi syarat dan hak Lihat pada
     * modul profil dapat membaca riwayat profilnya sendiri.
     * Tidak memberikan akses untuk membaca riwayat profil pengguna lain.
     */
    public bool $ownProfileHistory = false;

    /**
     * Kebijakan administrasi group dan permission individual melalui layanan internal pada mode v2.
     *
     * byActorGroup memetakan group pelaku ke daftar groups dan permissions
     * yang boleh dikelola; approve adalah callback untuk memeriksa kebijakan APP.
     * [] menonaktifkan administrasi melalui layanan ini.
     * Audit aktif, hak Kelola dan permission users.edit tetap diperlukan.
     * Konfigurasi ini tidak mendaftarkan endpoint web.
     * @var array{byActorGroup?: array<string, array{groups: list<string>, permissions: list<string>}>, approve?: callable}
     */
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
