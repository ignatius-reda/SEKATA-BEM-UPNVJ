# Bukti verifikasi bukti pengembalian — 2510512127

Data di bawah ini adalah **data uji lokal**, bukan data operasional. Waktu yang tampil di halaman adalah **waktu server menerima unggahan**, bukan waktu foto diambil.

Putaran ini dijalankan pada `main` terintegrasi `bf9369f` (6 Desember 2026), setelah PR #15 dan PR integrasi lain masuk.

## Data uji

| Booking | Pemilik | Aktivitas | Status awal | Tujuan |
| --- | --- | --- | --- | --- |
| 7 | `medkominfo@sekata.test` | `Demo batas ukuran unggah 2510512127 (data uji, bukan operasional)` | `Disetujui`, belum ada bukti | Alur unggah, validasi, unduh, perbaikan satu foto, dan `Selesai` |
| 6 | `medkominfo@sekata.test` | `Demo bukti pengembalian 2510512127 (data uji, bukan operasional)` | `Selesai`, dua bukti | Sumber gambar nyata untuk uji ukuran dan kirim ulang |

Akun lain yang dipakai: `sppi@sekata.test` (admin) dan `sospol@sekata.test` (unit lain). Kata sandi development mengikuti `SEED_USER_PASSWORD`/seeder pada `.env` lokal; nilainya tidak dicatat di sini.

## Konfigurasi PHP yang dipakai server web

Dicek melalui file PHP sementara yang diakses lewat Apache, bukan hanya CLI:

```json
{
  "sapi": "apache2handler",
  "loaded_ini": "C:\\xampp\\php\\php.ini",
  "upload_max_filesize": "40M",
  "post_max_size": "40M",
  "memory_limit": "512M"
}
```

Batas aplikasi tetap **5 MB per foto**, lebih rendah dari batas server. Tidak ada `php.ini` yang diubah.

## Hasil browser nyata

| Skenario | Hasil | Bukti |
| --- | --- | --- |
| Pemilik mengunggah dua PNG valid | Status menjadi `Periksa Bukti`; dua tautan **Unduh foto** muncul; waktu unggah dilabeli sebagai waktu server | [proof-uploaded-desktop.png](proof-uploaded-desktop.png) |
| Unggah file non-gambar sebagai foto ruangan | Ditolak; pesan bawaan Laravel `The ruangan field must be an image.`; tidak ada file tersimpan | [proof-wrong-format-desktop.png](proof-wrong-format-desktop.png) |
| Unggah PNG 6 MB | Ditolak aplikasi; pesan `Ukuran foto maksimal 5 MB.`; status tetap | [proof-6mb-desktop.png](proof-6mb-desktop.png) |
| Unggah PNG 45 MB | `413`; halaman `Berkas yang dikirim terlalu besar`, batas server `40M`, `tidak ada data yang tersimpan` | [proof-413-desktop.png](proof-413-desktop.png) |
| Unduh sebagai pemilik | `200`, `Content-Disposition: attachment`, `image/png`; tampilan biasa tetap `inline` | — |
| SPPI membuka dua bukti privat | `200`; dua foto tampil dan form pemeriksaan tersedia | [proof-sppi-review-desktop.png](proof-sppi-review-desktop.png) |
| Unit lain membuka halaman detail pengajuan | Detail `403` | [proof-denied-other-unit.png](proof-denied-other-unit.png) — hanya untuk akses detail |
| Unit lain meminta endpoint bukti langsung (`/peminjaman/{id}/bukti/{kategori}` dan `/peminjaman/{id}/bukti/{kategori}/download`) | Keduanya `403`; tidak ada file yang terkirim | — (hasil uji tercatat, tanpa screenshot) |
| SPPI meminta perbaikan `ruangan` | Status `Perlu Perbaikan`; hanya form **Ganti Foto Kondisi Ruangan** yang muncul | [proof-replace-only-ruangan-desktop.png](proof-replace-only-ruangan-desktop.png) |
| Pemilik mengganti foto `ruangan` | Hanya `ruangan` berubah (18:25 WIB); `kunci` tetap 18:23 WIB; status kembali `Periksa Bukti` | — |
| SPPI menandai `Selesai` | Status `Selesai`; notifikasi `proof_completed` terkirim ke pemilik | [proof-after-selesai-desktop.png](proof-after-selesai-desktop.png) |
| Pemilik mengirim ulang setelah `Selesai` | Ditolak dengan pesan `Bukti hanya dapat dikirim saat peminjaman berstatus Disetujui atau Perlu Perbaikan.`; status tetap `Selesai` | — |
| Notifikasi pemilik | `Bukti Pengembalian Perlu Perbaikan` dan `Peminjaman Selesai` tampil untuk booking 7 | [proof-notification-desktop.png](proof-notification-desktop.png) |

Endpoint bukti `403` diuji otomatis di `tests/Feature/BookingProofTest.php`: `test_owner_can_upload_two_private_proofs_and_only_owner_or_admin_can_view_them` untuk endpoint tampil (`assertForbidden` oleh akun unit lain) dan `test_other_unit_and_guest_cannot_download_proof` untuk endpoint unduh (unit lain dan tamu). Screenshot yang tersedia hanya membuktikan akses detail; jangan membacanya sebagai bukti endpoint.

### Catatan membaca dua screenshot

- `proof-after-selesai-desktop.png`: kotak foto **ruangan** menampilkan PNG berisi tulisan besar `403`. Itu adalah file uji penggantian yang memang diunggah untuk membuktikan hanya foto ruangan yang berubah; bukan gambar gagal dimuat dan bukan halaman error.
- `proof-notification-desktop.png`: dua notifikasi terbaru (`Bukti Pengembalian Perlu Perbaikan` dan `Peminjaman Selesai`) adalah hasil putaran ini. Dua notifikasi lama di bawahnya berasal dari data demo sebelum perbaikan format jam; jamnya tidak dipakai sebagai bukti dan boleh diabaikan.

Pemeriksaan state setelah alur:

- `bookings.status` booking 7 = `Selesai`, `inspection_note` terisi.
- `booking_proofs` booking 7 = 2 baris (`ruangan`, `kunci`), `requires_replacement = 0`.
- `storage/app/private/booking-proofs/7` = 2 file; file ruangan lama sudah terhapus setelah penggantian.
- `notifications` booking 7 = `proof_revision_requested` dan `proof_completed`.

Catatan: pada 413, XAMPP lokal dengan `display_startup_errors=On` menampilkan satu baris peringatan PHP di atas halaman aplikasi. Itu berasal dari konfigurasi development XAMPP, bukan dari view 413; matikan `display_startup_errors` di lingkungan produksi.

## Bukti yang belum diperbarui pada putaran ini

Screenshot mobile berikut berasal dari putaran 27 November 2026 dan tidak diambil ulang sekarang. Diff `8297829..bf9369f` tidak menyentuh view/controller bukti (hanya pagination SPPI dan notifikasi), jadi tata letaknya belum berubah: [proof-form-mobile.png](proof-form-mobile.png), [proof-selesai-mobile.png](proof-selesai-mobile.png).

## Cara mengulang demo (untuk Maulida dan Reda)

Jangan mengandalkan nomor booking dari database Anca. Pilih booking uji milik Anda sendiri yang berstatus `Disetujui` dan belum punya bukti; halaman detailnya akan menampilkan form unggah. Nomor 6 dan 7 di dokumen ini hanya contoh dari database lokal Anca.

1. Jalankan MySQL dan Apache XAMPP, lalu akses aplikasi lewat `http://127.0.0.1/sekata`.
2. Masuk sebagai pemilik booking uji. Buka detail booking, unggah dua foto (maks 5 MB per foto), lalu kirim.
3. Masuk sebagai `sppi@sekata.test`. Buka booking tersebut, coba **Unduh foto**, lalu pilih **Minta perbaikan satu foto** → `ruangan` beserta catatan.
4. Masuk lagi sebagai pemilik. Hanya form ganti foto ruangan yang muncul; kirim foto pengganti. Foto kunci tidak berubah.
5. Masuk sebagai akun unit lain (`sospol@sekata.test`). Buka detail booking, lalu minta langsung `/peminjaman/{id}/bukti/ruangan` dan `/peminjaman/{id}/bukti/ruangan/download`; keduanya harus `403`.
6. Masuk sebagai SPPI, pilih **Selesai**, lalu cek halaman notifikasi pemilik.

Untuk mengulang dari awal, ubah **booking uji Anda sendiri** kembali ke `Disetujui`, hapus baris `booking_proofs` dan file di `storage/app/private/booking-proofs/{id}` untuk booking itu, lalu hapus notifikasinya. Jangan memakai `migrate:fresh` pada database yang ingin dipertahankan, dan jangan menghapus atau mengubah booking milik anggota lain.

Batas aplikasi 5 MB per foto. Batas server lokal 40 MB; file 45 MB hanya dipakai untuk menguji halaman 413, bukan untuk demo normal.

## Perintah verifikasi otomatis

```powershell
php artisan test
git diff --check
```

Hasil terakhir pada `bf9369f`: `Tests: 84 passed (898 assertions)`, `TEST_EXIT=0`, `DIFF_CHECK_EXIT=0`.
