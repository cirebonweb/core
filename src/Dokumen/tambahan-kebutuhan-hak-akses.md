# Tambahan kebutuhan hak akses CORE — hasil diskusi Portal MA

Tanggal: 2 Desember 2026  
Status: masukan pemilik untuk evaluasi GPT Chat dan GPT Cline CORE; bukan instruksi implementasi langsung, persetujuan kandidat, atau perubahan roadmap.

## Pemetaan konsolidasi — 7 Desember 2026

Sumber kebutuhan historis dipertahankan lengkap. Kontrak terbaru dan acceptance terbatas dipetakan sebagai berikut; tidak mengubah keputusan bisnis APP.

| Kebutuhan | Tujuan master |
|---|---|
| 15 — freshness | [Hak Akses, §11.1](modul-hak-akses.md#111-tingkat-umum-dan-permission); request baru setelah commit, bukan in-flight |
| 16 — audit | [Modul Log](modul-log.md), pembagian schema dan event yang tersedia; CORE-0004 reader diterima terbatas |
| 17 — direct permission tanpa expiry | [Hak Akses, §11.1](modul-hak-akses.md#111-tingkat-umum-dan-permission); troubleshooting sementara HA-04 tetap terpisah |
| 18 — transfer dan riwayat ID | [Hak Akses §11.4](modul-hak-akses.md#114-c2a--command-internal-bukan-endpoint) dan [Modul Log](modul-log.md); review eksplisit, bukan auto-revoke saat kehilangan satu group; efek eligibility APP perlu policy aktivitas |
| 19–20 — identitas tetap/reaktivasi | [Profil dan sesi](modul-profil.md#sesi-normal-dan-lifecycle--batas-kontrak); kontrak lifecycle belum dibuka, bukan izin mutasi akun |
| §3–4, audit dan uji | [Modul Log](modul-log.md#5-bukti-acceptance-dan-batas), [Hak Akses](modul-hak-akses.md#115-bukti-dan-asal-kontrak), [Profil](modul-profil.md#bukti-penerimaan-dan-batas). Rancangan user_log tunggal sudah digantikan CORE-20261205-03; filter pelaku historis bukan fitur reader yang diterima saat ini. |

Pertahankan pertanyaan/keputusan yang bergantung pada policy bisnis atau operasi tertutup. Tidak menutup kebutuhan pengujian lifecycle, kredensial, retensi, override dan grant editor. Perubahan label group bukan event membership. Dokumen ini masih diperlukan sebagai bukti asal, termasuk rujukan historis lintas repo; tidak dihapus sampai review pemetaan/tautan dan izin terpisah.

## 1. Kedudukan dokumen

Dokumen tambahan sementara ini merangkum keputusan dan usulan baru dari persiapan meeting hak akses Portal MA (Pertanyaan 15–20). Dibuat terpisah agar tidak menimpa dokumen kerja kolaborasi CORE.

Referensi utama: [kerja-hak-akses.md](kerja-hak-akses.md), [modul-hak-akses.md](modul-hak-akses.md), [modul-profil.md](modul-profil.md), [Konsep.md](Konsep.md), [daftar-kerja.md](daftar-kerja.md), [log-ai.md](log-ai.md), dan [publish-hak-akses.md](publish-hak-akses.md).

Baseline pembacaan: main CORE `5c7d4789b0134043e108e09f44f4e8510985abd9` (docs(akses): catat hasil dan batas kandidat HA-03). Periksa kembali main dan perubahan lokal sebelum evaluasi. Pada baseline ini laporan HA-03 sudah tersedia; kandidat hanya membuka delegasi group tanpa grant secara terbatas, sedangkan provisioning, status, kredensial lintas akun dan permission individual masih tertutup. Ini bukan persetujuan untuk membuka operasi tersebut.

Kontrak Pertanyaan 01–14 mengenai multi-group aditif, Lihat/Kelola, global/globalExcept, permission Shield, menu/tombol, kebijakan APP dan troubleshooting sudah tercakup dalam dokumen kerja utama; tidak disalin ulang. Keputusan bisnis Portal MA tetap di APP. CORE hanya menyediakan fasilitas reusable dan konfigurasi yang fleksibel, bukan memaksakan matriks bisnis atau bypass.

## 2. Keputusan tambahan pemilik

| Referensi | Keputusan/kebutuhan | Dampak evaluasi CORE |
| --- | --- | --- |
| 15 — A | Perubahan group dan permission individual berlaku pada request berikutnya, tanpa login ulang. | Evaluasi freshness otorisasi pada sesi aktif, termasuk beberapa perangkat. |
| 16 — B | Riwayat perubahan group dan permission individual wajib tersedia pada Portal MA; evaluasi sebagai fasilitas reusable CORE. | Pemberian, perubahan, pencabutan dan pelaksana harus dapat ditelusuri. |
| 17 — A | Permission individual tidak membutuhkan masa kedaluwarsa; berlaku sampai dicabut, dengan efektivitas tetap mengikuti syarat akses. | Gunakan Shield; tidak perlu mesin expiry permission. Troubleshooting tetap sementara sesuai kontrak HA-04. |
| 18 — Custom | Perpindahan jabatan mengubah wewenang efektif sesuai konfigurasi; riwayat aktivitas lama tetap sah dan terkait ID User. | Pisahkan grant tersimpan, hak efektif, dan bukti historis. Permission individual tidak boleh mengabaikan prasyarat modul/aktivitas. |
| 19 — Custom | Satu orang satu akun dan ID User tetap; tidak ada serah terima akun. Perubahan nama untuk orang yang sama tidak mengubah ID. Karyawan keluar dinonaktifkan, pengganti mendapat ID baru. Tidak ada fitur penghapusan akun pada kebijakan Portal MA. | Pertahankan referensi historis, blokir akses akun nonaktif; jangan menambahkan fitur hapus atau daur ulang akun untuk kebutuhan Portal MA. |
| 20 — B | Karyawan kembali bekerja menggunakan ID sebelumnya dengan peninjauan group dan permission sesuai jabatan baru. | Evaluasi reaktivasi aman, tanpa otomatis memulihkan wewenang yang tidak relevan. |

Keputusan di atas adalah kebutuhan Portal MA untuk diterjemahkan menjadi fasilitas CORE yang dapat digunakan APP sesuai policy. Tidak mengubah kontrak aplikasi lain secara diam-diam.

### 2.1. Hal yang masih perlu diputuskan

Pertanyaan 18–19 belum menetapkan apakah grant individual yang tidak lagi memenuhi syarat group dicabut dari penyimpanan atau tetap tersimpan tetapi tidak efektif; juga belum menetapkan apakah grant lama boleh aktif kembali jika pengguna kembali ke group asal. Riwayat tetap dipertahankan dalam kedua alternatif.

Karena permission khusus dapat melengkapi hak Lihat (keputusan 05), kehilangan Kelola saja tidak selalu cukup untuk menonaktifkan permission. Contoh generik: user berpindah dari group pengelola modul A ke group yang hanya dapat membaca modul A; jika aktivitas khusus memang mensyaratkan Kelola, aktivitas ditolak, tetapi untuk aktivitas yang mensyaratkan Lihat + permission perlu aturan kelayakan tambahan jika APP menghendakinya.

GPT Chat CORE perlu mengevaluasi apakah kombinasi level akses, Shield dan prasyarat aktivitas APP sudah memadai atau perlu fasilitas eligibility group yang reusable. Jangan mengasumsikan eligibility tambahan adalah fitur native Shield atau keputusan final. Usulan konfigurasi eligibility dan pencabutan otomatis dari diskusi sebelumnya belum disetujui. Jangan mengaktifkan ulang grant lama secara tidak sengaja pada reaktivasi akun; ajukan kontrak eksplisit untuk ditinjau pemilik. Jangan membuat mesin permission paralel.

## 3. Usulan pemilik: riwayat administrasi pengguna (user_log)

Pemilik mengusulkan tabel `user_log` untuk mengetahui perubahan identitas dan wewenang pengguna dari waktu ke waktu. Tujuannya menyatukan kebutuhan audit hak akses (16) dengan riwayat administrasi identitas (19–20). Nama tabel dan rancangan penyimpanan belum final.

Evaluasi dulu fasilitas log, migration, model, profil, User List, identitas Shield, group/permission Shield serta hook yang sudah tersedia. Riwayat login, log email dan audit perubahan data pengguna memiliki tujuan berbeda; gunakan kembali fasilitas yang sesuai tanpa mencampur jenis data atau membuat duplikasi. Tabel users dan tabel Shield tetap sumber keadaan akun/grant aktif; log hanya bukti perubahan, bukan sumber otorisasi.

### 3.1. Cakupan yang diusulkan

- Pembuatan akun sebagai baseline riwayat (usulan pendukung).
- Perubahan nama, email, group, permission individual, penonaktifan dan pengaktifan kembali.
- Identitas pengguna terdampak, pelaksana, waktu, jenis perubahan, nilai sebelum/sesudah yang relevan. Untuk proses otomatis gunakan identitas pelaksana yang dapat dibedakan dari user manusia.
- Group dan permission dicatat dengan identifier yang stabil; perubahan label group dari source APP tidak otomatis menjadi peristiwa perubahan membership.
- Riwayat per pengguna pada profil dan opsi halaman User Log untuk seluruh pengguna dengan filter waktu, pengguna, jenis aktivitas dan pelaksana. Sumber data sama; kebutuhan tampilan/menu merupakan usulan untuk dievaluasi, bukan fitur yang sudah disetujui untuk langsung dibuka.
- Contoh konseptual: ID 25 semula bernama A, group X, memperoleh permission khusus; kemudian akun dinonaktifkan, diaktifkan kembali untuk group Y dan nama panggilannya berubah. Transaksi lama tetap merujuk ID 25. Riwayat dapat menunjukkan nama dan group pada periode sebelumnya bila data log lengkap. Orang lain tidak boleh memakai ID 25. Perubahan nama bukan perpindahan identitas.

Tidak menyalin data transaksi bisnis ke user_log. Audit penggunaan permission dalam transaksi bisnis tetap tanggung jawab APP; riwayat administrasi tidak menggantikan log transaksi atau membuktikan sendiri bahwa suatu aksi bisnis telah diotorisasi pada masa lalu.

### 3.2. Kriteria teknis yang direkomendasikan untuk evaluasi

- Perubahan akun/identity/membership/permission dan audit event konsisten secara atomik pada transaksi database yang sama; buktikan rollback bila pencatatan atau mutasi gagal. Jika ada jalur yang tidak bisa atomik, laporkan batas dan usulkan mitigasi sebelum mengklaim audit lengkap.
- Append-only melalui aplikasi; tidak menyediakan CRUD edit/hapus log biasa. Batasi writer, pembaca dan ekspor berdasarkan policy APP. Pertimbangkan kebijakan retensi, indexing, backup, recovery dan pertumbuhan data; jangan menjanjikan log kebal terhadap administrator database.
- Gunakan daftar field yang diizinkan. Jangan mencatat password, hash password, token, remember token, secret identity atau kredensial. Email lama merupakan data sensitif; batasi tampilannya. Jangan memasukkan data/kredensial nyata ke fixture, dokumentasi atau Git.
- Audit seluruh jalur mutasi yang didukung (CORE, hook APP, profil sendiri/lintas akun, CLI atau proses otomatis bila relevan); dokumentasikan jalur yang belum tercakup. Jangan merekayasa riwayat periode sebelum logging tersedia. Data historis lama hanya dapat ditampilkan sejauh bukti yang tersedia.
- Evaluasi index ID pengguna dan waktu, pagination/filter, serta schema yang tidak merusak relasi historis. Tidak perlu menentukan migration final di dokumen masukan ini.
- Riwayat perubahan bukan log setiap request akses. Bedakan audit sukses perubahan dari log diagnostik atau percobaan yang ditolak.

## 4. Tambahan kriteria uji

Pertimbangkan sebagai perluasan kriteria HA-03 atau paket lanjutan yang disetujui, bukan mengganti instruksi HA-03 yang sedang berjalan.

| Skenario | Hasil yang diharapkan |
| --- | --- |
| Dua sesi aktif user; group atau permission dicabut oleh aktor sah | Request baru setelah commit perubahan memakai grant terbaru; tidak perlu logout manual. Uji backend dan muat ulang menu/tombol; mutasi yang ditolak tidak mengubah data. |
| Group ditambah pada akun login | Request berikutnya memakai wewenang baru sesuai policy. |
| Akun dinonaktifkan dengan sesi/cookie lama | Akses terproteksi ditolak. Uji remember/revokasi bila fasilitas diaktifkan; jangan memulihkan sesi lama melalui reaktivasi. |
| Akun lama diaktifkan kembali setelah review | ID tetap; group dan permission sesuai keputusan baru, bukan pemulihan grant tanpa pemeriksaan. |
| Multi-group dan permission khusus | Hilangnya satu group tidak membatalkan grant sah dari group lain; prasyarat aktivitas tetap diperiksa; permission tidak membuka modul tanpa Lihat. Skenario grant kembali ke group asal menunggu kontrak eksplisit. |
| Perubahan nama/email/group/permission/status yang sah | Perubahan dan audit event tepat, actor/target/waktu/before-after dapat ditelusuri; tidak ada secret pada log atau respons. |
| Mutasi ditolak, gagal, atau logging gagal | Tidak ada perubahan parsial atau audit sukses palsu; verifikasi state aktual dan rollback. |
| Pembaca riwayat tanpa otorisasi | Akses langsung/JSON/ekspor ditolak, tanpa kebocoran informasi. |
| Perubahan profil dan jabatan, termasuk akun nonaktif | Referensi transaksi historis pada ID tetap; riwayat perubahan dapat dilihat oleh pihak berwenang. |

Kriteria freshness mengacu pada request yang dimulai setelah commit perubahan, bukan jaminan bahwa request yang sedang berjalan dibatalkan. Evaluasi kebutuhan mitigasi race condition untuk aksi sensitif.

## 5. Tindak lanjut kolaborasi CORE

1. GPT Chat CORE membaca dokumen ini bersama dokumen kerja utama dan main terbaru. Petakan kebutuhan yang sudah terbukti, yang belum teruji, dan yang membutuhkan keputusan baru; jangan mengulang audit tanpa alasan.
2. Prioritaskan evaluasi kandidat HA-03 dan batas keamanan yang sudah tercatat. Jangan membuka provisioning/status/permission individual/kredensial lintas akun hanya karena kebutuhan baru telah disampaikan. Usulkan pemisahan paket kerja bila audit log atau lifecycle memerlukan migration dan pengujian tambahan.
3. Pemilik menyetujui kontrak, ruang lingkup, tahap dan keputusan grant lama yang masih terbuka. GPT Cline CORE mengimplementasi dan menguji hanya paket yang disetujui menggunakan APP laboratorium terisolasi; pertahankan kompatibilitas legacy, hook APP dan gerbang rilis.
4. Catat laporan dan keputusan final pada dokumen kerja utama sesuai alur kolaborasi yang sudah berlaku. Setelah kebutuhan tambahan diterima dan dikonsolidasikan, pemilik dapat menyetujui penutupan dokumen sementara ini agar tidak menjadi dokumentasi redundan.

Tidak ada perubahan source, schema, rilis, konfigurasi APP, atau matriks bisnis Portal MA melalui dokumen ini. Tidak mengganggu implementasi ekosistem Nota Digital Printing.
