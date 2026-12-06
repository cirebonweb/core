# Modul Profil — Konsep dan Override APP

Dokumen konsep modul Profil CORE. Fokusnya bukan fitur per fitur, tetapi **batas
tanggung jawab CORE ↔ APP** dan cara APP menambah atau mengubah halaman Profil
tanpa menyalin controller.

**Pemisahan versi:** bagian awal mempertahankan konsep dan contoh hook/override legacy/opt-out; bukan izin override writer audited. Kontrak kandidat yang diterima terbatas ada pada [Kandidat v2](#kandidat-v2--profil-sendiri-lintas-akun-dan-audit).

Lihat juga: [`Konsep.md`](Konsep.md) (indeks modul) dan
[`modul-hak-akses.md`](modul-hak-akses.md) (policy route `profil`).

## Pembagian tanggung jawab

| Bagian | Pemilik | Lokasi |
| --- | --- | --- |
| Controller, model, route, aturan validasi dasar, hook | CORE | `src/Controllers/Profil.php`, `src/Models/UserModel.php`, `src/Models/UserProfilModel.php`, `src/Config/CrbRoutes.php::profil()` |
| Template, view, JS, aset | APP (hasil publish) | `app/Views/profil.php`, `public/vendor/js/page_profil.min.js`, `public/vendor/js/helper_upload_single.min.js` |
| Data tambahan, perilaku tambahan, endpoint tambahan | APP | `app/Controllers/Profil.php` |

Prinsip:

```text
CORE  = perilaku baku + titik sisip (hook) untuk APP
APP   = menentukan data dan kebijakan proyek
APP TIDAK menyalin isi controller CORE.
```

Alasan larangan menyalin: perbaikan bug di controller CORE (mis. penanganan
`id` profil yang tidak valid) tidak akan pernah sampai ke APP jika seluruh isi
controller dipindahkan ke APP.

## Konsekuensi namespace route CORE

`CrbRoutes::routes()` menambahkan `'namespace' => 'Cirebonweb\Controllers'`
secara default. Artinya route `profil` **selalu** menunjuk
`Cirebonweb\Controllers\Profil`, walaupun APP membuat class dengan nama yang
sama. Class `App\Controllers\Profil` tidak akan terpanggil kecuali namespace
grup route diubah oleh APP.

Opsi `namespace` sudah diteruskan `routes(RouteCollection $routes, array $options)`
ke `RouteCollection::group()`, sehingga APP cukup menggantinya:

```php
// app/Config/Routes.php
$crb->profil()->routes($routes, [
    'namespace' => 'App\\Controllers',
    'filter'    => 'crbAkses:profil',
]);
```

Semua endpoint grup (`profil`, `profil/update-foto`, `profil/update-akun`,
`profil/update-info`, `profil/get-perangkat`, `profil/logout-perangkat`)
langsung diarahkan ke controller APP. Tidak ada route yang perlu ditulis ulang,
sehingga tidak ada risiko satu endpoint tertinggal di CORE.

Jika APP tidak membutuhkan controller sendiri, gunakan bentuk bawaan:

```php
$crb->profil()->routes($routes, ['filter' => 'crbAkses:profil']);
```

## Kontrak yang harus dijaga CORE

1. **Method aksi harus `public`.** CI4 menolak method non-public sebagai target
   route (`CodeIgniter::startController()` memakai
   `is_callable([$controller, $method], false)`). Karena itu
   `index()`, `getPerangkat()`, `logoutPerangkat()`, `updateFoto()`,
   `updateAkun()`, dan `updateInfo()` di controller CORE tidak boleh diubah
   menjadi `protected`. Method `public` pada induk tetap dapat di-override oleh
   subclass APP dengan visibilitas yang sama.
2. **Hook tersedia dan boleh kosong.** Hook hanya memberi titik sisip; perilaku
   bawaan tidak bergantung padanya.
3. **Nama view dan variabel view baku dipertahankan** agar view hasil publish
   tetap jalan tanpa controller APP: `url`, `pageTitle`, `navigasi`, `userId`,
   `user`, `foto`, `tabPane`.

## Hook yang disediakan CORE

| Hook | Dipanggil dari | Kegunaan |
| --- | --- | --- |
| `profilData($user, $userId): array` | `index()` sebelum render | Menambahkan variabel view baru (mis. data dari tabel lain) |
| `profilView(): string` | `index()` saat render | Mengganti nama view halaman profil |
| `infoValidationRules(): array` | `updateInfo()` | Menambah aturan validasi untuk kolom tambahan tab Info |

`profilData()` digabung dengan `array_merge` ke data bawaan, sehingga variabel
CORE tidak hilang bila APP tidak menimpanya. `infoValidationRules()` digabung
dengan aturan model sebelum data POST diambil, jadi field tambahan otomatis
ikut tervalidasi **dan** ikut terkirim ke `UserProfilModel::update()`.

## Tiga tingkat perubahan di APP

### 1. Hanya menambah data — tanpa menulis logika controller

Cukup isi hook pada subclass:

```php
// app/Controllers/Profil.php
namespace App\Controllers;

use Cirebonweb\Controllers\Profil as ProfilCore;

class Profil extends ProfilCore
{
    protected function profilData($user, $userId): array
    {
        return ['kota' => 'Cirebon'];
    }
}
```

Variabel `$kota` tersedia di `app/Views/profil.php`. Route APP diaktifkan
lewat `namespace` seperti bagian sebelumnya.

Prasyarat bila data disimpan ke tabel: kolom tersedia (migrasi APP) dan kolom
terdaftar di `$allowedFields` model APP yang memakai tabel `user_profil`.

Controller CORE membuat instance `Cirebonweb\Models\UserProfilModel` secara
langsung di constructor. Membuat class model APP saja tidak mengganti instance
tersebut. Jika APP menyimpan kolom tambahan melalui `parent::updateInfo()`,
subclass controller APP perlu memanggil `parent::__construct()`, lalu mengganti
properti protected `$userProfilModel` dengan instance model APP yang memperluas
model CORE. Model tersebut harus mempertahankan field bawaan dan menambahkan
kolom APP pada `$allowedFields`; migrasi dan aturan validasinya juga disiapkan
APP. Hook `infoValidationRules()` sendiri tidak menambah `$allowedFields`.

### 2. Mengubah sebagian perilaku — override method

```php
public function updateInfo()
{
    $kota = $this->request->getPost('kota');
    if ($kota !== null && mb_strlen(trim($kota)) > 50) {
        return $this->response->setJSON([
            'success'  => false,
            'messages' => ['kota' => 'Kota maksimal 50 karakter.'],
        ]);
    }

    return parent::updateInfo();
}
```

Gunakan `parent::` bila hanya menambah pemeriksaan atau mengubah respons.
Tulis ulang body method hanya bila perilaku CORE memang harus diganti
sepenuhnya, dan catat alasan penggantian pada APP.

### 3. Menambah endpoint atau halaman

Tambahkan method `public` baru di `App\Controllers\Profil` dan daftarkan route
sendiri di `app/Config/Routes.php` dengan filter kebijakan yang sesuai
(`crbAkses:profil` atau key modul baru):

```php
$routes->post('profil/simpan-kota', 'Profil::simpanKota', ['filter' => 'crbAkses:profil']);
```

## Pengaturan profil user lain

Pengguna dapat melihat dan mengubah profilnya sendiri. Untuk melihat atau
mengubah profil pengguna lain, ia harus lolos policy `vendor.user-list` pada
`CrbAkses::$modules`. Pemeriksaan ini berlaku pada controller untuk tampilan
profil serta endpoint ubah foto, akun, dan informasi; menyembunyikan elemen UI
saja tidak dianggap sebagai kontrol akses.

`index()` menerima parameter `?id=` berupa ID terenkripsi untuk menentukan
profil yang diminta. Enkripsi hanya mengaburkan ID dan bukan pengganti
otorisasi. Bila parameter gagal didekripsi atau bukan angka, pengguna yang
login dipakai sebagai gantinya. Bila data profil tidak ditemukan, request
dialihkan ke `/` dengan flashdata `error`. View menampilkan tab Sesi hanya bagi
pemilik profil.

Endpoint perubahan juga memastikan `profil_id` terkait dengan `user_id` yang
dituju; ID yang dikirim klien tidak dipercaya sebagai bukti kepemilikan.

Override controller tidak boleh melemahkan pemeriksaan ini tanpa keputusan
kebijakan APP yang eksplisit.

## Sinkronisasi APP

- Controller, model, route, dan hook dipakai langsung dari paket
  (`vendor/cirebonweb/core`); pembaruan CORE tidak perlu disalin ke APP.
- View `app/Views/profil.php` dan aset di `public/vendor/js/` adalah hasil
  publish/penyaluran manual. Perubahan CORE pada file itu perlu diselaraskan
  manual dan **tidak** ditimpa otomatis oleh `cirebonweb:publish` bila APP sudah
  mengubahnya.
- `App\Controllers\Profil.php` (sumber: `src/Publish/Controllers/Profil.php`)
  hanya disalin sekali saat instalasi. Setelah itu milik APP.

## Batasan yang diketahui

- Hook `profilData()` mengirim data ke view saja; penyimpanan data tambahan
  sepenuhnya tanggung jawab APP (model dan migrasinya).

## Kandidat v2 — profil sendiri, lintas akun dan audit

Konsolidasi 7 Desember 2026. Bagian ini memuat kontrak kandidat yang diterima terbatas (CORE-20261205-01, CORE-20261206-01/02 dan CORE-20261207-01); default legacy tidak berubah. [Hak akses v2](modul-hak-akses.md#11-kontrak-kandidat-v2--opt-in-bukan-default-rilis) mengatur level umum; [modul Log](modul-log.md) mengatur schema, event, redaksi dan reader. Belum release/Deploy.

### Akses dan batas override

Pada v2, profil Lihat untuk baca dan Kelola untuk mutasi, dengan sesi Shield layak. Target lintas akun memerlukan tambahan modul profil.lintas pada level yang sesuai. Akses User List saja bukan hak profil; ID dari request/enkripsi tidak membuktikan hak target. Backend memeriksa user_id/profil_id; tab perangkat untuk diri sendiri. Akun v2 opt-out dibatasi sendiri. Pada audited v2 epoch off, route/controller Info dan Foto hanya namespace CORE, target sendiri; Akun dan writer lain yang belum tercakup tetap tertutup. Jangan mengandalkan status tab atau tombol sebagai otorisasi. Override hook field tambahan lama tidak otomatis didukung pada jalur audited; jangan menyambung writer APP tanpa kontrak transaksi/audit yang disetujui. Pertahankan variabel view dan merge manual file publish, gunakan canEditProfileInfo dan canEditProfileFoto terpisah dari canEditProfile untuk Akun. Link riwayat sendiri memakai gate pada [modul Log](modul-log.md#4-reader--kontrak-yang-diterima); profil.lintas tidak memberi hak riwayat orang lain.

### Writer Info sendiri — CORE-0002

CORE-20261206-01, 6 Desember: updateInfo audited hanya empat field CORE perusahaan, whatsapp, telegram, alamat, scalar tervalidasi. Trim, kosong menjadi NULL, nomor string mempertahankan nol awal, field absen tidak dikosongkan; nilai kosong lama setara NULL untuk no-op. Tolak payload/target tidak sah. Gate route profil Kelola/api dan controller, model/entity Shield native, model profil CORE, koneksi default MySQLi bersama, tabel InnoDB; transaksi baru. Lock user dahulu, baca ulang aktor/policy, lalu lock profil; periksa kepemilikan. Update hanya field berubah; reread baris dengan ID profil dan user_id sama, cocokkan seluruh field dengan expected persisted state dan status transaksi sebelum append satu profile.info.changed. No-op tanpa update timestamp/event; audit/persistensi gagal rollback. Label field, snapshot ID/nama dan UTC mengikuti modul Log, tanpa nilai pribadi. Tidak memanggil hook field legacy pada audited. Penulis eksternal, konkurensi lintas proses, model/driver lain dan hook APP belum dibuktikan.

### Writer Foto sendiri — CORE-0003

CORE-20261206-02, 6 Desember: updateFoto audited profil Kelola, pemilik sendiri dan gate terpisah. Satu file field foto_profil, input sah/CSRF; PNG/JPEG raster tervalidasi server, batas 2 MiB, jangan percaya ekstensi/MIME klien. Nama acak unik dan ekstensi dari tipe tervalidasi, create eksklusif tanpa overwrite; lokasi upload regular terkendali, tidak mengikuti symlink/path luar. Reuse transaksi/gate/lock user lalu profil, reauthorize fresh. Bandingkan konten aktual file lama regular/readable dan upload, byte-identik no-op tanpa perubahan timestamp/ref/file/event. Referensi hilang bukan identik. File baru harus tersedia/readable sebelum update; verifikasi ref, timestamp, field Info tidak berubah dan append satu profile.photo.changed dalam transaksi DB.

Rollback terkonfirmasi: bersihkan hanya file baru milik request yang tidak dirujuk; hasil commit/rollback tak pasti: pertahankan file yang mungkin masih dirujuk, laporkan kendala, jangan klaim sukses atau hapus spekulatif. Cleanup foto lama hanya setelah commit terkonfirmasi, terpisah dari catch transaksi, nama sesuai format milik profil, regular/readable, tidak ada referensi lagi; default/shared/legacy/unsafe tetap. Cleanup gagal bukan rollback; catat peringatan aman, pertahankan foto dan event baru. Tidak ada job purge. Filesystem dan DB tidak atomik; crash/race dapat meninggalkan orphan, rekonsiliasi manual referensi DB/storage saat writer dihentikan.

Hosting memerlukan public/upload/profil direktori biasa yang dapat ditulis aplikasi, ACL mencegah penggantian entri/direktori oleh pihak lain; raster statis saja, MIME tepat, nosniff, tanpa eksekusi script/directory listing. Pemeriksaan tipe bukan sanitasi/re-encode. Router lab bukan konfigurasi produksi. Bukti JPEG asli dengan nama client.png menutup gap tipe JPEG, bukan bukti kompresi browser penuh. Legacy/opt-out tetap perilaku lama termasuk risiko nama berbasis detik/cleanup; jangan mengklaim perbaikan audited berlaku di sana.

## Sesi normal dan lifecycle — batas kontrak

Keputusan pemilik 4 Desember 2026 (penyederhanaan sesi), koreksi minimum diterima 5 Desember; CORE-20261205-01 memisahkan jalur normal dari eksperimen epoch. Native Shield menjadi fondasi.

- Kelayakan akun untuk sesi/grup melalui crb_access_actor juga pada legacy; public tetap. AuthSesiLibrari::logoutPerangkatLain menghapus sesi terdaftar akun pemanggil kecuali sesi aktif pemanggil, cabut seluruh token remember akun termasuk yang tidak terpetakan dan milik pemanggil; remember_id pada sesi pemanggil menjadi NULL dalam transaksi, sesi aktif tetap.
- logoutGlobal(userId, callback status opsional) internal, tidak membuka endpoint baru; hapus sesi terdaftar target dan token remember target. UserList::updateStatus legacy (gate writer yang berlaku) memanggilnya saat nonaktif, melarang menonaktifkan diri, tidak mengakhiri sesi admin; status dan purge satu transaksi, kegagalan pencabutan bukan sukses. Aktivasi ulang tidak memulihkan token/sesi lama. Kegagalan cache setelah commit tidak mengubah hasil sukses DB.
- Hanya CI4 DatabaseHandler tabel sesi CORE, MySQLi bersama, InnoDB dan model/koneksi yang didukung. Sesi tanpa metadata ID, request in-flight, pemulihan snapshot, pending/action/token non-session, race dan storage/provider/override lain bukan cakupan jaminan ini. Tidak sama dengan auth epoch. Remember token login native belum terbukti mengisi remember_id; fixture hanya membuktikan ON→OFF dengan metadata yang ditautkan manual. Koreksi indikator login terpisah, bukan redesign autentikasi.
- Lifecycle target akhir (HA-03B, disetujui konsep): orang baru ID baru, satu orang satu akun untuk kebutuhan APP yang menerapkannya; reaktivasi orang yang sama memakai ID lama dengan review identitas/grant eksplisit dan autentikasi baru; jangan hidupkan grant/sesi lama otomatis. Pembuatan/status audited v2 dan admin lintas akun tetap tertutup. Provisioning default group eksplisit least privilege, mulai nonaktif sampai review; bedakan active/banned/activation pending. Jangan memakai password bersama/default; kebijakan Portal tidak menghapus/daur ulang akun, bukan perubahan hard delete semua APP. Reset/email login bukan edit nama, magic link bukan reset. Kontrak credential/recovery lanjutan membutuhkan review kepemilikan, reauth, expiry sekali pakai, rate limit, revokasi dan recovery; tidak memperlihatkan secret/password/token, reset dicatat setelah sukses, username lama/baru untuk perubahan sah. Belum izin implementasi.
- Auth epoch B2(a) ditunda belum lulus, off, source/DDL/bukti/blocker tetap; B2(b) tertutup. Lifecycle yang membutuhkan jaminan lebih kuat menunggu kontrak dan bukti revokasi; purge normal bukan pengganti setara. Protected/quorum admin dan recovery tidak diklaim selesai. HA-04 troubleshooting dan HA-05 kandidat tetap gerbang terpisah.

## Bukti penerimaan dan batas

| Paket | Referensi |
|---|---|
| Sesi normal | [Keputusan pemilik](https://github.com/cirebonweb/core/blob/e372339f2e0378dca0ed24fe2a405cfcd8dc4b83/src/Dokumen/kerja-hak-akses.md#keputusan-pemilik--penyederhanaan-pengelolaan-sesi-core), [penerimaan koreksi](https://github.com/cirebonweb/core/blob/e372339f2e0378dca0ed24fe2a405cfcd8dc4b83/src/Dokumen/kerja-hak-akses.md#penerimaan-gpt-chat--koreksi-minimum-5-desember-2026); CORE b5006fd, APP 61cdb7a, 48 HTTP dan 16 PHPUnit/59 assertion per pasangan; exception cache diperiksa statis, bukan fault runtime; administrator terbatas belum lengkap |
| Info CORE-0002 | [Evaluasi C002](https://github.com/cirebonweb/core/blob/e372339f2e0378dca0ed24fe2a405cfcd8dc4b83/src/Dokumen/kerja-hak-akses.md#evaluasi-core-0002-c002--gpt-core-6-desember-2026): CORE 01bf237, APP b0d6efd, 28 cek revisi termasuk trigger mismatch field diminta/absen dan rollback; 7 opt-out/7 legacy/21 grant/9 config dari paket awal, bukan rerun revisi |
| Foto CORE-0003 | [Evaluasi C001](https://github.com/cirebonweb/core/blob/e372339f2e0378dca0ed24fe2a405cfcd8dc4b83/src/Dokumen/kerja-hak-akses.md#evaluasi-core-0003-c001--gpt-core-6-desember-2026), [C002](https://github.com/cirebonweb/core/blob/e372339f2e0378dca0ed24fe2a405cfcd8dc4b83/src/Dokumen/kerja-hak-akses.md#evaluasi-core-0003-c002--gpt-core): 88 cek awal + 11 JPEG, rollback/cleanup dan HTTP static pada fixture; hosting, browser kompresi, race/crash, commit tak pasti, symlink aktif dan driver lain belum diuji |
| Reader CORE-0004 | [Modul Log](modul-log.md#5-bukti-acceptance-dan-batas) |

Runtime dilaporkan Cline, evaluasi GPT statis; hasil historis berlaku pada versi/fixture yang dilaporkan. Tidak perlu rerun paket tidak terdampak; HA-05 review APP bersih, kompatibilitas existing, publish/override, constraint dependency dan residual risiko. Tidak ada izin integrasi/release/rollout. Dokumen kerja dan sumber keputusan utuh pada baseline yang ditautkan.
