<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class CrbAkses extends BaseConfig
{
    /**
     * Versi kebijakan hak akses.
     *
     * 1 = akses legacy berdasarkan sesi dan group.
     * 2 = akses bertingkat Lihat dan Kelola (template APP baru).
     * Nilai selain 1 dan 2 tidak didukung.
     */
    public int $accessVersion = 2;

    /**
     * Hak akses global untuk group Shield pada mode v2.
     *
     * [] berarti tidak ada tambahan hak akses global.
     * Owner mendapat Lihat global; APP dapat menyesuaikan grant ini.
     * Kelola mencakup Lihat. Hak global hanya berlaku pada modul terdaftar
     * yang tidak ditolak oleh kebijakan modul; pengecualian diatur pada globalExcept.
     * @var array{lihat?: list<string>, kelola?: list<string>}
     */
    public array $global = ['lihat' => ['superadmin']];

    /**
     * Daftar modul yang dikecualikan dari hak akses global pada mode v2.
     *
     * Contoh: ['vendor.setting-umum', 'contoh.*'].
     * Gunakan key modul atau awalan modul dengan wildcard di bagian akhir.
     * Hak akses yang ditetapkan langsung pada modules tetap berlaku.
     * [] berarti tidak ada pengecualian.
     * @var list<string>
     */
    public array $globalExcept = ['vendor.*'];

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
    public array $userGroupDelegation = [
        'protected' => ['superadmin', 'admin', 'developer', 'beta'],
        'byActorGroup' => ['superadmin' => ['user'], 'developer' => ['user']],
    ];

    /** Administrasi akun biasa sesuai delegasi; hanya saat audit/epoch tidak aktif. */
    public bool $userAccountAdministration = true;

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
     * V2: 'public', 'session', 'deny', daftar group (Kelola), atau map
     * ['lihat' => [...], 'kelola' => [...]]; Kelola mencakup Lihat.
     * Gunakan ['kelola' => 'session'] untuk pengelolaan profil sendiri.
     * Mode legacy tetap mendukung [] publik dan daftar group.
     * Setiap key route/menu harus terdaftar. APP mengatur hak teknis secara
     * eksplisit; grant Owner global tidak berlaku pada vendor.*.
     * @var array<string, mixed>
     */
    public array $modules = [
        'home.dashboard'          => 'session',
        'profil'                  => ['kelola' => 'session'],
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
