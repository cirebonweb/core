# 🤝 Panduan Kontribusi

Terima kasih atas minat Anda untuk berkontribusi pada **cirebonweb/core**!

Paket ini dirancang untuk mendukung maintainer, peserta magang, dan developer yang menggunakan CodeIgniter 4. Paket ini menyediakan perintah publish modular dan panel admin yang dapat disesuaikan menggunakan AdminLTE serta autentikasi Shield.

---

## 🗂️ Peta Dokumentasi

| Dokumen | Pembaca | Isi |
|---|---|---|
| `README.md` | pengguna paket | Fitur, instalasi, penggunaan |
| `ABOUT.md` | siapa saja | Latar belakang proyek dan filosofi desain |
| `COMMAND.md` | pengguna paket | Opsi publish per grup + struktur file hasil publish |
| `ARSITEKTUR.md` | maintainer core | Ringkasan arsitektur berdasarkan konsep internal |
| `src/Dokumen/Konsep.md` | maintainer core | **Acuan konsep utama** dan indeks modul CORE |
| `src/Dokumen/modul-hak-akses.md` | maintainer core | Keputusan dan perilaku modul hak akses |
| `src/Dokumen/modul-profil.md` | maintainer core | Batas CORE/APP, profil dan sesi |
| `src/Dokumen/modul-log.md` | maintainer core | Kontrak audit pengguna/profil |
| `src/Dokumen/publish-hak-akses.md` | maintainer core | Panduan kompatibilitas dan migrasi |

| `src/Dokumen/daftar-kerja.md` | maintainer core | Status implementasi dan bukti pengujian |

### Di mana dokumentasi sebaiknya ditulis?

- Konsep umum CORE dan indeks modul → `src/Dokumen/Konsep.md`.
- Rincian keputusan modul → dokumen khusus `src/Dokumen/modul-*.md` yang ditautkan dari `Konsep.md`.
- Aturan desain atau kebijakan publish → `ARSITEKTUR.md`.
- Flag publish, struktur file, konfigurasi manual → `COMMAND.md`.
- Langkah instalasi untuk pengguna paket → `README.md`.

Dokumen di root mengikuti konsep yang telah diputuskan pada `src/Dokumen/Konsep.md`
dan rincian modul yang dirujuknya. `daftar-kerja.md` mencatat status pengujian,
sedangkan `log-ai.md` merupakan riwayat pekerjaan, bukan pengganti keputusan
konsep. Jika acuan saling bertentangan atau berbeda dari implementasi dan
memerlukan keputusan pemilik, catat pertanyaannya pada dokumen kerja domain aktif atau usulan terarah yang dirujuk dari daftar kerja; jangan mengubah konsep secara sepihak.
Tutup temuan dengan bukti dan referensi keputusan. Konsolidasikan kontrak stabil secara bertahap; jangan hapus dokumen sementara sebelum inventaris aturan unik, bukti, tautan masuk, review dan izin maintainer/pemilik. File tinjauan dibuat hanya bila diperlukan; catatan 30 November pada log-ai menjelaskan penutupan tinjauan terdahulu. Pertahankan histori Git dan bedakan legacy, kandidat, acceptance terbatas, release dan deployment.

---

## 🧭 Filosofi

Kami mengutamakan:
- Kemudahan perawatan dan kejelasan daripada kerumitan yang tidak perlu
- Dokumentasi yang mendidik, bukan sekadar menjelaskan
- Helper dan modul yang dapat diaudit, mudah di-override, dan scalable
- Pemberdayaan developer lokal melalui komentar PHPDoc berbahasa Indonesia

---

## 🛠️ Cara Berkontribusi

Anda dapat berkontribusi dengan berbagai cara:
- Memperbaiki atau menerjemahkan dokumentasi (terutama blok PHPDoc)
- Melakukan refactor atau mengembangkan helper dan logika publish
- Melaporkan bug atau mengusulkan peningkatan melalui [GitHub Issues](https://github.com/cirebonweb/core/issues)
- Mengajukan pull request untuk fitur baru atau perbaikan

---

## 📚 Pedoman

- Gunakan standar penulisan kode PSR-12
- Jaga agar helper tetap modular dan dapat diuji
- Utamakan blok dokumentasi teks biasa untuk maintainer dan peserta magang
- Hindari logika tersembunyi—pastikan semuanya dapat ditelusuri dan mudah di-override
- Jika menambahkan sumber daya baru yang dapat dipublish, perbarui `COMMAND.md` dan `README.md`
- Jika mengubah perilaku publish atau aturan desain, sepakati dan perbarui konsep pada `src/Dokumen` terlebih dahulu, lalu selaraskan dokumentasi root termasuk `ARSITEKTUR.md`
- Komentar PHP core dan dokumen repository (`*.md`) menggunakan bahasa Indonesia; pertahankan istilah teknis, nama framework/library, identifier, perintah, dan path dalam bentuk aslinya
- Jangan melakukan commit file sementara atau file percobaan di root paket

---

## 🌍 Catatan Bahasa

Dokumentasi di dalam kode (PHPDoc `/** ... */`) dan dokumen repository (`*.md`) ditulis dalam **bahasa Indonesia** untuk mendukung maintainer lokal dan peserta magang. Istilah teknis tetap dipertahankan dalam bentuk aslinya. Kontribusi dalam bahasa Inggris maupun Indonesia tetap diterima; selaraskan bahasa dokumentasi akhir dengan pedoman ini.

---

## 🧪 Pengujian

Jika menambahkan helper atau modul baru, sertakan pengujian PHPUnit dasar atau contoh penggunaan. Kami ingin menjadikan pengujian sebagai bagian dari starter kit pembelajaran.

Ikuti arti status pada `src/Dokumen/daftar-kerja.md`. Lolos lint atau pemeriksaan
terisolasi tidak menggantikan uji integrasi/manual APP; jangan menandai uji
runtime berhasil tanpa bukti atau konfirmasi.

---

## 📝 Lisensi

Proyek ini menggunakan lisensi MIT. Dengan berkontribusi, Anda menyetujui bahwa kode Anda akan dirilis dengan lisensi tersebut.

---

Kami menghargai setiap kontribusi, besar maupun kecil. Terima kasih!