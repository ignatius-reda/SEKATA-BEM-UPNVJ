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

1. Siapkan database uji terpisah `sekata_test` dan arahkan `DB_DATABASE=sekata_test` sementara di `.env` lokal. Bersihkan cache konfigurasi lalu **pastikan nama database aktif sudah benar-benar `sekata_test`** sebelum menjalankan `migrate:fresh`:

```bash
php artisan config:clear
php artisan db:show
```

Periksa baris `Database` pada output `php artisan db:show`. Baru setelah dipastikan mengarah ke `sekata_test` (bukan database operasional/harian), jalankan rebuild dan seeding:

```bash
php artisan migrate:fresh --seed --seeder=ExamSeeder
```

2. Di `app/Http/Controllers/BookingHistoryController.php` (sementara untuk pengukuran lokal saja, **jangan di-commit**), tambahkan `use Illuminate\Support\Facades\DB;` lalu ubah sementara method `index()` menjadi seperti berikut:

```php
DB::enableQueryLog();
DB::flushQueryLog();

// Percobaan 1: Booking::query()
// Percobaan 2: Booking::with('user')
$query = Booking::query();

if (! $request->user()->isAdmin()) {
    $query->where('user_id', $request->user()->id);
}

$bookings = $query->orderByDesc('created_at')
    ->orderByDesc('id')
    ->paginate(10);

view('peminjaman.index', ['bookings' => $bookings])->render();

$queries = DB::getQueryLog();
$listQueries = array_values(array_filter(
    $queries,
    fn (array $q) => ! str_contains($q['query'], '`notifications`')
));

dd([
    'commit' => trim((string) shell_exec('git rev-parse --short HEAD')),
    'database' => DB::connection()->getDatabaseName(),
    'percobaan' => 'TANPA with()',
    'url' => $request->fullUrl(),
    'akun' => $request->user()->email . ' (' . $request->user()->role . ')',
    'baris_tampil' => $bookings->count(),
    'total_data_db' => $bookings->total(),
    'total_query_controller_dan_view' => count($queries),
    'query_daftar_dan_relasi_saja' => count($listQueries),
    'daftar_sql' => array_column($queries, 'query'),
]);
```

3. **Percobaan 1 (tanpa `with()`):** jalankan `php artisan serve`, login sebagai `sppi@sekata.test` (`sppi123`), lalu buka `/peminjaman` (halaman 1, tanpa filter tambahan, `paginate(10)`). Catat hasilnya dan ambil screenshot (**12 query** daftar & relasi; **13 query** termasuk badge `notifications`).
4. **Percobaan 2 (dengan `with('user')`):** pertahankan akun, URL, filter, halaman, ukuran halaman, dan database `sekata_test` yang **sama persis**. Ubah hanya `$query = Booking::query();` menjadi `$query = Booking::with('user');` (dan label `percobaan`), simpan, lalu refresh halaman `/peminjaman` yang sama. Catat hasilnya dan ambil screenshot (**3 query** daftar & relasi; **4 query** termasuk badge `notifications`).
5. **Batalkan edit penghitung sementaranya saja setelah selesai** (hindari `git checkout --` agar tidak ikut membuang perubahan lokal lain yang mungkin sedang dikerjakan di `BookingHistoryController.php`):
   - Hapus kembali `use Illuminate\Support\Facades\DB;`, `DB::enableQueryLog()`, `DB::flushQueryLog()`, pemanggilan `->render()`, perhitungan `$queries`/`$listQueries`, dan `dd(...)`.
   - Pastikan method `index()` kembali memakai `Booking::with('user')` dan `return view('peminjaman.index', ['bookings' => $bookings]);`.
   - Verifikasi perubahannya dengan:

```bash
git diff app/Http/Controllers/BookingHistoryController.php
git status
```

Pastikan tidak ada lagi kode penghitung sementara yang tertinggal pada diff controller tersebut, lalu kembalikan `DB_DATABASE` di `.env` lokal ke database biasa bila sudah selesai dan jalankan `php artisan config:clear`.

## 4. Bukti Screenshot (`main` `d273924`)

### Percobaan 1: Tanpa `with()` (12 query daftar & relasi; 13 query termasuk badge layout)
![Hasil pengukuran query /peminjaman tanpa with()](query-peminjaman-without-with.png)

### Percobaan 2: Dengan `with('user')` (3 query daftar & relasi; 4 query termasuk badge layout)
![Hasil pengukuran query /peminjaman dengan with('user')](query-peminjaman-with-user.png)

*Catatan: kode penghitung sementara di `BookingHistoryController.php` sudah dihapus kembali setelah pengambilan bukti (`git status` bersih di `main`).*