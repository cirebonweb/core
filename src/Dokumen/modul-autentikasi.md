# Modul Autentikasi dan Email

CORE menggunakan autentikasi native CodeIgniter Shield, tampilan dalam namespace Cirebonweb, dan Settings untuk pengaturan situs. APP menentukan kebijakan registrasi, group, permission, koneksi, cookie dan konfigurasi lingkungan. Lihat [hak akses](modul-hak-akses.md), [profil dan sesi](modul-profil.md), serta [konfigurasi setelah publish](../../COMMAND.md#konfigurasi-setelah-publish).

## Kebijakan autentikasi

Sumber utama: [Auth.php](../Publish/Config/Auth.php), [Routes.php](../Publish/Config/Routes.php), [AuthAvailability](../Libraries/AuthAvailability.php).

| Fasilitas | Bawaan template | Syarat efektif |
|---|---|---|
| Login akun | Authenticator session Shield | Akun sah, validasi Shield, filter dan sesi APP |
| Registrasi | Auth.allowRegistration = false | Config Auth dan Settings Auth mengizinkan, switch App.authRegistration bernilai string 'true', default group biasa yang memenuhi guard |
| Login Tanpa Sandi (Magic Link) | Auth.allowMagicLinkLogins = true; masa berlaku default HOUR | Config Auth dan Settings Auth mengizinkan, switch App.authMagicLink bernilai string 'true' |
| Remember-me | Auth.sessionConfig.allowRemembering = false | Kebijakan Shield efektif; storage dan revokasi mengikuti modul sesi |

SettingsSeeder mengisi switch registrasi dan Magic Link dengan string 'false'. Pengaturan Umum hanya menyediakan switch yang diizinkan oleh AuthAvailability::permitted(); switch situs hanya mempersempit izin kebijakan Auth, bukan menaikkan izin. AuthAvailability::open() memeriksa keduanya. Registrasi juga memeriksa default group yang terdaftar, tanpa permission Shield, bukan group protected/administratif atau delegator, dan bukan group Kelola global atau vendor eksplisit yang ditolak guard. APP wajib memastikan default group tidak memperoleh hak domain sensitif yang tidak diperiksa guard.

Daftarkan autentikasi sekali menggunakan:

```php
\Cirebonweb\Libraries\AuthAvailability::routes($routes, $crb);
```

Tidak perlu mendaftarkan ulang route Shield atau Magic Link secara manual. Auto-routing nonaktif. Jika writer di luar cakupan audit tidak diizinkan, gate hanya mendaftarkan login dan logout. Fasilitas auth tidak dapat dibuka dengan mengganti switch situs saja.

## Login Tanpa Sandi

[MagicLink](../Controllers/Auth/MagicLink.php) memperluas controller Shield. Form, pengiriman dan verifikasi memeriksa AuthAvailability::open('authMagicLink'). Pengiriman menggunakan validasi email Shield, lookup akun, penggantian identity Magic Link lama, token acak, expiry dari setting Auth.magicLinkLifetime, view email Shield yang dipetakan CORE dan EmailLibrari. Verifikasi memakai perilaku Shield. Setelah pengiriman berhasil, halaman konfirmasi menampilkan petunjuk dan durasi serta tautan kembali ke login. Jika pengiriman gagal, pengguna kembali ke form dengan pesan kesalahan; tidak mengklaim email terkirim. Jangan menampilkan token atau kredensial dalam log/test/report. Gunakan email sintetis pada pengujian.

## Pengiriman email

[EmailLibrari](../Libraries/EmailLibrari.php) menyediakan kirimEmail(), emailStandar() dan emailInvoice(). Pesan HTML, UTF-8, subjek dengan prefix nama situs, lampiran opsional, hasil boolean dari transport. LogEmailModel menyimpan metadata/status pengiriman di log_email; kegagalan log tidak membuktikan kegagalan pengiriman.

- Khusus ENVIRONMENT === 'development': SMTP 127.0.0.1 port 25, tanpa username/password/TLS, instance Email non-shared. Tidak membaca atau mendekripsi password SMTP tersimpan untuk transport ini. Nama/alamat pengirim dan nama situs tetap mengikuti Settings. Siapkan penangkap SMTP lokal; jangan gunakan relay yang meneruskan pesan sungguhan.
- Lingkungan selain development, termasuk testing: transport mengikuti Settings App.smtpProtocol, smtpHost, smtpPort, smtpCrypto, smtpUser dan smtpPass. Jika SMTP berusername, password harus berupa ciphertext valid yang di-base64, didekripsi dengan encrypter APP. Ciphertext invalid atau gagal dekripsi menolak pengiriman; tidak fallback ke plaintext. Simpan melalui Pengaturan Umum dan lindungi kunci enkripsi. Nilai contoh SettingsSeeder bukan kredensial siap pakai.
- Status gagal dicatat dengan pesan generik; objek email dibersihkan setelah percobaan. Transport menerima pesan bukan jaminan pesan sampai ke inbox. Pengiriman melalui library ini tidak membuktikan semua custom mailer APP atau action Shield menggunakan transport yang sama.

## Sesi, CSRF dan batas fitur

Sesi dan revokasi mengikuti [modul profil](modul-profil.md#sesi-perangkat). Aktor pada modul akses diperiksa oleh crb_access_actor(). Template memakai CSRF global dengan filter AjaxCsrf yang memperluas verifikasi native. Gunakan Security.csrfProtection = 'session'. Header X-Cirebonweb-CSRF-Refresh hanya diterbitkan pada kondisi request AJAX mutatif same-origin yang lolos verifikasi native dan memenuhi gate response/session; jangan mengandalkan header itu pada redirect, CORS atau response yang tidak memenuhi syarat. Pertahankan token klien sesuai mekanisme filter, bukan menonaktifkan CSRF.

Auth epoch tidak tersedia: crb.authEpoch harus 'off' (default); mode 'on' atau nilai invalid ditolak. Jangan menambahkan migration, authenticator atau route untuk mengaktifkannya. Audit yang tersedia bukan audit lengkap login, registrasi atau lifecycle akun; lihat [modul Log](modul-log.md).
