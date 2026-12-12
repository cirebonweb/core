# Modul Log — audit pengguna dan profil

Audit perubahan administrasi pengguna dan profil. Lihat [hak akses](modul-hak-akses.md), [profil](modul-profil.md), dan [konfigurasi](publish-hak-akses.md).

## 1. Tujuan dan pembagian data

`log_user` mencatat perubahan group dan permission yang didukung; `log_profil` mencatat perubahan informasi dan foto profil. Riwayat login tetap di `auth_logins` Shield; Log Email terpisah. Log bukan sumber grant aktif dan tidak menyediakan mutasi atau ekspor dari halaman riwayat.

## 2. Schema dan integritas

Definisi tabel: [BuatLogUser](../Database/Migrations/2026-12-02-032800_BuatLogUser.php) dan [BuatLogProfil](../Database/Migrations/2026-12-02-032801_BuatLogProfil.php). MySQLi/InnoDB, utf8mb4_bin.

| Kolom | log_user | log_profil |
|---|---|---|
| id | BIGINT UNSIGNED AI PK | Sama |
| user_id | INT UNSIGNED NOT NULL | Sama |
| username | VARCHAR(30) NULL | Sama |
| aksi | VARCHAR(48) NOT NULL | Sama |
| keterangan | VARCHAR(500) NULL | VARCHAR(500) NOT NULL |
| sebelum, sesudah | JSON NULL masing-masing | — |
| versi | SMALLINT UNSIGNED NOT NULL | — |
| ubah_userid | INT UNSIGNED NULL | Sama |
| ubah_username | VARCHAR(30) NULL | Sama |
| created_at | DATETIME(6) NOT NULL UTC | Sama |

Index target/waktu `(user_id, created_at, id)` pada kedua tabel; log_user juga `(created_at, id)`. Append-only di aplikasi, tidak ada updated_at/deleted_at maupun FK cascade; migration down menolak penghapusan log. Tidak menjanjikan kebal terhadap DBA/direct SQL. ID stabil, snapshot nama saat event, bukan lookup nama kini atau otorisasi. NULL/unknown bukan Sistem; konvensi Sistem hanya untuk proses yang benar-benar terbukti (ubah_userid NULL, ubah_username 'Sistem'), jangan menebak pelaku sistem. Jangan backfill snapshot tanpa bukti.

Kolom waktu CORE memakai `created_at` dan, untuk profil, `updated_at`. Kolom `timestamp` handler sesi CI4 tetap digunakan.

## 3. Writer yang tercakup

Audit writer opt-in boolean `userAuditEnabled = true` hanya pada v2; invalid fail closed, default false/legacy kompatibel. Reader terpisah dari flag writer. Reuse UserAudit dan transaksi default MySQLi/InnoDB yang sama dengan mutasi; snapshot server, UTC, satu event untuk perubahan sah, no-op tanpa event, rollback bila audit gagal. Validasi model/schema/koneksi, lock dan policy fresh sesuai kontrak masing-masing; writer luar kontrak, APP custom override, CLI/job/Shield native dan perubahan policy paralel bukan cakupan jaminan. Tidak menyimpan password, hash, token, secret, nilai pribadi berlebihan, file atau metadata upload. Jangan membuka writer tertutup untuk mengejar kelengkapan audit.

| Aksi tersedia | Data dan cakupan |
|---|---|
| groups.changed | Delegasi group sah; sebelum/sesudah identifier group v1 |
| permissions.changed | layanan grant internal; identifier permission langsung v1 |
| grants.changed | layanan grant internal; group dan permission langsung v1 |
| profile.info.changed |  sendiri, label Perusahaan, WhatsApp, ID Telegram, Alamat yang berubah, tanpa nilai |
| profile.photo.changed |  sendiri, label tetap Ganti foto profil, tanpa file/path/hash/metadata |

Payload grant v1 hanya objek dengan lists yang sesuai aksi: groups, permissions, atau keduanya; setiap list maksimum 64 identifier unik, panjang masing-masing maksimum 64, pola `[a-z0-9_-]+(?:\.[a-z0-9_-]+)*`. Writer memeriksa registry saat mutasi, mengurutkan list; ukuran JSON maksimum 4096/8192 byte untuk satu/dua dimensi. Layanan grant bukan endpoint/editor; review dan policy APP tetap wajib. Writer Info/Foto pada v2 dengan audit memakai gate terpisah, profil Kelola, aktor sendiri, lock user lalu profil; lihat kontrak profil. Foto DB/filesystem tidak atomik; jangan menyamakan rollback DB dengan jaminan file.

Bagian ini hanya mencakup event pada tabel di atas. Tambah/edit/status akun biasa melalui UserAccountAdministration hanya tersedia saat audit nonaktif; perubahan password, lifecycle akun, registrasi, Magic Link, log sesi dan pengiriman email bukan event audit yang dijamin.

## Membaca riwayat

Reader memerlukan mode v2 dan independen dari flag writer. Daftarkan `auditHistory($routes)`; pertahankan auto-routing nonaktif. Route GET mengembalikan HTML atau JSON melalui `Accept: application/json`.

- Log → Riwayat Pengguna (`vendor/log-user`): modul `vendor.log-user` Lihat + Shield `users.audit.read` + sesi layak + scope APP eksplisit. APP mendaftarkan modul, permission dan closure `userHistoryScope` menerima aktor Shield yang layak; hasil 'all' eksplisit atau list nonkosong maksimum 1000 ID valid, normalisasi unik/urut. Absen, kosong, invalid, exception menolak. Callback tanpa efek samping, per request/menu. Global/globalExcept tetap berlaku; akses User List/profil/Log Email bukan hak audit. Tidak ada mapping produksi bawaan.
- Profil → Riwayat Profil (`profil/riwayat`): `ownProfileHistory = true`, sesi layak, profil Lihat tanpa permission tambahan, target dari aktor server. `profil.lintas` tidak membuka histori lain. Link view hanya profil sendiri dan gate `AuditHistory::targets('profile')`; override perlu sinkronisasi manual.
- Repository internal `UserLogRepository` bukan mekanisme otorisasi. Scope SQL sebelum limit; filter target numerik (khusus user), aksi dan tanggal; tidak memberi saran nama/count di luar scope. Target luar scope menghasilkan kosong; parameter target pada profil ditolak. Keyset 25 baris urutan created_at/id DESC; cursor HMAC per sesi terikat jenis, filter, scope, reotorisasi tiap request; cursor bukan izin. Tanggal kalender APP inklusif-eksklusif dikonversi UTC; waktu catatan ditampilkan UTC.
- Proyeksi whitelist HTML/JSON sama: snapshot nama/ID target, nama pelaku, label aksi, UTC dan ringkasan aman. Info hanya label canonical writer yang valid sepenuhnya, Foto label tetap. Tiga aksi grant v1 hanya delta identifier ditambah/dicabut dari bentuk payload tepat dan tervalidasi, termasuk identifier historis yang sudah tidak terdaftar; cek versi, ukuran, tipe, bentuk, karakter, duplikasi dan perubahan tiap dimensi. Unknown/invalid fallback generik, tidak menampilkan payload/keterangan mentah atau nilai pribadi. Escape HTML, respons reader private/no-store, empty 200 vs query failure 500 generik. Tidak ada mutasi log.
