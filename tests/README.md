# Menjalankan pengujian CORE

Dari root CORE, gunakan APP CI4 **baru** di luar checkout, tanpa `.env` atau
koneksi eksternal. PHPUnit memakai PHP CLI dengan ekstensi `sqlite3`, bukan
hanya `pdo_sqlite`. Contoh PowerShell (pilih direktori sementara yang belum ada):

```powershell
$env:CRB_TEST_APP = Join-Path $env:TEMP 'core-test-fixture'
composer create-project codeigniter4/appstarter $env:CRB_TEST_APP 4.7.7 --no-install
composer --working-dir=$env:CRB_TEST_APP require codeigniter4/framework:4.7.7 codeigniter4/shield:1.5.0 codeigniter4/settings:2.4.0
composer --working-dir=$env:CRB_TEST_APP require --dev phpunit/phpunit:10.5.67
php -d extension=sqlite3 "$env:CRB_TEST_APP/vendor/bin/phpunit" --do-not-cache-result --bootstrap tests/bootstrap.php tests
```

Untuk set minimum Shield/Settings, buat APP sementara lain dengan langkah
yang sama dan pin Shield `1.4.0` serta Settings `2.2.0`. Bila `sqlite3` sudah
aktif di `php.ini`, hilangkan `-d extension=sqlite3`.



Bootstrap memuat class dan helper CORE langsung dari source. Tes integrasi
menggunakan migrasi Shield/Settings dalam SQLite `:memory:`, fixture config
dan sesi CI4 yang disimulasikan, serta entity, authenticator dan model Shield
nyata. Tidak melakukan request HTTP, publish, atau memuat event CORE.

## Magic Link dan SMTP development

Jalankan regresi transport tanpa jaringan dengan bootstrap PHPUnit di atas,
tetapi pilih `tests/unit/EmailLibrariTest.php` alih-alih seluruh direktori `tests`.

Untuk smoke HTTP terpisah, gunakan hanya APP demo development di
`127.0.0.1:8081`, skema lokal `cirebonweb_app`, dan PaperCut yang sudah berjalan
pada `127.0.0.1:25`. Magic Link harus sudah **Buka**; Registrasi tidak disentuh.
Gunakan akses DB lokal yang sah untuk pembersihan akun uji (default: CLI MySQL
XAMPP dan user `root`). Dari root CORE:

```powershell
& .\tests\smoke\auth\MagicLinkDevelopment.ps1
```

Smoke membuat akun sekali pakai `@example.invalid`, memeriksa halaman sukses
dan token sekali pakai, lalu membersihkan baris uji di DB demo. Tidak mengubah
setelan atau layanan SMTP. Pesan uji tetap ada di inbox PaperCut lokal; hapus
bila tidak dibutuhkan. Skrip tidak mencetak token maupun password.
