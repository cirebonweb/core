# Harness HA-01

Dari root CORE, gunakan APP CI4 **baru** di luar checkout, tanpa `.env` atau
koneksi eksternal. PHPUnit memakai PHP CLI dengan ekstensi `sqlite3`, bukan
hanya `pdo_sqlite`. Contoh PowerShell (pilih direktori sementara yang belum ada):

```powershell
$env:CRB_TEST_APP = Join-Path $env:TEMP 'core-ha01-fixture'
composer create-project codeigniter4/appstarter $env:CRB_TEST_APP 4.7.6 --no-install
composer --working-dir=$env:CRB_TEST_APP require codeigniter4/framework:4.7.6 codeigniter4/shield:1.5.0 codeigniter4/settings:2.4.0
composer --working-dir=$env:CRB_TEST_APP require --dev phpunit/phpunit:10.5.67
php -d extension=sqlite3 "$env:CRB_TEST_APP/vendor/bin/phpunit" --do-not-cache-result --bootstrap tests/bootstrap.php tests
```

Untuk set minimum Shield/Settings, buat APP sementara lain dengan langkah
yang sama dan pin Shield `1.4.0` serta Settings `2.2.0`. Bila `sqlite3` sudah
aktif di `php.ini`, hilangkan `-d extension=sqlite3`.

Untuk membandingkan legacy tanpa mengubah vendor, pilih worktree terpisah:

```powershell
$env:CRB_TEST_CORE = Join-Path $env:TEMP 'core-ha01-baseline'
git worktree add --detach $env:CRB_TEST_CORE 1.0.6
php -d extension=sqlite3 "$env:CRB_TEST_APP/vendor/bin/phpunit" --do-not-cache-result --bootstrap tests/bootstrap.php --filter Legacy tests/integration
Remove-Item Env:CRB_TEST_CORE
php -d extension=sqlite3 "$env:CRB_TEST_APP/vendor/bin/phpunit" --do-not-cache-result --bootstrap tests/bootstrap.php --filter Legacy tests/integration
```

Bootstrap memuat class dan helper CORE langsung dari source. Tes integrasi
menggunakan migrasi Shield/Settings dalam SQLite `:memory:`, fixture config
dan sesi CI4 yang disimulasikan, serta entity, authenticator dan model Shield
nyata. Tidak melakukan request HTTP, publish, atau memuat event CORE.