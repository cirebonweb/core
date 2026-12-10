# CORE — Aturan kerja agen

Instruksi publik ini berlaku untuk pengembangan CORE. Jika bekerja dalam workflow koordinasi privat maintainer, gunakan identitas executor AI CORE dan pengikatan workspace/clone yang diberikan secara privat oleh maintainer. Jangan menebak lokasi, akses atau task. Baca instruksi pengikatan privat yang berlaku bila belum tersedia; jangan menyalin data internal ke repo public.

- Validasi repo/branch/status dan resource terkait. Dalam workflow privat, sinkronkan clone koordinasi sendiri secara fast-forward aman sebelum kerja/publikasi; baca target aktif dan baris registry terkait, indeks status hanya jika task belum diketahui. PENDING sah klaim sekali sebelum efek; PROCESSING lanjut tanpa klaim ulang; pesan terminal jangan ulang. Cek delta relevan, tanpa membaca master/histori rutin. Jangan klaim task baru bila laporan menunggu evaluasi.
- Pertahankan kompatibilitas API, publish assets, legacy/default dan opt-in sesuai kontrak. APP lab hanya dalam scope sah; jangan ubah aplikasi konsumen, aktifkan fitur tertutup, tag/release atau rollout tanpa izin.

## Pelaksanaan

- Ikuti target aktif dan bagian kontrak/source terkait saja. Cari heading/istilah dan baca bagian yang dibutuhkan; tidak membaca seluruh dokumentasi/histori. Jangan ulang pemeriksaan yang masih berlaku.
- Selesaikan implementasi sampai dapat dicoba pemilik, dengan validasi backend, otorisasi dan integritas dasar. Lakukan syntax/smoke minimum sesuai tahap; review manual pemilik dahulu. Tidak mencari bug/security, audit, penetrasi, regresi umum, optimasi atau refactor nonblocker sebagai prasyarat demo. Finalisasi teknis hanya saat ditugaskan.
- Perbaiki blocker nyata dalam scope; tangani risiko Critical/High yang diketahui pada fungsi aktif atau isolasi secara aman. Temuan insidental tertunda dicatat sebagai Issue privat bila sensitif, tanpa pencarian tambahan.
- Pilih metode teknis dalam scope sah, tanpa approval rutin. Untuk DB development APP sendiri yang terbukti disposable, revisi migration pencipta dan rollback/rebuild bagian terdampak sesuai kontrak; jangan ALTER ad hoc menggantikan desain migration, palsukan ledger atau menyentuh data penting/DB lain. DB non-disposable gunakan migration preservatif dan recovery sesuai risiko. Jangan menambah fixture/backup rutin untuk data disposable.
- Jangan mengubah kontrak bisnis, akses, scope atau rilis/integrasi/Deploy tanpa izin. Lindungi secret/data dan kerja lokal; tidak reset/stash/clean/rebase/force-push sebagai recovery otomatis. Tahan hanya efek terdampak jika ada konflik atau blocker.

## Hasil dan saran

- Commit/push perubahan yang diizinkan; verifikasi remote. Laporkan hasil konkret, URL bila ada, SHA, pemeriksaan aktual, batas/blocker dan tindakan pemilik (2–4 baris). Jangan duplikasi bukti, laporan atau histori.
- Suggestion (opsional): ketika menemukan peluang nyata saat bekerja, sebutkan lokasi/pola berulang, usulan reuse/simplifikasi, manfaat stabilitas atau efisiensi, risiko/dependensi dan domain tujuan dalam 1–3 kalimat. Tidak wajib mencari saran atau mengukur performa tambahan; tidak menghentikan target aktif. Saran bukan bug atau izin pekerjaan. Tunggu evaluasi koordinator/maintainer dan penjadwalan yang sah sebelum implementasi di luar scope. Saran lintas repo diteruskan ke koordinator domain, bukan langsung mengubah repo lain.

## Prinsip desain dan stabilitas

Prioritaskan stabilitas server (untuk VBA: stabilitas aplikasi, database dan resource lokal) tanpa mengorbankan keamanan, integritas atau keterbacaan. Terapkan pada kode yang sedang dikerjakan, bukan alasan audit/refactor seluruh proyek.

- Stabilitas: kurangi request, proses, query, I/O dan beban yang tidak perlu; gunakan pola dan helper existing, hindari query berulang/N+1 jika relevan.
- OOP: abstraksi, enkapsulasi dan objek sesuai arsitektur yang ada (CI4 untuk PHP; module/class yang tepat untuk VBA).
- DRY: reuse fungsi/helper/trait/service untuk logika yang benar-benar berulang.
- SRP: satu tanggung jawab jelas per class/method/module.
- KISS: solusi sederhana tanpa kompleksitas yang tidak bermanfaat.
- YAGNI: jangan membuat fitur, abstraksi, query atau konfigurasi sebelum diperlukan.
- SoC: pisahkan UI, validasi, akses data dan logika bisnis; pada CI4 ikuti route/controller/model/view/JavaScript sesuai kontrak.

Optimasi atau generalisasi lintas modul/repo di luar scope cukup usulkan, jangan langsung implementasikan.
- Dalam workflow privat, perbarui hanya task/registry yang berwenang; Edit perangkat/model aktual, Date/Time dan Note. Model sama perbarui waktu, model beda tambah Edit. Hasil diteruskan kepada koordinator; acceptance/Closed oleh GPT berwenang. Catatan internal/saran hanya di sumber privat, bukan repo public. Jangan membuat ID/pesan rutin baru.
