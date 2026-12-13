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

[CrbCache](../Config/CrbCache.php) menyediakan default cache TTL dalam detik (900), cache_device (900), dan statistik_user_list, statistik_user_login, statistik_log_email (3600). [CacheLibrari](../Libraries/CacheLibrari.php) membaca writable/json/crb_cache.json; nilai JSON mengungguli konfigurasi. ttl($key, $default) memakai fallback yang diberikan bila key tidak diketahui; knownKeys() berasal dari durasi efektif. Jangan cache respons autentikasi, keputusan akses atau data pengguna lintas scope.

Fasilitas simpan durasi hanya menerima key yang dikenal. Pada implementasi simpan() saat ini, operator union PHP menyusun durasi lama di sisi kiri; nilai key yang sudah ada dapat tetap memakai nilai lama meskipun penulisan file berhasil. Verifikasi nilai efektif setelah penyimpanan, jangan menganggap respons sukses memastikan TTL berubah.

## CRUD dan DataTables

[CrudTrait](../Controllers/Traits/CrudTrait.php) menyediakan tabel(), getId(), simpan() dan hapus(). [TabelLibrari](../Libraries/TabelLibrari.php) membantu pengolahan tabel server-side. APP menggunakan BaseController hasil publish dan menentukan modelClass, searchable, orderable, builder, data output dan data simpan sesuai kebutuhan. Pertahankan initController(), crudModel(), crudSearchable(), crudOrderable(), ajax(), json() serta properti modelClass/model. Model menentukan allowedFields dan aturan validasi; trait bukan validasi domain atau otorisasi record.

Konfigurasi [CrbCrud](../Config/CrbCrud.php) berisi length 25, lengthMenu [10,25,50,100], searchDelay 400 dan defaultOrder null. Gunakan filter eksplisit pada setiap route nonpublik: membaca tabel/detail tidak sama dengan mutasi. APP wajib menetapkan query scope, projection aman, validasi bisnis, transaksi, batas input, relasi dan penanganan error yang sesuai; jangan mengirim secret lewat builder/getId atau detail exception SQL. Tidak semua CRUD dapat menggunakan trait generik tanpa override.

APP dapat menyediakan `Config\CrbCache` atau `Config\CrbCrud` yang memperluas kelas vendor masing-masing, atau memakai env CI4, misalnya `crbcache.cache.items.cache_device` atau `crbcrud.crud.length`. Override baru yang eksplisit (termasuk env yang sama dengan default) menang untuk keseluruhan bagian terkait; key lama tidak digabungkan. Tanpa override baru untuk bagian itu, `Config\Crb` dan env lama (`crb.cache.default`, `crb.crud.length`) tetap berlaku. `config('Crb')` dan `cacheTtl()` pada objek legacy tetap tersedia selama transisi; panggilan langsung itu tidak dialihkan ke konfigurasi baru. Tidak perlu menyalin file config vendor ke APP.


## Helper form frontend

[helper_form.min.js](../Publish/Public/vendor/js/helper_form.min.js) menyediakan `CirebonwebForm` (reset, validasi, AJAX, cek perubahan, notifikasi), `CirebonwebDropdown` dan `CirebonwebTable`. Muat melalui view plugin/js_tabel_form setelah jQuery dan plugin yang dibutuhkan; `Beranda` pada core.min.js tetap menangani antrean CSRF. APP dapat membuat helper khusus tanpa menduplikasi transport dan kontrak CORE.

```javascript
CirebonwebForm.Reset('#modalMaster', {standard: true});
CirebonwebForm.Isi('#formMaster', data, ['id', 'nama', 'jenis_id']);
CirebonwebForm.Fetch(url, $('#formMaster').serialize(), 'POST', {
    structured_errors: true,
    before_call: () => tombol.prop('disabled', true),
    after_call: () => tombol.prop('disabled', false)
}).done(response => {
    if (response.success) CirebonwebTable.Reload(false, '#tabelMaster');
});
```

- `Reset(target)` tetap mengikuti perilaku legacy; `Reset(target, {standard: true})` menerima tepat satu form atau container berisi tepat satu form. Mengembalikan nilai default native, menghapus hidden biasa (mis. id), menjaga hidden CSRF sesuai meta csrf-token/data-field dan field data-skip-reset="true" (nilai dan status checkbox/radio; file input tetap direset), membersihkan validator yang telah dibuat dan tampilan Select2. Untuk token tanpa meta, tandai field dengan data-skip-reset. Tidak menjalankan callback change APP secara umum; refresh widget Select2 memakai change.select2.
- `Isi(target, data, fields)` hanya mengisi field yang ada pada daftar eksplisit dan own key data, dengan string, angka finite atau null (kosong). Melewati field disabled, field terlindungi, password, file, checkbox/radio, multiselect, nama berulang dan nilai objek/array. APP memuat opsi dropdown sebelum mengisi select dan menangani komponen kompleks secara eksplisit. Nilai yang dikirim ke form tetap harus divalidasi backend; allowlist UI bukan kontrol keamanan.
- `Fetch(url, data, method = 'POST', options = {})` tetap mengembalikan jqXHR dan menggunakan jQuery AJAX, before_call/after_call, indikator loading dan opsi AJAX yang didukung (untuk FormData gunakan processData:false, contentType:false). Opsi structured_errors:true bersifat opt-in: pesan response success:false pada HTTP sukses atau 400/404/409/422 same-origin ditampilkan sebagai teks biasa, dari string atau nilai string tingkat pertama dalam objek/array. Untuk metode mutatif wajib ada header X-Cirebonweb-CSRF-Refresh sebelum pesan domain ditampilkan. APP hanya mengaktifkan opsi ini pada endpoint yang menjamin pesan publik aman, tidak mengirim exception SQL/secret, dan mempertahankan filter CSRF. Tidak menafsirkan 403, timeout, parsererror, queued abort atau 5xx sebagai validasi domain; bila hasil mutasi tidak pasti, muat ulang dan periksa data sebelum mengulang secara manual. Tidak melakukan retry, tidak mengubah response/jqXHR atau memperluas hak akses. Hindari alert domain kedua di .fail(); handler APP untuk cleanup/keputusan domain tetap tersedia. Mode lama mempertahankan pesan HTML dan notifikasi HTTP umum; hanya gunakan HTML dari sumber terpercaya.
- Sinkronkan file Publish yang berubah ketika paket diperbarui sesuai [COMMAND](../../COMMAND.md#memperbarui-app-yang-menggunakan-core); Composer sendiri tidak mengganti aset APP.

## Dropdown

[Dropdown](../Config/Dropdown.php) adalah registry resource (items default kosong). APP dapat mendefinisikan resource dengan model, value (default id), label (default nama), where, orderBy, limit dan callback. [DropdownLibrari](../Libraries/DropdownLibrari.php) memuat model dari registry; query biasa memproyeksikan value/label dan mengembalikan daftar {id,nama}, callback model yang sah bertanggung jawab atas output. Resource tidak dikenal ditolak. Endpoint DropdownTrait::getList pada v2 membutuhkan akses modul dropdown dan dropdown.<resource> Lihat serta sesi layak; v1 menggunakan filter route yang didaftarkan APP. Policy resource dan data callback tidak otomatis berasal dari nama menu.

## Layout, helper dan aset

Gunakan [arsitektur](../../ARSITEKTUR.md) untuk namespace view, helper, URL dan BaseController. Filter HtmlMinify memproses respons HTML nonkosong saat lingkungan bukan development; script, style, pre dan textarea dipertahankan dari proses minifikasi. Filter bukan sanitasi HTML. Konfigurasi Filters hasil publish harus ditinjau APP; jangan menggunakan minifikasi atau cache untuk menggantikan kontrol keamanan.
