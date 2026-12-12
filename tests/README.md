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

## Cakupan Vendor Test

- `tests/unit/`: resolver hak akses, payload audit, validasi identifier fence dan regresi transport email tanpa jaringan.
- `tests/integration/`: kontrak helper, menu, otorisasi dan layanan terkait dengan Shield/Settings.

Pilih file atau direktori yang relevan untuk pengujian terfokus. Contoh: tambahkan `tests/unit/EmailLibrariTest.php` sebagai target PHPUnit sebagai pengganti direktori `tests`. Pengujian HTTP, browser, SMTP lokal, publish dan database engine dilakukan pada APP pengujian terpisah; bukan bagian Vendor Test.

## Vendor Test JavaScript

Node.js 18+ tanpa dependency tambahan:

```bash
node --check src/Publish/Public/vendor/js/helper_form.min.js
node --test tests/js/form.test.cjs
```

Harness memuat file helper dan memakai mock DOM, jQuery/jqXHR, SweetAlert dan loading; menguji kontrak API dan jalur error, bukan perilaku plugin browser, HTTP atau CSRF queue aktual. Uji browser terarah pada APP Laboratory untuk integrasi aset, validasi, Select2, error dan CSRF.
