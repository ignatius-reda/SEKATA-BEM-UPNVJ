# Bukti Pengukuran Query Halaman Daftar Peminjaman (`GET /peminjaman`)

- **PIC:** Adis Fawwaz Guspandi (`2510512055`)
- **Tanggal pengukuran:** 8 Desember 2026
- **Branch & commit yang diuji:** `main` (`d273924`)
- **Halaman target:** `GET /peminjaman` (`App\Http\Controllers\BookingHistoryController@index` dan `resources/views/peminjaman/index.blade.php`)

## 1. Kondisi Uji (Identik di Kedua Percobaan)

- **Database uji terpisah:** `sekata_test` (MySQL lokal, dibangun ulang memakai `ExamSeeder` tanpa menyentuh database harian).
- **Dataset:** 6 ruangan, 55 booking, 11 akun (1 admin SPPI dan 10 unit peminjam).
- **Akun login:** `sppi@sekata.test` (`admin`).
- **URL & halaman:** `http://127.0.0.1:8001/peminjaman` (halaman 1, tanpa filter tambahan, `paginate(10)`).
- **Jumlah pengajuan yang tampil:** 10 baris dari 55 total booking di database.
- **Perbedaan tunggal:** percobaan pertama memakai `Booking::query()` (tanpa `with()`), sedangkan percobaan kedua memakai `Booking::with('user')`.

## 2. Ringkasan Hasil dan Perbedaan Cakupan Hitungan

| Percobaan | Query daftar & relasi `user` saja | Total query controller + render view (termasuk badge) | Rincian query |
| --- | :---: | :---: | --- |
| Tanpa `with()` (`Booking::query()`) | **12** | **13** | 1 `COUNT(*)` pagination + 1 `SELECT` 10 booking + 10 lazy-load `users` (`WHERE id = ? LIMIT 1`) + 1 `COUNT(*)` badge `notifications` |
| Dengan `with('user')` (`Booking::with('user')`) | **3** | **4** | 1 `COUNT(*)` pagination + 1 `SELECT` 10 booking + 1 eager-load `users` (`WHERE id IN (2..11)`) + 1 `COUNT(*)` badge `notifications` |
| **Selisih (penghematan)** | **-9 query (12 -> 3)** | **-9 query (13 -> 4)** | 10 query lazy-load `users` digabung menjadi 1 query `WHERE id IN (...)` |

**Penjelasan cakupan hitungan:**
- `DB::enableQueryLog()` dan `DB::flushQueryLog()` dinyalakan di awal `BookingHistoryController::index()`.
- `view('peminjaman.index', ['bookings' => $bookings])->render()` dipanggil sebelum membaca `DB::getQueryLog()` agar akses relasi `$booking->user->unit_name` di Blade dan View Composer `layouts.app` benar-benar tereksekusi dalam request web tersebut.
- Query session dan autentikasi middleware yang berjalan sebelum masuk controller tidak ikut dihitung.
- Karena `layouts.app` menjalankan 1 query `COUNT(*)` pada tabel `notifications` untuk badge belum dibaca, hasil pengukuran dicatat dalam dua cakupan secara transparan:
  - **12 menjadi 3 query** jika hanya menghitung query daftar `bookings` dan relasi `user`.
  - **13 menjadi 4 query** jika 1 query badge `notifications` pada layout ikut dihitung.

## 3. Cara Mengulang Pengukuran

1. Siapkan database uji terpisah `sekata_test`, arahkan `DB_DATABASE=sekata_test` sementara di `.env` lokal, lalu bangun ulang datanya:
   ```bash
   php artisan config:clear
   php artisan migrate:fresh --seed --seeder=ExamSeeder