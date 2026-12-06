# Bukti verifikasi bukti pengembalian — 2510512127

Data di bawah ini adalah **data uji lokal**, bukan data operasional. Waktu yang tampil di halaman adalah **waktu server menerima unggahan**, bukan waktu foto diambil.

Putaran ini dijalankan pada `main` terintegrasi `bf9369f` (6 Desember 2026), setelah PR #15 dan PR integrasi lain masuk.

## Data uji

| Booking | Pemilik | Aktivitas | Status awal | Tujuan |
| --- | --- | --- | --- | --- |
| 7 | `medkominfo@sekata.test` | `Demo batas ukuran unggah 2510512127 (data uji, bukan operasional)` | `Disetujui`, belum ada bukti | Alur unggah, validasi, unduh, perbaikan satu foto, dan `Selesai` |
| 6 | `medkominfo@sekata.test` | `Demo bukti pengembalian 2510512127 (data uji, bukan operasional)` | `Selesai`, dua bukti | Sumber gambar nyata untuk uji ukuran dan kirim ulang |

Akun lain yang dipakai: `sppi@sekata.test` (admin) dan `sospol@sekata.test` (unit lain). Ketiga akun di-reset ke kata sandi default seeder (`medkominfo123`, `sppi123`, `sospol123`) karena hash di database uji lokal tidak cocok; hanya berlaku untuk DB uji lokal.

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
| Unit lain membuka detail dan endpoint bukti | Detail `403`; endpoint tampil dan unduh dua-duanya `403` | [proof-denied-other-unit.png](proof-denied-other-unit.png) |
| SPPI meminta perbaikan `ruangan` | Status `Perlu Perbaikan`; hanya form **Ganti Foto Kondisi Ruangan** yang muncul | [proof-replace-only-ruangan-desktop.png](proof-replace-only-ruangan-desktop.png) |
| Pemilik mengganti foto `ruangan` | Hanya `ruangan` berubah (18:25 WIB); `kunci` tetap 18:23 WIB; status kembali `Periksa Bukti` | — |
| SPPI menandai `Selesai` | Status `Selesai`; notifikasi `proof_completed` terkirim ke pemilik | [proof-after-selesai-desktop.png](proof-after-selesai-desktop.png) |
| Pemilik mengirim ulang setelah `Selesai` | Ditolak dengan pesan `Bukti hanya dapat dikirim saat peminjaman berstatus Disetujui atau Perlu Perbaikan.`; status tetap `Selesai` | — |
| Notifikasi pemilik | `Bukti Pengembalian Perlu Perbaikan` dan `Peminjaman Selesai` tampil untuk booking 7 | [proof-notification-desktop.png](proof-notification-desktop.png) |

Pemeriksaan state setelah alur:

- `bookings.status` booking 7 = `Selesai`, `inspection_note` terisi.
- `booking_proofs` booking 7 = 2 baris (`ruangan`, `kunci`), `requires_replacement = 0`.
- `storage/app/private/booking-proofs/7` = 2 file; file ruangan lama sudah terhapus setelah penggantian.
- `notifications` booking 7 = `proof_revision_requested` dan `proof_completed`.

Catatan: pada 413, XAMPP lokal dengan `display_startup_errors=On` menampilkan satu baris peringatan PHP di atas halaman aplikasi. Itu berasal dari konfigurasi development XAMPP, bukan dari view 413; matikan `display_startup_errors` di lingkungan produksi.

## Bukti yang belum diperbarui pada putaran ini

Screenshot mobile berikut berasal dari putaran 27 November 2026 dan tidak diambil ulang sekarang. Diff `8297829..bf9369f` tidak menyentuh view/controller bukti (hanya pagination SPPI dan notifikasi), jadi tata letaknya belum berubah: [proof-form-mobile.png](proof-form-mobile.png), [proof-selesai-mobile.png](proof-selesai-mobile.png).

## Cara mengulang demo (untuk Maulida dan Reda)

1. Jalankan MySQL dan Apache XAMPP, lalu akses aplikasi lewat `http://127.0.0.1/sekata`.
2. Masuk sebagai `medkominfo@sekata.test`. Buka `/peminjaman/7` saat booking masih `Disetujui` tanpa bukti, unggah dua foto (maks 5 MB per foto), lalu kirim.
3. Masuk sebagai `sppi@sekata.test`. Buka booking 7, coba **Unduh foto**, lalu pilih **Minta perbaikan satu foto** → `ruangan` beserta catatan.
4. Masuk lagi sebagai pemilik. Hanya form ganti foto ruangan yang muncul; kirim foto pengganti. Foto kunci tidak berubah.
5. Masuk sebagai `sospol@sekata.test`, buka `/peminjaman/7` dan `/peminjaman/7/bukti/ruangan` untuk menunjukkan `403`.
6. Masuk sebagai SPPI, pilih **Selesai**, lalu cek halaman notifikasi pemilik.

Untuk mengulang dari awal, kembalikan booking 7 ke `Disetujui`, hapus dua baris `booking_proofs` booking 7 dan file di `storage/app/private/booking-proofs/7`, lalu hapus notifikasi booking 7. Jangan pakai `migrate:fresh` pada database yang ingin dipertahankan.

## Perintah verifikasi otomatis

```powershell
php artisan test
git diff --check
```

Hasil terakhir pada `bf9369f`: `Tests: 84 passed (898 assertions)`, `TEST_EXIT=0`, `DIFF_CHECK_EXIT=0`.
