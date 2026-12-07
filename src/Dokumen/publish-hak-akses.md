# Migrasi template hak akses CORE

Template baru tetap legacy. Untuk APP existing gunakan `php spark
cirebonweb:publish --config --views --dry-run` dan gabungkan perubahan manual;
jangan gunakan `--force` pada konfigurasi APP. Matikan auto-route dan pagecache
untuk route privat; jangan cache respons login atau session lewat proxy. CSRF
global harus tetap aktif dengan CSRF berbasis sesi sesuai [konfigurasi setelah publish](../../COMMAND.md#konfigurasi-setelah-publish). Pastikan token AJAX konsisten dengan konfigurasi
regenerasi (perbarui token klien, atau pilih token sesi stabil yang divalidasi
oleh filter). Template tidak memasang Debug Toolbar sebagai filter wajib.
Pastikan tabel sesi DatabaseHandler telah dimigrasi, gunakan cookie Secure di
HTTPS, dan uji pergantian ID sesi. Registrasi dan remember-me template default
mati; audit juga setting APP efektif yang dapat menimpa default tersebut.

Contoh opt-in v2 untuk fixture: set integer `accessVersion = 2`; definisikan
policy modul di APP dan panggil `routesV2()` hanya untuk grup yang telah
ditinjau. `crbAkses:modul,lihat` mengizinkan public read hanya jika policy
memberikannya; `session` dan `api` mewajibkan actor yang valid. Permission
eksplisit membutuhkan mode serta Shield. Jangan aktifkan pada APP existing
hanya dengan mengganti versi; audit route override dan antrean pekerjaan juga.

Delegasi group memerlukan `userGroupDelegation` dengan `protected` (daftar
group akun istimewa/administrator) serta `byActorGroup` (map group actor ke
daftar group biasa). Kelola dan `users.edit` tetap wajib. Group yang memberi
permission Shield atau grant modul CORE tidak dapat didelegasikan. APP wajib
mengecualikan pula group yang mengontrol resource APP di luar CrbAkses.
Perubahan konfigurasi Shield melalui Settings (termasuk context) harus dibatasi
ke operator tepercaya. Mekanisme transaksi ini untuk MySQLi/InnoDB dengan
koneksi default bersama. Writer eksternal harus mengikuti disiplin locking
yang sama atau tidak berjalan bersamaan; tidak ada jaminan terhadap penulis
langsung di luar kontrak. Status, pembuatan akun dan perubahan kredensial
admin lintas akun tidak dibuka oleh kontrak v2 ini.

Audit opt-in (`userAuditEnabled = true`) hanya didukung untuk v2. Omit
properti pada config lama atau gunakan `false` untuk opt-out; nilai explicit
invalid tidak memberi izin writer. Migration pembuat tabel CORE langsung
menghasilkan `log_user` dan `log_profil` pada MySQLi, termasuk saat audit opt-out.
Sebelum pemilik menyatakan Deploy, gunakan schema localhost baru atau bangun
ulang fixture disposable yang sudah diverifikasi. Menjalankan migration lagi
di atas ledger lama tidak menerapkan revisi definisi awal. Jangan jalankan
migration publish duplikat dengan `--all`. Selaraskan model/SQL override dan
perbarui `public/vendor/js/page_profil.min.js` secara selektif; data sesi
memakai `created_at`, sedangkan `timestamp` CI4 tetap.
Setelah pemilik menyatakan Deploy, gunakan migration upgrade yang menjaga
data (misalnya `ALTER TABLE`), bukan mengedit migration yang sudah diterapkan
atau membangun ulang database pengguna online.
Saat opt-in, jangan daftarkan Shield register, magic link atau auth actions;
gunakan `only => ['login', 'logout']` pada `Auth::routes()`. Jangan panggil
writer Shield CLI, job/import, hook atau override APP di luar kontrak. Kontrol
tersebut tanggung jawab deployment (akses shell, role DB, route dan scheduler),
bukan jaminan CORE atas direct SQL. Jalur profil CORE yang belum diaudit
ditutup; pencatatan grant bukan audit sesi atau audit akun lengkap.

`UserGrantAdministration::replace()` adalah command internal C2A, bukan
endpoint. Jangan menghubungkannya ke route/override sebelum hasil evaluasi dan
policy domain APP disetujui. Gunakan actor dari konteks autentikasi tepercaya.
Writer v2 tidak memanggil hook legacy `terapkanGrup`; ekstensi wajib masuk
melalui guard dan transaksi yang sama. Policy APP harus murni/read-only dan
memeriksa scope target, komposisi awal/akhir, review transfer dan efek grant di
luar Shield, termasuk hak administratif/transitif APP. Perubahan kebijakan
Settings/config tidak diserialisasi oleh lock user; hentikan writer saat
melakukan perubahan kebijakan. Model/entity Shield custom ditolak.

## Kandidat profil dan reader — sinkronisasi selektif

Kontrak [hak akses](modul-hak-akses.md), [profil](modul-profil.md) dan [audit](modul-log.md) menjadi sumber semantik; panduan ini tidak mengesahkan rollout. Untuk APP existing, inventaris route, namespace, helper, policy efektif, Settings, model/SQL override, ledger, view/aset yang diubah dan storage sesi sebelum perubahan. Jangan mengubah DB yang memuat data penting; buat rencana preservatif tersendiri. Periksa compatibility APP dan fresh install pada HA-05, jangan menjalankan migration lama dan CORE bersamaan.

- Audited v2 epoch off hanya membuka Info/Foto sendiri melalui controller CORE; view publish memakai canEditProfileInfo/canEditProfileFoto terpisah. Jangan menyambungkan hook/override writer yang belum tercakup. Akun tetap tertutup. Hosting foto harus memenuhi kontrak modul profil.
- Reader independen dari flag writer; merge properti userHistoryScope/ownProfileHistory ke Config/CrbAkses.php, registry Shield permission users.audit.read dan modul vendor.log-user sesuai policy APP, panggil auditHistory($routes) pada cabang v2 yang sudah diaudit. Jangan salin mapping sintetis. Merge link Riwayat Profil pada view sendiri sesuai gate AuditHistory::targets('profile'). Lihat Modul Log untuk batas scope dan redaksi. File publish lama tidak diperbarui otomatis.
- Sebelum membuka fitur di APP, verifikasi explicit level, route/filter/permission, CSRF, session/no-cache, audit writer gate, UI dan request langsung, data sensitif, policy/override dan rollback. Pertahankan epoch off, tidak ada izin mengaktifkan lifecycle atau release.

