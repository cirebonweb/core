# Konfigurasi dan sinkronisasi hak akses

Template APP baru memakai v2 dengan Lihat global Owner di luar vendor.* dan grant teknis eksplisit. Untuk APP yang sudah dikustomisasi gunakan `php spark
cirebonweb:publish --config --views --dry-run` dan gabungkan perubahan manual;
jangan gunakan `--force` pada konfigurasi APP. Matikan auto-route dan pagecache
untuk route privat; jangan cache respons login atau session lewat proxy. CSRF
global harus tetap aktif dengan CSRF berbasis sesi sesuai [konfigurasi setelah publish](../../COMMAND.md#konfigurasi-setelah-publish). Pastikan token AJAX konsisten dengan konfigurasi
regenerasi (perbarui token klien, atau pilih token sesi stabil yang divalidasi
oleh filter). Template tidak memasang Debug Toolbar sebagai filter wajib.
Pastikan tabel sesi DatabaseHandler telah dimigrasi, gunakan cookie Secure di
HTTPS, dan uji pergantian ID sesi. Registrasi dan remember-me template default
mati; audit juga setting APP efektif yang dapat menimpa default tersebut.

Untuk migrasi APP existing ke mode v2, set integer `accessVersion = 2`; definisikan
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

Template baru mengaktifkan `userAccountAdministration` dengan delegasi group `user` kepada `superadmin` dan `developer`. APP existing dapat mengaktifkannya secara eksplisit setelah menyesuaikan policy delegasi. Fitur tambah/edit/status akun biasa memakai Kelola + permission Shield, native models, transaksi MySQLi/InnoDB dan storage sesi database CORE; tidak tersedia saat audit/epoch aktif. Lihat kontrak User List pada [modul hak akses](modul-hak-akses.md).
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
Untuk database baru ikuti [urutan migrasi](../../COMMAND.md#database-core). Untuk database berisi data penting, periksa schema dan ledger serta siapkan jalur yang mempertahankan data. Selaraskan model/SQL override dan aset profil; metadata sesi menggunakan `created_at`, sedangkan `timestamp` adalah kolom handler CI4.

Saat opt-in, jangan daftarkan Shield register, magic link atau auth actions;
gunakan `only => ['login', 'logout']` pada `Auth::routes()`. Jangan panggil
writer Shield CLI, job/import, hook atau override APP di luar kontrak. Kontrol
tersebut tanggung jawab APP (akses shell, role DB, route dan scheduler),
bukan jaminan CORE atas direct SQL. Jalur profil CORE yang belum diaudit
ditutup; pencatatan grant bukan audit sesi atau audit akun lengkap.

`UserGrantAdministration::replace()` adalah layanan internal, bukan
endpoint. Jangan hubungkan ke route web. Gunakan actor dari konteks autentikasi tepercaya.
Writer v2 tidak memanggil hook legacy `terapkanGrup`; ekstensi wajib masuk
melalui guard dan transaksi yang sama. Policy APP harus murni/read-only dan
memeriksa scope target, komposisi awal/akhir, review transfer dan efek grant di
luar Shield, termasuk hak administratif/transitif APP. Perubahan kebijakan
Settings/config tidak diserialisasi oleh lock user; hentikan writer saat
melakukan perubahan kebijakan. Model/entity Shield custom ditolak.

## Sinkronisasi profil dan riwayat

Kontrak [hak akses](modul-hak-akses.md), [profil](modul-profil.md) dan [audit](modul-log.md) menjelaskan perilaku masing-masing fitur. Untuk APP existing, inventaris route, namespace, helper, policy efektif, Settings, model/SQL override, ledger, view/aset yang diubah dan storage sesi sebelum perubahan. Jangan mengubah DB yang memuat data penting; buat rencana preservatif tersendiri. Jangan jalankan salinan migrasi CORE di namespace APP.

- V2 dengan audit hanya membuka Info/Foto sendiri melalui controller CORE; view publish memakai canEditProfileInfo/canEditProfileFoto terpisah. Jangan menyambungkan hook/override writer yang belum tercakup. Akun tetap tertutup. Hosting foto harus memenuhi kontrak modul profil.
- Reader independen dari flag writer; merge properti userHistoryScope/ownProfileHistory ke Config/CrbAkses.php, registry Shield permission users.audit.read dan modul vendor.log-user sesuai policy APP, panggil auditHistory($routes) pada cabang v2. Jangan salin mapping sintetis. Merge link Riwayat Profil pada view sendiri sesuai gate AuditHistory::targets('profile'). Lihat Modul Log untuk batas scope dan redaksi. File publish lama tidak diperbarui otomatis.
- Sebelum membuka fitur di APP, verifikasi explicit level, route/filter/permission, CSRF, session/no-cache, audit writer gate, UI dan request langsung, data sensitif, policy/override dan rollback.
