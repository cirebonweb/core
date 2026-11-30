## 🧭 Tentang Paket Ini

Paket ini awalnya dibuat untuk penggunaan pribadi agar proses setup berulang pada proyek CodeIgniter 4 menjadi lebih sederhana. Alih-alih mengonfigurasi setiap proyek baru secara manual, saya ingin memasang semuanya melalui Composer dan mem-publish seluruh sumber daya yang diperlukan sekaligus. Dari kebutuhan itulah cirebonweb/core lahir.

Seiring waktu, saya menyadari bahwa struktur ini juga dapat bermanfaat bagi orang lain—terutama yang mengelola beberapa proyek CodeIgniter 4 dengan fitur bersama seperti halaman login, dashboard, panel admin, dan lainnya. Karena itu, saya memutuskan untuk membagikannya secara publik sebagai ucapan terima kasih kecil kepada komunitas CodeIgniter 4 yang telah membantu saya berkembang sebagai developer.

## 🧩 Filosofi Desain

- Ini bukan framework untuk semua kebutuhan. Ini adalah struktur vendor pribadi yang dirancang agar mudah dirawat di beberapa proyek.
- CORE menyediakan capability, sedangkan APP menentukan policy dan security proyek. Konsep utama dirangkum dalam [`src/Dokumen/Konsep.md`](src/Dokumen/Konsep.md).
- View runtime di `src/Views/` dimuat langsung dari paket. Hanya view bootstrap di `src/Publish/Views/` yang disalin ke APP, termasuk layout dan halaman profil yang dapat disesuaikan.
- APP mengembangkan perilaku profil melalui subclass controller dan hook, bukan menyalin seluruh controller CORE. Namespace grup route perlu diarahkan ke controller APP secara eksplisit.
- Istilah “dashboard” di sini merujuk pada halaman siap pakai dengan fitur bawaan seperti pelacakan login, statistik, tabel data, dan aksi reset—bukan sekadar kerangka layout.
- Privasi secara bawaan: core tidak melacak lokasi pengguna. Riwayat login membaca tabel bawaan CodeIgniter Shield `auth_logins` dan menentukan perangkat/OS/browser dari string user agent—tanpa database GeoIP maupun layanan pencarian pihak ketiga.

## ⚠️ Catatan untuk Pengguna

- Struktur ini berfokus pada penggunaan kembali fitur bersama di beberapa proyek. Status implementasi dan bukti pengujian dicatat dalam [`src/Dokumen/daftar-kerja.md`](src/Dokumen/daftar-kerja.md); fitur yang tersedia tidak otomatis berarti seluruh skenario production telah teruji.
- Seluruh aset `public/plugin/`, `public/vendor/`, dan aset publik lainnya ikut disalin melalui `--public` atau `--all`. Copy/merge manual adalah pilihan untuk pembaruan selektif atau menjaga kode custom APP. Gunakan `--force` hanya jika salinan tujuan memang boleh diganti, dan tinjau cakupannya dengan `--dry-run` terlebih dahulu.
- CORE tidak menyediakan template `AuthGroups.php`; konfigurasi group standar Shield tersebut sepenuhnya dikelola APP.
- Kebijakan akses modul dikelola APP melalui `CrbAkses::$modules`; menu dan filter route membaca key kebijakan yang sama. CORE tidak menyediakan mapping role→menu di database atau bypass global `superadmin`.
- Jika layout ini terasa asing, ingatlah: paket ini bermula sebagai alat pribadi, bukan solusi untuk semua kebutuhan.
- Dokumentasinya mungkin terlihat rapi, tetapi saya masih belajar—peralihan dari CMS WordPress ke framework MVC merupakan sebuah perjalanan, dan paket ini mencerminkan perkembangan tersebut.

## 🙏 Penutup

Proyek ini lahir dari kendala nyata dan keinginan membangun sistem yang mudah dirawat serta scalable. Saya bersyukur jika proyek ini membantu Anda. Jika Anda ingin berkontribusi atau menyesuaikannya, tentu lebih baik lagi.