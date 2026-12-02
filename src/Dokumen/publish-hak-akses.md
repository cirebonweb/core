# Migrasi template hak akses CORE

Template baru tetap legacy. Untuk APP existing gunakan `php spark
cirebonweb:publish --config --views --dry-run` dan gabungkan perubahan manual;
jangan gunakan `--force` pada konfigurasi APP. Matikan auto-route dan pagecache
untuk route privat; jangan cache respons login atau session lewat proxy. CSRF
global harus tetap aktif. Pastikan token AJAX konsisten dengan konfigurasi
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