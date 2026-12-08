<p align="center">
  <img src="docs/assets/bem-upnvj.png" alt="BEM UPNVJ" width="88">
     
  <img src="docs/assets/gelora-juang.png" alt="Kabinet Gelora Juang" height="88">
</p>

<h1 align="center">SEKATA</h1>

<p align="center">
  <strong>Sekretariat Kita Tertata</strong><br>
  <em>Satu jadwal, satu kesepakatan.</em>
</p>

<p align="center">
  Secretariat booking and item deposits for BEM UPNVJ.<br>
  Web Programming Final Project - Information Systems - UPN "Veteran" Jakarta
</p>

<p align="center">
  <a href="#local-setup">Local setup</a> -
  <a href="#booking-workflow">Booking workflow</a> -
  <a href="#item-deposits">Item deposits</a> -
  <a href="#team-and-ownership">Team</a>
</p>

SEKATA helps BEM UPNVJ fields (*bidang*) and bureaus (*biro*) check the secretariat schedule, manage booking requests, and record item deposits. Biro SPPI reviews requests and return evidence. Borrowers can follow each request in their booking history.

## Features

| Feature | What users can do |
| --- | --- |
| Authentication and role-based access | Sign in with a borrower or SPPI account. SPPI pages require the admin role. |
| Jadwal Bersama | View the same week in the calendar grid or the day-by-day **Daftar** view. Move between weeks or select a date. |
| Booking requests | Borrower units and SPPI can submit requests for open slots. A borrower unit can edit or delete its own pending request before a decision or proof submission. |
| SPPI queue and decisions | Review pending requests, 10 per page, with the oldest first. Approve or reject with a required reason. SEKATA records the deciding account and time. |
| Booking history and details | SPPI can view all bookings. Borrowers can view their own bookings and see the current status, decision, and proof inspection notes. |
| Facilities | SPPI manages the facility catalog and can see the facilities on each request. Only the borrower unit that owns the request can add or remove facilities, and only while the request is **Menunggu**. |
| Return evidence | Upload private room and key photos. Authorized accounts can view or download them. SPPI can accept the evidence or request replacement of one photo. |
| Notifications | SPPI receives new-request notices. Borrowers receive decisions and proof inspection updates. Each recipient can filter unread notices and mark them as read. |
| SPPI summary | See the booking total, average, minimum, and maximum booking duration, and booking counts per room. |
| Item deposits | Record items with private photos, confirm collection, and remove collected records from the owner's list while SPPI retains access. |
| Shared layout | Bootstrap layout, green notification-bell button, collapsible desktop sidebar, and mobile drawer. |

### Development accounts

The default operational seeder (`php artisan db:seed`) creates one secretariat room (`Sekretariat BEM UPNVJ`) and 11 development accounts. Each seeded account uses `<email-prefix>123` as its default password:

| Account | Email | Password | Role |
| --- | --- | --- | --- |
| Biro SPPI | `sppi@sekata.test` | `sppi123` | Admin |
| Bidang Minat dan Bakat | `minatbakat@sekata.test` | `minatbakat123` | Borrower unit |
| Bidang Sosial dan Politik | `sospol@sekata.test` | `sospol123` | Borrower unit |
| Bidang Kemahasiswaan | `kemahasiswaan@sekata.test` | `kemahasiswaan123` | Borrower unit |
| Bidang PPPM | `pppm@sekata.test` | `pppm123` | Borrower unit |
| Bidang Lingkungan Masyarakat | `lingmas@sekata.test` | `lingmas123` | Borrower unit |
| Bidang Pengkeima | `pengkeima@sekata.test` | `pengkeima123` | Borrower unit |
| Bidang Ekraf | `ekraf@sekata.test` | `ekraf123` | Borrower unit |
| Biro Kesekretariatan | `kesekretariatan@sekata.test` | `kesekretariatan123` | Borrower unit |
| Biro Kebendaharaan | `kebendaharaan@sekata.test` | `kebendaharaan123` | Borrower unit |
| Biro Medkominfo | `medkominfo@sekata.test` | `medkominfo123` | Borrower unit |

To override all seeded passwords at once, set `SEED_USER_PASSWORD` in your local `.env` before seeding. Use these accounts for local development only. Rerunning the seeder updates the seeded accounts, including their passwords.

Pulling a seeder change does not update existing database passwords. To apply the account-specific passwords to a local development database, remove any `SEED_USER_PASSWORD` override, run `php artisan config:clear`, then `php artisan db:seed --class=DatabaseSeeder`. This resets the seeded accounts' passwords without deleting bookings or item deposits.

## Tech stack

![SEKATA tech stack: PHP, Laravel 12, Bootstrap 5, JavaScript, MySQL, Composer, and Vite 7](docs/assets/tech-stack.svg)

| Layer | Technology | Role |
| --- | --- | --- |
| Backend | PHP, Laravel 12 | Routing, sessions, validation, and application logic |
| Frontend | Bootstrap 5, JavaScript | Blade views, Bootstrap 5, custom CSS, and vanilla JavaScript |
| Database | MySQL | Local MySQL or MariaDB with InnoDB |
| Build | Composer, Vite 7 | PHP dependencies and frontend assets |

The shared screens use Bootstrap 5 from a CDN and external CSS in `public/css`. Internet access is required for Bootstrap and Google Fonts.

## Local setup

**Requirements.** PHP 8.2 or newer as allowed by `composer.json`, Composer, Git, MySQL or MariaDB, and [Node.js compatible with Vite 7](https://v7.vite.dev/guide/#scaffolding-your-first-vite-project) with npm. Enable the `pdo_mysql` PHP extension.

1. Clone the repository and install dependencies from its root, where `artisan` is located.

   ```powershell
   git clone https://github.com/ignatius-reda/SEKATA-BEM-UPNVJ.git
   cd SEKATA-BEM-UPNVJ
   composer install
   npm.cmd install
   ```

2. Create `.env` on the first setup and generate the application key. Keep an existing `.env` when updating a working copy.

   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```

3. Start MySQL or MariaDB. If you use XAMPP, start **MySQL** from its control panel. Create an empty database in phpMyAdmin and enter its connection details in `.env`.

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=sekata
   DB_USERNAME=root
   DB_PASSWORD=
   ```

   `sekata` is an example. **Each member can use a different local database name.** Set `DB_DATABASE` to the database you created and update the port and credentials for your installation. Commit migrations and `.env.example` so the team shares the same schema and setup template. Keep `.env`, local databases, and credentials out of Git.

4. Run migrations and seed the initial operational room and accounts, then build assets and start the app.

   ```powershell
   php artisan migrate --seed
   npm.cmd run build
   php artisan serve
   ```

   Open [http://127.0.0.1:8000](http://127.0.0.1:8000). Keep the development server running. For Vite-managed assets, run `npm.cmd run dev` in a second terminal. Edits to CSS in `public/css` only need a browser refresh; use Ctrl+F5 if cached styles persist.

### Exam and benchmark dataset (`ExamSeeder`)

Use `ExamSeeder` on a **separate test database** to try pagination, measure queries, and check summary calculations. The examples below use Git Bash.

1. Create a dedicated test database in phpMyAdmin, for example `sekata_test`. Set `DB_DATABASE=sekata_test` in your local `.env`, then clear cached configuration and check the active database.

   ```bash
   php artisan config:clear
   php artisan tinker --execute='dump(DB::selectOne("SELECT DATABASE() AS db")->db);'
   ```

2. Check that the output names the test database before you rebuild it. The rebuild drops all tables in the active database. Seed the exam dataset and the facility choices.

   ```bash
   php artisan migrate:fresh --seed
   php artisan db:seed --class=ExamSeeder
   php artisan db:seed --class=FacilitySeeder
   ```

3. Before creating any bookings by hand, check for **55 bookings, 6 rooms, 11 accounts, and 9 pending requests**. Run `ExamSeeder` again and check that the counts stay the same. The dataset includes private sample proof images. To see page 2 of the SPPI queue, create two additional pending requests in separate open slots.

   ```bash
   php artisan tinker --execute='dump(App\Models\Booking::count(), App\Models\Room::count(), App\Models\User::count(), App\Models\Booking::where("status", "Menunggu")->count());'
   php artisan serve --port=8001 --no-reload
   ```

4. Open [the demo server](http://127.0.0.1:8001). Use separate browser profiles for SPPI, the borrower, and a different borrower unit when testing access. When finished, stop the server, restore the previous `DB_DATABASE`, and run `php artisan config:clear`.

The **Local setup** examples use PowerShell on Windows. In Git Bash, macOS, or Linux, use `cp .env.example .env` and `npm` in place of `Copy-Item` and `npm.cmd`.

### After pulling changes

Protect local changes first. Fetch and integrate `origin/main` into your own feature branch, resolving conflicts without restoring obsolete routes or shared files. Run `php artisan migrate` when the update includes migrations. Run `composer install` or `npm.cmd install` when the respective dependency files change, then rebuild Vite-managed assets if needed. Your local database name stays in `.env`. Do not use `migrate:fresh` for routine updates: it drops existing tables and their data.

## Booking workflow

| Step | Who | What happens |
| --- | --- | --- |
| 1. Check and request | Borrower unit or SPPI | Open **Pengajuan Booking**, choose an open WIB slot, and submit the activity description and PIC details. The request starts at **Menunggu** and holds the slot against overlapping requests. Adjacent slots are allowed. |
| 2. Select facilities | Borrower unit that owns the request | Add or remove facilities from the booking detail while the request is **Menunggu**. |
| 3. Record a decision | SPPI | Review the request and its facilities, then enter a reason. The booking becomes **Disetujui** or **Ditolak**, and the facility list becomes read-only. Rejection frees the slot. |
| 4. Submit return evidence | Booking owner | After using the room, send two private photos (cleaned room and returned key). The booking moves to **Periksa Bukti**. |
| 5. Verify the return | SPPI | Mark the booking **Selesai** or request **Perlu Perbaikan** with a note. The owner can replace the requested photo and keep the other photo. |

Requests made by SPPI follow the same queue and slot checks. The SPPI account can approve its own pending request and must enter a reason. After a decision, the booking remains accessible in **Riwayat Pengajuan**.

### Data model

Borrowers can edit or permanently delete their own pending request from its detail page. Both operations lock the room and recheck ownership and status in a transaction. Editing checks for overlaps again. Deletion requires confirmation and is allowed only before the request has decision metadata or proof records. Deletion also removes notifications and facility assignments linked to the booking.

| Entity | Purpose |
| --- | --- |
| `users` | Unit names, unit types, and `admin` or `unit` roles. |
| `rooms` | The secretariat room. `ExamSeeder` adds five more rooms to the test dataset. |
| `bookings` | Room, date, start and end time, activity, PIC, current status, and decision or inspection fields. |
| `booking_proofs` | Private `ruangan` and `kunci` uploads. The timestamp records when the server received the upload. |
| `facilities` and `booking_facility` | Facility catalog and many-to-many links between bookings and facilities. |
| `notifications` | Booking notices, their recipients, and read times. |
| `item_deposits` | Owner, depositor, item, deposit date, collection time, and owner archive time. |
| `item_deposit_photos` | Private photos linked to deposits. |

## Item deposits

Item deposits are separate from room bookings and do not reserve calendar slots. SPPI monitors deposits without approving them.

| Action | Borrower account | SPPI |
| --- | --- | --- |
| Record a deposit with 1 to 5 photos | Own unit | No |
| View records and private photos | Own unit | All units |
| Confirm collection | Own unit, while Dititipkan | No |
| Remove a collected record from the owner's list | Own unit, after Diambil | Can view the archived record |

Open **Penitipan Barang** at `/penitipan` using a borrower account. Enter the depositor name, deposit date, item name and description, then choose 1 to 5 JPG or PNG photos, each up to 5 MB. Preview the photos before submitting. Each saved card shows a photo preview and opens the full record with **Lihat detail**.

After collecting the items, the owner selects **Tandai sudah diambil** and confirms. The server records the collection time and changes the status from **Dititipkan** to **Diambil**. The record identifies the unit account that confirmed collection.

Use **Hapus dari daftar** after collection to archive the deposit from the owner's list. SPPI retains access to the record and photos.

Photos use private storage and require an authorized account. Set PHP's `upload_max_filesize` to allow 5 MB per photo. Set `post_max_size` above 25 MB to allow five photos plus the rest of the form.

## Testing

```powershell
php artisan test
node --test tests/sidebar.test.cjs
git diff --check
```

Laravel feature tests use an in-memory SQLite database configured in `phpunit.xml`. They cover calendar navigation and agenda links, booking validation and decisions, queue pagination, facility management, proof access and downloads, notifications, item deposits, summary calculations, and repeated seeding. The Node.js tests cover sidebar state, persistence, and blocked browser storage.

For a browser walkthrough, use the test dataset and try a valid booking, a conflicting request, an SPPI decision, and a proof review. See the [return evidence test notes](docs/evidence/proof-verification-2510512127.md) for manual upload and download checks. Use MySQL to test requests that run at the same time.

In the browser benchmark on commit `d273924`, SPPI opened page 1 of `/peminjaman` with 10 bookings from a dataset of 55. Adding `with('user')` reduced the queries for the list and borrower relation from 12 to 3. The total fell from 13 to 4 when the notification badge query was included. The count starts at the controller and ends after the view renders.

## Team and ownership

| Member | Feature and responsibilities | Branch |
| --- | --- | --- |
| Hafiz Muhammad Shahzaib (`2510512901`) | **Team lead.** Coordinate the team and maintain login, permissions, the shared database schema, model casts, seeders, and the SPPI summary. | `feature/2510512901-auth-foundations` |
| Ignatius Gavrilla Reda (`2510512020`) | **Reviewer and integrator.** Maintain the paginated SPPI queue, decisions, booking history, item deposits, and collapsible sidebar. Coordinate integration tests and reporting. | `feature/2510512020-sppi-decisions`, `feature/2510512020-sppi-pagination`, `feature/2510512020-item-deposits`, `feature/2510512020-collapsible-sidebar`, `feature/2510512020-booking-integration` |
| Maulida Nabil Alifah (`2510512138`) | **Calendar and booking requests.** Maintain the weekly calendar, date picker, and agenda view. Support booking submissions from borrower units and SPPI, including checks for overlapping slots. | `feature/2510512138-calendar-booking`, `feature/2510512138-calendar-agenda`, `feature/2510512138-sppi-booking` |
| Adis Fawwaz Guspandi (`2510512055`) | **Status notifications and query measurement.** Maintain the notification service, recipient list, unread badge, and mark-as-read action. Measure booking-list queries before and after eager loading. | `feature/2510512055-status-notifications` |
| Muhammad Raehansyah (`2510512127`) | **Return evidence.** Maintain two-photo upload, private viewing and download, SPPI inspection, and single-photo replacement. Document file size and access tests. | `feature/2510512127-proof-verification` |
| Naila Izzatul Kamilah (`2510512101`) | **Booking details and facilities.** Maintain the owner/admin detail page and facility catalog. Enforce the booking owner's permission to change facilities while the request is pending. | `feature/2510512101-detail-history-qa`, `feature/2510512101-facility-permissions` |

### Pull requests

1. Work on `feature/<NIM>-<feature-name>`. Protect local work and integrate the latest `origin/main` before requesting review.
2. Test the submitted scope, inspect desktop/mobile UI where relevant, and remove replaced or duplicate code. Preserve other members' routes and shared components.
3. Push your feature branch and open a PR targeting `main`. Describe the change, actual test results, screenshots for visible changes, and remaining dependencies. Use a Draft PR while required checks or dependencies are unresolved.
4. Ask a teammate to review the PR and record an approval if the changes pass review. Address feedback on the same branch. Reda merges approved PRs into `main`.

<p align="center">
  <sub>BEM UPNVJ - Kabinet Gelora Juang</sub>
</p>
