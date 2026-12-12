# Panduan Kontribusi

1. Buat branch untuk perbaikan yang terfokus. Jelaskan perubahan, alasan, dampak pada APP, dan cara memeriksanya pada pull request.
2. Ikuti konvensi paket: logika reusable tetap di namespace `Cirebonweb`; bootstrap dan contoh override APP berada di `src/Publish`. Pertahankan pemeriksaan route, policy, CSRF, dan batas data pada backend.
3. Perbarui [panduan pengguna](README.md), [referensi perintah](COMMAND.md), atau [kontrak modul](src/Dokumen/Konsep.md) bila perilaku publik berubah. Dokumentasi ditulis dalam bahasa Indonesia; nama API dipertahankan sesuai source. Jelaskan kondisi aktif pada ref yang sama, gunakan tautan ke kontrak kanonik alih-alih menyalin rincian, dan jangan memuat log pekerjaan atau persetujuan lingkungan internal. Rilis mencantumkan File Publish yang diperbarui sesuai COMMAND.
4. Gunakan lingkungan pengujian terpisah. Lihat [cara menjalankan pengujian](tests/README.md). Jangan sertakan kredensial, data pengguna, atau konfigurasi lingkungan pribadi.

Kontribusi mengikuti lisensi MIT proyek.
