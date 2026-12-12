# Pengaturan dan komponen aplikasi

CORE menyediakan utilitas bersama; APP tetap memiliki model, validasi domain, scope data, policy akses dan route bisnis. Kontrak akses di [modul hak akses](modul-hak-akses.md), pengaturan email/autentikasi di [modul autentikasi](modul-autentikasi.md), prosedur publish di [COMMAND](../../COMMAND.md).

## Pengaturan dan statistik

| Modul | Key | Fungsi |
|---|---|---|
| Pengaturan Umum | vendor.setting-umum | Sistem/situs, logo, SMTP dan switch fitur auth yang diizinkan |
| Cache | vendor.setting-cache | Daftar/penghapusan cache dan konfigurasi durasi |
| Optimasi | vendor.setting-optimasi | Informasi database, log/debug, ANALYZE/OPTIMIZE TABLE |
| Riwayat Login | vendor.user-login | Data Shield auth_logins dan pengelolaannya |
| Log Email | vendor.log-email | Metadata/status pengiriman dari log_email dan pengelolaannya |

Pada v2, statistik menggunakan policy modul sumber: vendor.user-list, vendor.user-login atau vendor.log-email. Optimasi dan Log Email mensyaratkan Kelola, termasuk halaman baca. Pengaturan Umum/Cache menggunakan Lihat untuk halaman baca dan Kelola untuk mutasi sesuai klasifikasi route. Jangan memberikan akses atas secret atau aktivitas teknis hanya karena pengguna dapat melihat menu lain. Operasi optimasi/pembersihan berdampak pada data atau file; gunakan policy, validasi target dan backup sesuai APP.

## Cache

[Crb.php](../Config/Crb.php) menyediakan default cache TTL dalam detik (900), cache_device (900), dan statistik_user_list, statistik_user_login, statistik_log_email (3600). [CacheLibrari](../Libraries/CacheLibrari.php) membaca writable/json/crb_cache.json; nilai JSON mengungguli default config ketika dibaca. APP dapat override Config\Crb. ttl($key, $default) membaca TTL dan memakai fallback yang diberikan bila key tidak diketahui; knownKeys() berasal dari durasi efektif. Jangan cache respons autentikasi, keputusan akses atau data pengguna lintas scope.

Fasilitas simpan durasi hanya menerima key yang dikenal. Pada implementasi simpan() saat ini, operator union PHP menyusun durasi lama di sisi kiri; nilai key yang sudah ada dapat tetap memakai nilai lama meskipun penulisan file berhasil. Verifikasi nilai efektif setelah penyimpanan, jangan menganggap respons sukses memastikan TTL berubah.

## CRUD dan DataTables

[CrudTrait](../Controllers/Traits/CrudTrait.php) menyediakan tabel(), getId(), simpan() dan hapus(). [TabelLibrari](../Libraries/TabelLibrari.php) membantu pengolahan tabel server-side. APP menggunakan BaseController hasil publish dan menentukan modelClass, searchable, orderable, builder, data output dan data simpan sesuai kebutuhan. Pertahankan initController(), crudModel(), crudSearchable(), crudOrderable(), ajax(), json() serta properti modelClass/model. Model menentukan allowedFields dan aturan validasi; trait bukan validasi domain atau otorisasi record.

Konfigurasi Crb::crud berisi length 25, lengthMenu [10,25,50,100], searchDelay 400 dan defaultOrder null. Gunakan filter eksplisit pada setiap route nonpublik: membaca tabel/detail tidak sama dengan mutasi. APP wajib menetapkan query scope, projection aman, validasi bisnis, transaksi, batas input, relasi dan penanganan error yang sesuai; jangan mengirim secret lewat builder/getId atau detail exception SQL. Tidak semua CRUD dapat menggunakan trait generik tanpa override.

## Dropdown

[Dropdown](../Config/Dropdown.php) adalah registry resource (items default kosong). APP dapat mendefinisikan resource dengan model, value (default id), label (default nama), where, orderBy, limit dan callback. [DropdownLibrari](../Libraries/DropdownLibrari.php) memuat model dari registry; query biasa memproyeksikan value/label dan mengembalikan daftar {id,nama}, callback model yang sah bertanggung jawab atas output. Resource tidak dikenal ditolak. Endpoint DropdownTrait::getList pada v2 membutuhkan akses modul dropdown dan dropdown.<resource> Lihat serta sesi layak; v1 menggunakan filter route yang didaftarkan APP. Policy resource dan data callback tidak otomatis berasal dari nama menu.

## Layout, helper dan aset

Gunakan [arsitektur](../../ARSITEKTUR.md) untuk namespace view, helper, URL dan BaseController. Filter HtmlMinify memproses respons HTML nonkosong saat lingkungan bukan development; script, style, pre dan textarea dipertahankan dari proses minifikasi. Filter bukan sanitasi HTML. Konfigurasi Filters hasil publish harus ditinjau APP; jangan menggunakan minifikasi atau cache untuk menggantikan kontrol keamanan.
