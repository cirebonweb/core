# Pekerjaan sementara — Revisi arsitektur hak akses CORE

Status: HA-01 diterima teknis dengan catatan transisi; HA-02 menunggu arahan pemilik. Dokumen sementara kolaborasi GPT Chat dan GPT Cline CORE, bukan dokumentasi permanen atau matriks bisnis Portal MA.

## 1. Baseline dan aturan kolaborasi

- CORE: main `a1001132dd733336f8233d2e4a5f56bb8dae23dc`, rilis 1.0.6 (30 November 2026). Portal MA: main `d29c022721f23aa6ff3fb2985768b4e7f568dca2`, composer.lock CORE 1.0.5, constraint ^1.0. Selalu cek ulang main, tag, status lokal dan diff sebelum bekerja.
- Referensi permanen: [Konsep](Konsep.md), [Hak akses](modul-hak-akses.md), [Profil](modul-profil.md), [Daftar kerja](daftar-kerja.md), [Log AI](log-ai.md), [Arsitektur](../../ARSITEKTUR.md), [Command](../../COMMAND.md), [README](../../README.md).
- GPT Chat menyusun kontrak, mengaudit source/laporan, mengarahkan koreksi dan bila perlu memperbarui dokumen ini. Cline mengimplementasi, menguji runtime, memperbarui laporan pada bagian akhir file ini, commit dan push. Pemilik memberi persetujuan tahap. Jangan menimpa perubahan pihak lain, jangan force push, jangan otomatis lanjut tahap berikutnya.
- CORE reusable untuk berbagai APP; APP menentukan policy. Digital Printing dan Portal MA Lama read-only. Tidak menetapkan matriks bisnis Portal MA. Jangan mengubah A–G, H sementara, transaksi, migration, konfigurasi/wewenang akun bisnis atau pekerjaan Nota di main Portal MA.
- Informasi pemilik 2 Desember 2026: APP `D:\xampp\htdocs\cirebonweb-app` khusus laboratorium CORE, dependency Composer path `../cirebonweb-core`, dev-main; boleh dibangun ulang setelah verifikasi target DB dan backup bila dibutuhkan. Gunakan APP ini untuk HTTP/browser/publish dan integrasi CORE tanpa menunggu release. Periksa symlink/junction vs mirror, autoload, SHA source nyata (reference lock belum tentu HEAD yang berjalan), serta file bootstrap hasil publish yang tidak otomatis tersinkron. Pertahankan harness unit/CLI di CORE. Cline tetap dalam percakapan CORE; multi-root workspace CORE+APP bila perlu. Usulan GPT Chat: simpan APP sebagai repository private terpisah jika pemilik menginstruksikan, dengan source uji, composer.json/lock portabel, fixture dummy, instruksi setup; audit rahasia dan histori Git sebelum push, jangan unggah .env, vendor, dump, log sensitif atau kredensial; jangan mengubah visibility publik tanpa izin. Catat SHA CORE dan APP atau diff lokal yang digunakan; laporan utama tetap pada dokumen ini.
- Portal MA hanya untuk regresi integrasi akhir setelah kandidat CORE stabil; worktree/branch uji terpisah, dependency terkunci dan DB test terisolasi. Baseline bandingkan versi CORE yang terkunci pada APP, rilis 1.0.6 bila diperlukan, lalu kandidat. Jangan upgrade main Portal MA tanpa arahan tersendiri; tidak menggabungkan perubahan uji ke main.
- Versi tiga angka dengan setiap segmen 0–9 sesuai arahan pemilik (1.0.7, 1.0.8, 1.0.9, 1.1.0, dst. sampai 2.0.0 bila diperlukan). Jangan ubah tag/rilis lama. Commit tidak harus menghasilkan rilis. Usulkan rilis setelah paket kerja lolos pengujian dan evaluasi; pastikan README, tag, release notes dan referensi Composer konsisten. Breaking change harus eksplisit (pertimbangkan major 2.0.0; constraint ^1.0 tidak akan memasangnya). Jangan menerbitkan rilis parsial yang membuka hak akses; kandidat lokal dapat diuji melalui dependency path/worktree atau ref yang terkunci, tanpa edit vendor permanen.

## 2. Kontrak konsep yang disetujui

- Satu user dapat memiliki beberapa group Shield terdaftar; grant aditif, ambil tingkat tertinggi: 0 Tidak Akses, 1 Lihat, 2 Kelola. Kelola mencakup Lihat. Tidak ada deny per group yang membatalkan grant group lain.
- Definisi group, title, permission khusus, matrix Shield tetap source APP (AuthGroups); relasi pengguna/group/permission tetap Shield. Identifier teknis CORE dipertahankan; identifier bisnis berprefix divisi menjadi urusan APP. Tidak ada tabel role/menu baru, menu pengaturan role baru, atau policy per pembuat data otomatis.
- CrbAkses untuk hak umum; CrbMenu hanya metadata; menu tersembunyi bila tidak punya Lihat; tombol tanpa hak aktivitas disabled, tetapi backend tetap wajib menolak request langsung. Data sensitif, scope data, kondisi transaksi dan validasi bisnis tetap tanggung jawab APP.
- Permission khusus memakai Shield User::can(), bersifat tambahan (group atau individual) dan tidak menaikkan tingkat umum. Aktivitas dapat mensyaratkan Lihat + permission atau Kelola + permission sesuai APP. Permission saja tidak membuka modul tanpa Lihat. Kelola bukan semua permission khusus. Tidak ada bypass otomatis superadmin/developer.
- Pilihan konfigurasi: gunakan global + globalExcept (bukan dua mekanisme scope sekaligus). Global berlaku pada semua modul terdaftar kecuali pengecualian, deny absolut dan ketentuan autentikasi. APP yang tidak mengisi global tidak punya grant global. Pengecualian hanya menonaktifkan grant global, bukan grant lokal. Contoh di bawah adalah sintaks ilustratif, bukan mapping bisnis yang disetujui.

```php
public array $global = [
    'lihat'  => ['superadmin'],
    'kelola' => [],
];
public array $globalExcept = ['vendor.*'];
public array $modules = [
    'home.dashboard' => 'session',
    'printing.nota' => [
        'lihat'  => ['dp_supervisor'],
        'kelola' => ['dp_cs', 'dp_admin'],
    ],
    'printing.laporan' => ['dp_cs', 'dp_admin'],
    'printing.cetak'   => ['dp_operator'],
];
```

Format list group nonkosong adalah singkatan Kelola; bentuk eksplisit kelola juga sah, tidak perlu menduplikasi group pada lihat. Key lihat/kelola boleh tidak ada. Owner Portal MA harus memperoleh Lihat global seluruh halaman bisnis yang sudah terdaftar; cakupan teknis tidak otomatis ikut. APP nantinya meninjau pengecualian termasuk modul profil/dropdown/shared bila perlu. Grant global tidak mendaftarkan route atau membuka key hilang.

### Detail kontrak teknis untuk HA-01 (arahan GPT Chat; validasi sebelum aktivasi)

- Kontrak baru: 'public' = Lihat anonim maupun login; 'session' = Lihat setelah login; 'deny' = selalu Tidak Akses termasuk global; 'kelola' => 'session' boleh bila eksplisit dan autentikasi sah. Public tidak pernah memberi Kelola anonim. Grant lokal/global yang sah digabung dengan max. Format baru [] jangan dianggap public secara implisit: tolak sebagai konfigurasi ambigu; pada kontrak legacy [] tetap public. Pertahankan perilaku legacy 'session', daftar group dan API lama pada APP yang belum opt-in. Jangan diam-diam mengubah semantik legacy atau mengaktifkan kontrak baru pada APP yang masih memakai route lama. Usulan transisi: properti eksplisit accessVersion=2 pada config APP, default legacy bila tidak ada; Cline boleh mengusulkan alternatif yang lebih sederhana/aman dengan bukti, jangan ubah kontrak tanpa persetujuan. Kontrak baru hanya diaktifkan setelah route dan call site yang terkait sudah dipisahkan dan diuji.
- Satu resolver/service reusable menjadi sumber evaluasi, helper/filter/menu delegasi ke situ. Helper target: tingkatAkses(module) -> 0/1/2; aksesModul(module, level='lihat') -> bool; aksesMenu tetap memeriksa Lihat. Filter target crbAkses:module[,lihat|kelola], default Lihat. Unknown key, level, group konfigurasi, bentuk array/mixed atau pola pengecualian invalid => fail closed, log diagnosis aman. Validasi terhadap group Shield efektif yang sah; jangan membuat ulang matcher permission Shield. Pola globalExcept exact key atau prefix bertitik dengan wildcard terminal (mis. vendor.*); jangan substring match. Tidak ada grant untuk user anonim atau akun yang tidak sah pada hak terproteksi. Hindari cache keputusan lintas sesi/user.
- Pisahkan autentikasi/session dari otorisasi; gunakan kontrol Shield untuk banned/inactive/pending, login redirect HTML dan status 401/403 AJAX/API konsisten. Jangan mengandalkan HTTP method untuk klasifikasi: POST tabel/preview bisa baca, mutasi/side effect harus dicek secara eksplisit. Jangan mengandalkan disabled UI, header AJAX atau filter group saja.
- Shield v1.5.0 pada Portal MA membaca matrix/permissions lewat Settings; audit effective config agar kebijakan source tidak dapat diubah diam-diam lewat Settings. Cek kompatibilitas versi Shield minimum CORE. Gunakan permission Shield asli, bukan reimplementasi.

## 3. Roadmap dan gerbang

| Tahap | Cakupan | Status |
| --- | --- | --- |
| HA-01 | Baseline, resolver CrbAkses bertingkat, validasi config, helper dan unit test; kontrak baru belum diaktifkan pada route APP/vendor | Diterima teknis; catatan ditindaklanjuti HA-02 |
| HA-02 | Filter, route builder, menu, action UI dan otorisasi per endpoint CORE; pemisahan profil sendiri/lintas user, statistik/dropdown, integrasi permission Shield | Siap setelah arahan pemilik |
| HA-03 | User List, delegasi group/permission, proteksi akun istimewa, syncGroups, multi-group label, hardening template session/CSRF/pagecache dan kebijakan default | Menunggu |
| HA-04 | Troubleshooting production opsional CORE: rancang kontrak dan implementasi setelah persetujuan rinci | Menunggu |
| HA-05 | Uji APP bersih, regresi kompatibilitas Portal MA terisolasi, review publish/dependency, rilis kandidat stabil, konsolidasi dokumentasi permanen dan hapus file sementara setelah izin | Menunggu |

Tidak mengaktifkan kebijakan baru pada APP produksi/APP nyata sampai HA-02/03 dan tes keamanan terkait lolos. Jika ada temuan blocker pada legacy, laporkan dan usulkan koreksi prioritas; jangan memperluas tahap secara sepihak.

### Temuan audit yang harus ditangani pada tahap terkait

- CrbRoutes sekarang menerapkan satu filter ke baca dan mutasi. Route override, daftarRute, grup filter CI4 dan auto-routing perlu diperiksa agar endpoint tidak lolos. Legacy APP harus tetap kompatibel tanpa privilege escalation. Profil::canManageProfile memakai aksesModul vendor.user-list untuk baca dan ubah. Statistik mencakup data beberapa modul; Dropdown perlu scope resource. Jangan mengasumsikan Lihat berarti boleh membaca rahasia, HPP, kredensial, payload log sensitif, ekspor, atau semua data.
- UserList::update dapat mengubah kredensial tanpa mengubah group; updateStatus tidak memeriksa target istimewa; simpan fallback default group harus diperiksa. Lindungi target/aktor, perubahan kredensial dan status, self-escalation dan admin terakhir; delegasi hanya group yang diizinkan APP. Pakai syncGroups Shield dan verifikasi atomisitas transaksi serta rollback. Pertahankan hook subclass APP selama kompatibilitas; jangan otomatis membuka UI pemberian permission individual. Label group AuthGroups title, seluruh group ditampilkan sesuai kebutuhan UI.
- Template publish: CSRF nonaktif, pagecache required, beberapa setting/log/statistik session; tidak aman diasumsikan siap production. Cek SessionAuth, filter permission Shield (alias belum tersedia), respons AJAX, cache privat dan default route yang aman. Portal MA sudah punya mitigasi sebagian. Publisher tetap bootstrap anti-timpa; update selektif, --dry-run, tidak --force menyeluruh.
- Troubleshooting: capability opt-in, default off, actor/session-bound, waktu terbatas, scope diagnostik eksplisit, alasan, autentikasi ulang bila perlu, audit persisten aktivasi/aktivitas/expiry/revoke, redaksi rahasia. APP mengatur eligibility, durasi, scope, approval opsional. Tidak mengubah CI_ENVIRONMENT, toolbar global, impersonation atau bypass domain. Penyimpanan dan hak khusus dibahas HA-04, bukan saat ini.
- Portal MA masih SingleGroup, PrintingAccess, PrintingDevelopmentAccess, PrintingAction, subclass UserList dan UI single-select; semua tetap pada baseline hingga revisi APP disetujui terpisah. Pengujian compatibility tidak menghapus gate development/test, H sementara, proteksi HPP atau validasi domain.

## 4. Instruksi HA-01

1. Sinkronkan repo CORE, baca file ini serta dokumentasi permanen/source relevan; identifikasi perubahan lokal tanpa menghapusnya. Catat baseline SHA dan versi nyata.
2. Siapkan test harness yang dapat direproduksi di CORE (atau APP uji terisolasi bila perlu), audit API Shield/CI4, rancang resolver tunggal, tipe level/konstanta dan strategi opt-in legacy. Implementasikan resolver dan helper secara bertahap, validasi strict, tanpa perubahan policy bisnis, tanpa migrasi/tabel baru, tanpa mengaktifkan kontrak baru pada template route yang belum aman. Jika helper default legacy dipertahankan, buktikan hasil lama identik. Jangan mengubah route/filter produksi pada tahap ini; integrasi filter/mutasi menunggu HA-02. Catat pilihan teknis dan trade-off.
3. Buat tes otomatis untuk konfigurasi legacy public/session/list; kontrak baru public/session/deny/list/map; kelola mencakup lihat; multi-group, overlap, urutan group, no-group/anonim, global kosong/lihat/kelola, pengecualian exact/prefix, grant lokal tetap berlaku di pengecualian, deny absolut, unknown key/level/group dan konfigurasi rusak; grant individual Shield tidak menaikkan level umum; akun tidak sah tidak menerima akses terproteksi. Uji menu/helper legacy jika tersentuh, dan catat tes integrasi yang belum dilakukan. Jangan klaim runtime jika hanya lint/mock.
4. Jalankan php -l, composer validate, git diff --check, suite yang tersedia; laporkan perintah, jumlah test/assertion, expected/actual dan batas lingkungan. Bila menguji Portal MA, isolasi, catat baseline 1.0.6 dan kandidat, jangan mengubah main, jangan menjalankan operasi DB destruktif tanpa verifikasi.
5. Commit source/test secara logis pada CORE; update laporan HA-01 di bawah dan commit/push. Jangan lanjut HA-02, jangan publish rilis baru dulu, jangan ubah versi APP utama atau dokumentasi permanen secara luas pada tahap ini. Jika ada perbedaan keputusan atau blocker, laporkan sebelum mengambil tindakan di luar ruang lingkup.

## 5. Format laporan dan evaluasi

Cline mengisi bagian tahap yang sama setiap koreksi (tidak perlu file laporan baru). Catat tanggal, baseline dan SHA implementasi, file berubah, keputusan teknis, perintah/hasil tes (statis/lint/unit/integrasi/HTTP dipisah), lingkungan uji & dependency, temuan/blocker, pekerjaan tersisa, status push, rekomendasi. Jangan menyimpan rahasia. GPT Chat mengisi evaluasi dan arahan lanjutan setelah memeriksa GitHub. SHA commit laporan dapat disampaikan di chat setelah push.

### HA-01 — Laporan Cline

**2 Desember 2026 (lokal) — fondasi diimplementasikan dan diuji; menunggu evaluasi.**

- Baseline rilis CORE `1.0.6`: `a1001132dd733336f8233d2e4a5f56bb8dae23dc`. Baseline kerja `main`: `ce0a091e787557bf3bbc5114d57804dacf79ceb6`, diperoleh dengan `git fetch origin main` dan `git merge --ff-only origin/main`. File lokal `audit-core-2026-11-30.md` tetap untracked, dengan hash isi yang sama sebelum dan sesudah pekerjaan. Tag/rilis tidak diubah.
- Implementasi `905453234298373c5fdf7e5e295668ee7cb779ce`: `src/Libraries/CrbAksesResolver.php`, `src/Libraries/CrbAksesConfigurationException.php`, `src/Helpers/crb_akses_helper.php` dan [harness `tests/`](../../tests/README.md). Commit implementasi sudah terverifikasi di `origin/main`; laporan dikirim terpisah dan SHA/status push final disampaikan di chat.

**Implementasi dan keputusan teknis**

- Resolver mengembalikan `0/1/2`; grant aditif menggunakan tingkat tertinggi. Mendukung `public`, `session`, `deny`, list Kelola, map Lihat/Kelola, `kelola => 'session'`, grant global dan pengecualian exact/prefix bertitik. Pengecualian hanya menghapus grant global. `deny` dan modul yang tidak terdaftar tidak dapat dibuka oleh global. Modul v2 `[]` ditolak; global `[]` berarti tanpa grant. Validasi seluruh policy v2 mendahului evaluasi aktor: satu entri rusak menggagalkan evaluasi, termasuk permintaan ke modul lain. Diagnosis validasi v2 tidak menyertakan nilai mentah. Tidak ada cache keputusan CORE atau matcher permission baru.
- Legacy tetap default bila `accessVersion` tidak ada (atau integer `1`); `[]` tetap publik, `session` dan list memakai panggilan Shield lama, dan exception konfigurasi legacy dipertahankan. Tingkat yang berasal dari legacy maksimal Lihat karena kontrak ini tidak mengklasifikasikan mutasi; boolean satu argumen tetap sama. `crb_group_label` dan helper menu tidak diubah.
- **Perlu konfirmasi:** integer `accessVersion = 2` hanya untuk pengujian fondasi. `tingkatAkses($module)` dan `aksesModul($module, 'lihat'|'kelola')` menguji v2 secara eksplisit. Untuk mencegah grant Lihat membuka call site mutasi lama, `aksesModul($module)` menolak pada v2 walaupun deklarasi parameter default-nya `'lihat'`. Konsekuensinya, menu/filter legacy tidak menerima grant v2. Jangan mengaktifkan v2 di APP nyata; perilaku menu dan default filter final menunggu HA-02. Tidak ada perubahan filter, route, controller, template publish, policy APP, atau skema CORE.
- Sesi v2 menggunakan authenticator Shield bertipe `Session` yang sedang dipakai, tanpa mengganti authenticator pada service bersama. Pending tidak lolos `loggedIn()`. Untuk akses terproteksi, akun harus aktif, tidak banned dan lolos `isActivated()`. Pemeriksaan flag `active` eksplisit penting karena Shield menganggap `isActivated()` benar ketika aksi aktivasi registrasi tidak disyaratkan, sedangkan CORE memakai flag tersebut sebagai status akun. Kontrol lama tidak diubah.
- Audit sumber Shield 1.4.0 dan 1.5.0: registrasi group efektif melalui `setting('AuthGroups.groups')`; keanggotaan melalui `User::inGroup()` dengan key kanonis lowercase; permission khusus tetap `User::can()`. **Perlu keputusan APP sebelum aktivasi:** handler Settings dapat mendahului config file untuk groups, matrix dan permissions. Harness membuktikan override group efektif langsung memengaruhi validasi v2, bukan bahwa produksi bebas override. Inventarisasi override serta pembatasan write Settings perlu dilakukan pada APP nyata; HA-01 tidak memilih ulang sumber Shield atau mengubah setting APP.

**Verifikasi (akhir)**

| Jenis | Perintah / ekspektasi | Aktual |
| --- | --- | --- |
| Audit statis | Telusuri filter, route builder/template, helper/menu, profil lintas user dan API Shield; cek diff terhadap `ce0a091` | Filter lama masih satu tingkat untuk baca/mutasi; profil lintas user masih memakai policy `vendor.user-list` yang sama. Dibiarkan tidak berubah dan tidak diaktifkan pada v2. |
| Lint / metadata / whitespace | `php -l` untuk seluruh file PHP tracked dan PHP kandidat; `composer validate --strict`; `git diff --check` dan `git diff --cached --check` | 135 file tanpa error sintaks; Composer valid; whitespace lulus. |
| Unit resolver | PHPUnit `tests/unit` dengan bootstrap harness; ekspektasi level/maksimum dan exception untuk input v2 rusak | 41 tes / 41 assertion lulus. |
| Integrasi regresi legacy | `--filter Legacy tests/integration`, source CORE 1.0.6 dari worktree detached dahulu, lalu kandidat pada dependency yang sama | Kedua run 4 tes / 17 assertion lulus. Hasil helper/menu anonim, sesi/group dan exception yang diuji identik. |
| Integrasi kandidat | PHPUnit `tests/integration`; ekspektasi level, fail-closed, blokir call site lama, akun pending/inaktif/banned, grup efektif, dan permission individual tidak menaikkan tingkat umum | 9 tes / 49 assertion lulus pada Shield 1.5.0 / Settings 2.4.0. Suite gabungan `tests`: 50 tes / 90 assertion lulus pada masing-masing kombinasi, termasuk Shield 1.4.0 / Settings 2.2.0. |
| Runtime HTTP / APP nyata | Login dan respons HTML/AJAX/API; mutasi, cache/CSRF, publish dan Portal MA | Tidak dijalankan. Integrasi CLI menggunakan Shield/DB nyata tetapi sesi diisi fixture CI4 dan tidak melakukan request HTTP. Tidak ada perubahan pada Portal MA atau ekosistem Nota Digital Printing. |

Lingkungan: Windows, PHP CLI 8.2.12, Composer 2.9.5, CI4/appstarter 4.7.6, PHPUnit 10.5.67 dan dua APP sementara tanpa `.env` dengan SQLite `:memory:`. Perintah reproduksi di `tests/README.md`. Instalasi awal terhalang CA Composer dan diulang dengan CA bundle XAMPP tanpa menonaktifkan TLS. Uji integrasi awal mengungkap masalah fixture (CSRF session, metadata SQLite serta service Auth/Settings persisten antar tes); fixture dikoreksi dan baseline/kandidat dijalankan ulang. Tidak ada database produksi yang dipakai.

**Rekomendasi:** evaluasi HA-01 terlebih dahulu, termasuk guard pemanggilan legacy dan aturan akun aktif. Jangan publish rilis atau membuka v2 pada APP nyata; pemisahan endpoint serta tes HTTP dan regresi APP nyata masih diperlukan pada tahap yang berwenang.

### HA-01 — Evaluasi GPT Chat

**2 Desember 2026 — diterima teknis sebagai fondasi, bukan persetujuan aktivasi v2 atau release.** GPT Chat memeriksa main `ce66363ec9972304e7df3335de469516598f7663`, commit implementasi `905453234298373c5fdf7e5e295668ee7cb779ce`, resolver, helper, README harness, ringkasan assertion source tes dan laporan Cline. Tidak menjalankan ulang tes runtime/lint. Hasil Cline: 50 tes/90 assertion per kombinasi Shield/Settings, legacy baseline/kandidat 4 tes/17 assertion. Source resolver sesuai konsep max grant, exact/prefix exception dan deny absolut; belum ada bukti HTTP.

Catatan dan arahan untuk HA-02 (menunggu pemilik):
- Pertahankan guard v2 terhadap `aksesModul($module)` tanpa level. Gunakan level eksplisit di seluruh call site internal v2, termasuk menu yang memeriksa Lihat; jangan mengubah arti call site legacy atau menghapus guard hanya untuk mendapatkan sintaks ringkas. Filter v2 juga sebaiknya mewajibkan level eksplisit; jika memakai shorthand baca, hanya boleh setelah memastikan route mutasi lama tidak bisa lolos. Legacy satu argumen tetap berperilaku lama. Legacy resolver hanya mengembalikan level Lihat, sehingga jangan sekadar menambah cek Kelola tanpa mempertimbangkan kontrak legacy; pisahkan jalur kompatibilitas secara teruji.
- Setujui secara teknis pemeriksaan active, banned, pending dan aktivasi untuk hak terproteksi. Public read tetap tersedia sebagai akses anonim. Audit konfigurasi Shield efektif dan override Settings; jangan mengganti mesin permission Shield. APP mengelola AuthGroups melalui source; cegah atau deteksi override tidak sah dan dokumentasikan konsekuensinya sebelum aktivasi.
- Catatan kecil: grantMap saat ini menerima `kelola => 'session'` juga pada global. Kontrak global ditujukan untuk daftar group; rekomendasi batasi global pada list group saja, pertahankan session Kelola lokal eksplisit. Tambahkan tes penolakan global session bila disetujui. Validasi seluruh policy di setiap evaluasi fail closed; ukur dampaknya saat menu/route APP bertambah, jangan mengorbankan keamanan demi cache.
- HA-02: inventaris semua route CORE (baca/mutasi/side effect, termasuk POST read), filter grup/override/auto-route, helper/controller/profile/sidebar dan action UI. Jaga legacy; pada v2 klasifikasi baca/kelola secara eksplisit, permission khusus via Shield dengan respons HTTP konsisten. Pemisahan profil pribadi vs lintas akun, statistik per resource, dropdown sensitif. Test request langsung, anonim/invalid session, 401/403, global, multi-group, read-only, permission khusus dan mutasi. Jangan menganggap akses Lihat mengizinkan membaca rahasia. Untuk User List mutasi yang belum aman sampai HA-03, jangan membuka kepada aktor baru; gunakan kebijakan uji terisolasi.
- APP lokal khusus CORE menjadi target utama uji HTTP. HA-02 boleh mengaktifkan v2 hanya pada APP laboratorium yang terisolasi, bukan Portal MA atau APP nyata. Siapkan baseline legacy dan regresi pada APP, cek CSRF/cache/route filter dan otorisasi backend. HA-03 tetap menangani hardening lengkap User List dan template. Jika blocker, laporkan dan hentikan aktivasi yang tidak aman. Tidak ada release sebelum evaluasi.
- Laporan HA-02 harus mencatat SHA CORE, SHA APP (atau status/diff jika belum Git), versi dependency, mode path, route/filter aktual, tes HTTP dan hasil expected/actual, serta perubahan fixture. Jangan lanjut HA-03 otomatis.

### HA-02 — Laporan Cline

Belum dikerjakan.

## 6. Penutupan dokumen sementara

Setelah seluruh tahap disetujui pemilik, pindahkan keputusan final ke modul-hak-akses.md, Konsep.md dan modul-profil.md bila relevan; selaraskan daftar-kerja.md, log-ai.md, ARSITEKTUR.md, README.md, COMMAND.md sesuai perubahan nyata. Pertahankan bukti uji dan histori yang diperlukan; jangan duplikasi dokumen konsep. Hapus file sementara ini dalam commit penutupan setelah review. Riwayat tetap tersedia di Git.
