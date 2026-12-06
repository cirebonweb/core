# Modul Log — audit pengguna dan profil

Kontrak reusable CORE untuk audit perubahan administrasi pengguna dan profil. Konsolidasi DOC-02 tahap awal, 7 Desember 2026, berdasarkan keputusan pemilik dan acceptance terbatas pada [baseline CORE e372339](https://github.com/cirebonweb/core/tree/e372339f2e0378dca0ed24fe2a405cfcd8dc4b83). Bukan pernyataan rilis, aktivasi default atau Deploy. Legacy dan opt-out dipertahankan; kandidat yang diterima memakai v2, epoch off. Dokumen kerja dan bukti lama tetap tersedia selama rekonsiliasi. Hak akses umum: [modul-hak-akses](modul-hak-akses.md); lifecycle dan writer profil: [modul-profil](modul-profil.md); instalasi existing/publish: [publish-hak-akses](publish-hak-akses.md).

## 1. Tujuan dan pembagian data

CORE-20261205-03 (5 Desember 2026) menggantikan rancangan `user_log` tunggal CORE-20261205-02. `log_user` untuk administrasi akun (target akhir pembuatan, status, group, permission); `log_profil` untuk perubahan identitas/kredensial dan informasi profil (target akhir, bukan seluruh writer tersedia). Jangan duplikasi event ke dua tabel. `auth_logins` native Shield tetap riwayat login, Log Email terpisah. Audit bisnis, scope data dan keputusan group produksi tanggung jawab APP; log bukan sumber grant aktif atau bukti otorisasi transaksi bisnis. Tidak mencatat setiap request, tidak menyediakan ekspor/edit/hapus atau auto-purge; retensi dan kapasitas production perlu evaluasi.

## 2. Schema dan integritas

Definisi aktif fresh development: [BuatLogUser](../Database/Migrations/2026-12-02-032800_BuatLogUser.php) dan [BuatLogProfil](../Database/Migrations/2026-12-02-032801_BuatLogProfil.php). MySQLi/InnoDB, utf8mb4_bin.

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

Index target/waktu `(user_id, created_at, id)` pada kedua tabel; log_user juga `(created_at, id)`. Append-only di aplikasi, tidak ada updated_at/deleted_at maupun FK cascade; migration down menolak penghapusan log. Tidak menjanjikan kebal terhadap DBA/direct SQL. ID stabil, snapshot nama saat event, bukan lookup nama kini atau otorisasi. NULL/unknown bukan Sistem; konvensi Sistem hanya untuk proses yang benar-benar terbukti (ubah_userid NULL, ubah_username 'Sistem'), belum ada writer sistem yang diterima. Jangan backfill snapshot tanpa bukti.

Standar timestamp CORE mengikuti CORE-20261205-03: user_profil created_at/updated_at, auth_sesi dan log_email created_at; timestamp native handler dan schema native Shield tidak diubah. Koreksi pemilik 5 Desember mengganti migration upgrade awal dengan definisi langsung migration pembuat tabel sebelum Deploy; lihat panduan publish. Ledger lama tidak menjalankan ulang definisi, fixture disposable harus diverifikasi, existing dengan data penting memerlukan rencana preservatif. Acceptance revisi akhir hanya fresh development, bukan upgrade in-place. Hasil upgrade historis bukan bukti dukungan revisi akhir.

## 3. Writer yang tercakup

Audit writer opt-in boolean `userAuditEnabled = true` hanya pada v2; invalid fail closed, default false/legacy kompatibel. Reader terpisah dari flag writer. Reuse UserAudit dan transaksi default MySQLi/InnoDB yang sama dengan mutasi; snapshot server, UTC, satu event untuk perubahan sah, no-op tanpa event, rollback bila audit gagal. Validasi model/schema/koneksi, lock dan policy fresh sesuai kontrak masing-masing; writer luar kontrak, APP custom override, CLI/job/Shield native dan perubahan policy paralel bukan cakupan jaminan. Tidak menyimpan password, hash, token, secret, nilai pribadi berlebihan, file atau metadata upload. Jangan membuka writer tertutup untuk mengejar kelengkapan audit.

| Aksi tersedia | Data dan cakupan |
|---|---|
| groups.changed | Delegasi group sah; sebelum/sesudah identifier group v1 |
| permissions.changed | Command grant internal C2A; identifier permission langsung v1 |
| grants.changed | Command grant internal C2A; group dan permission langsung v1 |
| profile.info.changed | CORE-20261206-01 / CORE-0002; sendiri, label Perusahaan, WhatsApp, ID Telegram, Alamat yang berubah, tanpa nilai |
| profile.photo.changed | CORE-20261206-02 / CORE-0003; sendiri, label tetap Ganti foto profil, tanpa file/path/hash/metadata |

Payload grant v1 hanya objek dengan lists yang sesuai aksi: groups, permissions, atau keduanya; setiap list maksimum 64 identifier unik, panjang masing-masing maksimum 64, pola `[a-z0-9_-]+(?:\.[a-z0-9_-]+)*`. Writer memeriksa registry saat mutasi, mengurutkan list; ukuran JSON maksimum 4096/8192 byte untuk satu/dua dimensi. Internal C2A bukan endpoint/editor; review dan policy APP tetap wajib. Writer Info/Foto pada audited v2 epoch off memakai gate terpisah, profil Kelola, aktor sendiri, lock user lalu profil; lihat kontrak profil dan bukti. Foto DB/filesystem tidak atomik; jangan menyamakan rollback DB dengan jaminan file.

Writer pembuatan/status/lifecycle, perubahan Akun/kredensial/recovery, editor grant dan admin lintas profil baru belum dibuka pada kandidat audited. Kebutuhan username lama→baru untuk perubahan username sah dan reset hanya setelah perubahan sukses tetap untuk paket tersendiri. Jangan menyatakan audit seluruh histori lengkap.

## 4. Reader — kontrak yang diterima

CORE-20261206-01 menyetujui kontrak baca; CORE-20261207-01 mengizinkan implementasi CORE-0004; C002 diterima teknis terbatas pada 7 Desember. Opt-in v2 epoch off, independen dari flag writer. Route GET, HTML default atau JSON melalui Accept: application/json. APP harus mendaftarkan `auditHistory($routes)` pada route v2; pertahankan auto-routing nonaktif.

- Log → Riwayat Pengguna (`vendor/log-user`): modul `vendor.log-user` Lihat + Shield `users.audit.read` + sesi layak + scope APP eksplisit. APP mendaftarkan modul, permission dan closure `userHistoryScope` menerima aktor Shield yang layak; hasil 'all' eksplisit atau list nonkosong maksimum 1000 ID valid, normalisasi unik/urut. Absen, kosong, invalid, exception menolak. Callback tanpa efek samping, per request/menu. Global/globalExcept tetap berlaku; akses User List/profil/Log Email bukan hak audit. Tidak ada mapping produksi bawaan.
- Profil → Riwayat Profil (`profil/riwayat`): `ownProfileHistory = true`, sesi layak, profil Lihat tanpa permission tambahan, target dari aktor server. `profil.lintas` tidak membuka histori lain. Link view hanya profil sendiri dan gate `AuditHistory::targets('profile')`; override perlu sinkronisasi manual.
- Repository internal `UserLogRepository` bukan mekanisme otorisasi. Scope SQL sebelum limit; filter target numerik (khusus user), aksi dan tanggal; tidak memberi saran nama/count di luar scope. Target luar scope menghasilkan kosong; parameter target pada profil ditolak. Keyset 25 baris urutan created_at/id DESC; cursor HMAC per sesi terikat jenis, filter, scope, reotorisasi tiap request; cursor bukan izin. Tanggal kalender APP inklusif-eksklusif dikonversi UTC; waktu catatan ditampilkan UTC.
- Proyeksi whitelist HTML/JSON sama: snapshot nama/ID target, nama pelaku, label aksi, UTC dan ringkasan aman. Info hanya label canonical writer yang valid sepenuhnya, Foto label tetap. Tiga aksi grant v1 hanya delta identifier ditambah/dicabut dari bentuk payload tepat dan tervalidasi, termasuk identifier historis yang sudah tidak terdaftar; cek versi, ukuran, tipe, bentuk, karakter, duplikasi dan perubahan tiap dimensi. Unknown/invalid fallback generik, tidak menampilkan payload/keterangan mentah atau nilai pribadi. Escape HTML, respons reader private/no-store, empty 200 vs query failure 500 generik. Tidak ada mutasi log.

## 5. Bukti acceptance dan batas

Rujukan tetap ke laporan teknis asli (expected/actual, versi, fixture, SHA runtime/harness, kendala); bukan salinan laporan. Runtime berasal dari Cline, GPT mengaudit bukti.

| Paket | Bukti kanonik |
|---|---|
| Fondasi DB, fresh development, 5 Desember | [CORE-20261205-03 dan evaluasi fondasi](https://github.com/cirebonweb/core/blob/e372339f2e0378dca0ed24fe2a405cfcd8dc4b83/src/Dokumen/kerja-hak-akses.md#evaluasi-fondasi-database-core-20261205-03--gpt-chat-5-desember-2026): 10 schema/model, 33 HTTP User List, 9 HTTP DB; revisi akhir tidak menguji upgrade in-place |
| C2A/C3 | [Penerimaan C2A internal](https://github.com/cirebonweb/core/blob/e372339f2e0378dca0ed24fe2a405cfcd8dc4b83/src/Dokumen/kerja-hak-akses.md#penerimaan-c2a-internal-dan-arahan-c3-user-list--gpt-chat-5-desember-2026) dan [C3](https://github.com/cirebonweb/core/blob/e372339f2e0378dca0ed24fe2a405cfcd8dc4b83/src/Dokumen/kerja-hak-akses.md#penerimaan-c3-user-list-dan-arahan-user-log--gpt-chat-5-desember-2026); service internal dan UI group terbatas |
| Info CORE-0002 | [Evaluasi C002](https://github.com/cirebonweb/core/blob/e372339f2e0378dca0ed24fe2a405cfcd8dc4b83/src/Dokumen/kerja-hak-akses.md#evaluasi-core-0002-c002--gpt-core-6-desember-2026); persistensi, rollback, no-op, gate |
| Foto CORE-0003 | [Evaluasi C002](https://github.com/cirebonweb/core/blob/e372339f2e0378dca0ed24fe2a405cfcd8dc4b83/src/Dokumen/kerja-hak-akses.md#evaluasi-core-0003-c002--gpt-core); 88 sebelumnya + 11 JPEG |
| Reader CORE-0004 | [C001 bukti awal](https://github.com/cirebonweb/core/blob/f985fcc50a186225f4a084aa9088d1a1c9b3eef1/src/Dokumen/kerja-hak-akses.md#bukti-implementasi--riwayat-pengguna-dan-riwayat-profil), [C002 acceptance](https://github.com/cirebonweb/core/blob/e372339f2e0378dca0ed24fe2a405cfcd8dc4b83/src/Dokumen/kerja-hak-akses.md#evaluasi-core-0004-c002--gpt-core); 102 audited (75 regresi + 27 tambahan), 18 kontrol; checksum tetap |

Reader: PHP 8.2.12, CI4 4.7.6, Shield 1.5.0, Settings 2.4.0, MariaDB 10.4.32 loopback; fixture fresh/disposable. EXPLAIN awal sekitar 20 ribu log_user, 10 ribu log_profil, 100 target: all memakai log_user_time estimasi 26, subset tiga target log_user_time 804, target tunggal tanggal/keyset log_user_target_time 201, profil log_profil_target_time 102. Estimasi bukan latensi atau kapasitas production. Distribusi timpang, subset jarang dan filter aksi dapat meningkatkan scan; scope >1000 perlu evaluasi set-based terpisah, bukan filter PHP. Tidak ada indeks baru. Hosting, beban production, driver lain dan override APP lain belum diuji; tidak semua payload historis dapat diringkas. DEP-20261205-01: versi stabil terbaru saat paket relevan, hasil historis hanya pada versi yang diuji. HA-05, epoch B2(a) ditunda/off dan B2(b) tertutup, AUD-01 dan COORD-01/03/04 tetap terbuka. Tidak ada izin release, integrasi atau rollout.

## 6. Pemetaan asal dan status konsolidasi

Sumber keputusan/riwayat lengkap: [dokumen kerja pada baseline acceptance](https://github.com/cirebonweb/core/blob/e372339f2e0378dca0ed24fe2a405cfcd8dc4b83/src/Dokumen/kerja-hak-akses.md). Bagian pemisahan log/schema (CORE-20261205-03 dan koreksi migration langsung) dipetakan ke §1–2; writer C1/C2A dan CORE-0002/0003 ke §3; kontrak CORE-20261206-01, CORE-20261207-01 dan koreksi C002 ke §4; laporan serta batas ke §5. Kebutuhan 15–20 di tambahan-kebutuhan-hak-akses.md terkait audit tetap terlacak, namun ketentuan bisnis Portal dan pertanyaan grant/lifecycle terbuka tidak diselesaikan oleh konsolidasi ini. Pemetaan hak akses, profil, sesi, publish dan audit semua tautan masuk masih harus dilengkapi. Tidak menghapus dokumen sumber atau registry task; tidak mengubah kontrak keamanan maupun runtime.
