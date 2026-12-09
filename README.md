# Engineering Docs — RayonKita (Sistem Manajemen Kegiatan Rayon & Karakter Siswa)

Dokumen ini disusun mengikuti **Template Engineering Docs** Notion berdasarkan kondisi source code aktual aplikasi Laravel **RayonKita**. Setiap fitur di bawah dapat disalin langsung menjadi halaman terpisah di Notion.

---

## Daftar Fitur Aplikasi

1. **Fitur 1 — Autentikasi Satu Pintu, Redirect Role & Logout**
2. **Fitur 2 — Profil Akun & Ganti Password Mandiri**
3. **Fitur 3 — Dashboard Statistik Admin, PS & Siswa**
4. **Fitur 4 — Manajemen Periode Jurnal Karakter (Admin)**
5. **Fitur 5 — Pengisian & Rekap Jurnal Karakter + Navigasi Periode (Siswa)**
6. **Fitur 6 — Direktori Rayon Read-Only (Admin)**
7. **Fitur 7 — Pencatatan & Notifikasi Keterlambatan (PS & Siswa)**
8. **Fitur 8 — Manajemen & Tampilan Jadwal Piket Rayon Senin–Jumat (PS & Siswa)**
9. **Fitur 9 — Export Laporan Statistik Pembiasaan & Infak ke Excel (Admin)**

---

# Fitur 1: Autentikasi Satu Pintu, Redirect Role & Logout

## Objective

Menyediakan halaman login satu pintu untuk seluruh peran (`admin`, `ps`, `siswa`) tanpa registrasi publik, mengarahkan pengguna otomatis ke dashboard sesuai perannya, serta menyediakan logout yang membatalkan sesi secara aman.

## Acceptance Criteria

- [x] Pengunjung yang belum login dapat mengakses `/` dan `/login` dan mendapat status `200`.
- [x] Pengunjung yang sudah login otomatis diarahkan ke `dashboard` (yang mengarahkan ke `{role}.dashboard`).
- [x] Endpoint `POST /login` dilindungi rate limiter `throttle:10,1` dan memvalidasi `email` serta `password`.
- [x] Jika kredensial salah, sistem mengembalikan error pada field `email` (`Email atau password salah.`) dan mempertahankan input `email`.
- [x] Logout (`POST /logout`) menginvalidasi session dan me-regenerate CSRF token.
- **Out of scope:** Registrasi mandiri dan reset password via email.

---

## Table

- **Table name:** `tb_users`, `sessions`, `password_reset_tokens`
- **Model:** `App\Models\User`
- **Migration:** `0001_01_01_000000_create_users_table.php`, `2026_12_07_043312_create_tb_rayons_table.php` (FK `rayon_id`)
- **Relasi:** `User::rayon()` (`belongsTo(Rayon::class, 'rayon_id')`), `User::rayonBinaan()` (`hasMany(Rayon::class, 'ps_id')`).
- **Kolom utama `tb_users`:**

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | `bigint` PK | Tidak | Auto | Primary key |
| `name` | `string(255)` | Tidak | - | Nama lengkap pengguna |
| `email` | `string(255)` Unique | Tidak | - | Kredensial login (`@gmail.com`) |
| `password` | `string(255)` | Tidak | - | Hash bcrypt (`casts(): ['password' => 'hashed']`) |
| `role` | `enum('admin','ps','siswa')` | Tidak | - | Peran pengguna (di-index bersama `rayon_id`) |
| `rayon_id` | `foreignId` FK | Ya | `NULL` | Diisi untuk `siswa`, `NULL` untuk `admin`/`ps` (`nullOnDelete`) |

## Controller & Route

- **Controller:** `App\Http\Controllers\AuthController` (`showLogin`, `login`, `logout`)
- **Middleware:** `guest`, `auth`, dan alias `role` (`App\Http\Middleware\RoleMiddleware` terdaftar di `bootstrap/app.php`)
- **Route:**
  - `GET /` -> `home` (`guest`)
  - `GET /login` -> `login` (`guest`)
  - `POST /login` -> `login.authenticate` (`guest`, `throttle:10,1`)
  - `POST /logout` -> `logout` (`auth`)
  - `GET /dashboard` -> `dashboard` (`auth`, redirect ke `route(auth()->user()->role . '.dashboard')`)
- **Validasi (`login`):** `email` (`required|email`), `password` (`required|string`).
- **Hak akses:** Guest untuk login; user terautentikasi (`auth`) untuk logout dan `/dashboard`.

## View (Blade)

- `resources/views/login.blade.php` — halaman login split-panel dengan kartu fitur, input `email` & `password`, checkbox `remember`, dan pesan error/flash.

## Flow

1. User membuka `/` atau `/login`.
2. User mengisi `email`, `password`, dan opsional `remember`, lalu submit ke `POST /login`.
3. `AuthController@login` memvalidasi input dan memanggil `Auth::attempt($credentials, $request->boolean('remember'))`.
4. Jika berhasil, session di-regenerate dan user diarahkan ke `route($request->user()->role . '.dashboard')`.
5. Saat logout (`POST /logout`), sesi diinvalidasi, CSRF token di-regenerate, dan user diarahkan kembali ke `login`.

## Code

```php
if (! Auth::attempt($credentials, $request->boolean('remember'))) {
    return back()
        ->withErrors(['email' => 'Email atau password salah.'])
        ->onlyInput('email');
}

$request->session()->regenerate();

return redirect()
    ->route($request->user()->role . '.dashboard')
    ->with('success', 'Berhasil masuk ke akun.');
```

---

## Edge Cases

- **Percobaan login berulang kali (brute-force):** Dibatasi oleh middleware `throttle:10,1` pada `POST /login`.
- **User mencoba mengakses route milik role lain:** `RoleMiddleware` memeriksa `in_array($user->role, $roles, true)` dan mengembalikan `403`.

## Testing

- Akses `GET /` sebagai guest -> `200 OK` dan menampilkan form mengarah ke `route('login.authenticate')`.
- Akses `GET /` sebagai user terautentikasi -> redirect ke `route('dashboard')`.
- Submit form login kosong -> redirect dengan error validasi `email` dan `password`.

## Deployment

- Pastikan `AdminSeeder` dan `RayonSeeder` sudah dijalankan agar akun `admin@gmail.com`, 40 PS, dan 400 siswa tersedia di `tb_users`.

## Changelog & Catatan

- Seluruh email akun pada `AdminSeeder`, `RayonSeeder`, dan `tb_users` diseragamkan ke domain `@gmail.com`.
- Tiga ikon fitur pada `login.blade.php` diperbarui menggunakan inline SVG.

## Definition of Done

- [x] Login satu pintu, rate limiting, `RoleMiddleware`, dan logout berjalan konsisten untuk 3 role.

---

# Fitur 2: Profil Akun & Ganti Password Mandiri

## Objective

Menyediakan halaman profil untuk setiap pengguna yang sudah login agar dapat melihat informasi akun (beserta info rayon/keterlambatan untuk siswa atau rayon binaan untuk PS) dan memperbarui password sendiri.

## Acceptance Criteria

- [x] Seluruh role (`admin`, `ps`, `siswa`) dapat mengakses `/profil`.
- [x] Siswa melihat informasi rayon, pembimbing siswa, dan total keterlambatan; PS melihat daftar rayon binaan beserta jumlah siswanya.
- [x] Ganti password memvalidasi `current_password`, panjang `password` minimal 6 karakter, dan konfirmasi `password_confirmation`.
- [x] Footer aplikasi (`rk-footer`) hanya ditampilkan pada halaman profil (`request()->routeIs('profile')`).
- **Out of scope:** Mengubah nama/email/role sendiri dan reset password siswa oleh admin/PS.

---

## Table

- **Table name:** `tb_users`, `tb_rayons`, `tb_keterlambatans`
- **Model:** `App\Models\User`, `App\Models\Rayon`, `App\Models\Keterlambatan`
- **Migration:** `0001_01_01_000000_create_users_table.php`, `2026_12_07_043312_create_tb_rayons_table.php`, `2026_12_07_043316_create_tb_keterlambatans_table.php`
- **Relasi:** `User::rayon.ps` (siswa), `User::rayonBinaan` dengan `withCount('siswas')` (PS), `User::keterlambatans` (siswa).

## Controller & Route

- **Controller:** `App\Http\Controllers\ProfileController` (`show`, `updatePassword`)
- **Route (middleware `auth`):**
  - `GET /profil` -> `profile`
  - `PUT /profil/password` -> `profile.password`
- **Validasi (`updatePassword`):**
  - `current_password`: `required|current_password`
  - `password`: `required|string|min:6|confirmed`
- **Hak akses:** Semua user terautentikasi (`auth`).

## View (Blade)

- `resources/views/profile.blade.php` (extends `layouts.app`) — kartu profil, ringkasan info per role, form ganti password, serta footer khusus halaman profil dari `resources/views/layouts/app.blade.php`.

## Flow

1. User membuka `/profil` dari bagian bawah sidebar.
2. `ProfileController@show` memuat relasi sesuai role (`rayon.ps` untuk siswa, `rayonBinaan` untuk PS).
3. User mengisi password saat ini, password baru, dan konfirmasi password, lalu submit `PUT /profil/password`.
4. Controller memvalidasi `current_password`, meng-hash password baru dengan `Hash::make()`, dan mengembalikan pesan sukses.

## Code

```php
$validatedData = $request->validate([
    'current_password' => ['required', 'current_password'],
    'password' => ['required', 'string', 'min:6', 'confirmed'],
]);

$request->user()->update([
    'password' => Hash::make($validatedData['password']),
]);
```

---

## Edge Cases

- **Siswa belum memiliki `rayon_id`:** View memakai null-safe operator (`$user->rayon?->nama_rayon ?? '-'`).
- **Footer pada halaman non-profil:** Disembunyikan dengan `@if (request()->routeIs('profile'))` di `layouts/app.blade.php`.

## Testing

- Submit password baru dengan `current_password` salah -> gagal validasi dan password tidak berubah.
- Submit password baru valid -> hash diperbarui dan user bisa login menggunakan password baru.

## Deployment

- Pastikan aset CSS Vite (`npm run build`) sudah dikompilasi agar styling `.rk-footer` termuat.

## Changelog & Catatan

- Footer aplikasi dipindahkan kondisinya agar hanya tampil di halaman `/profil` untuk semua role.

## Definition of Done

- [x] Halaman profil per role, validasi ganti password, dan footer khusus profil berjalan.

---

# Fitur 3: Dashboard Statistik Admin, PS & Siswa

## Objective

Menyajikan ringkasan statistik dan aktivitas utama yang disesuaikan dengan peran masing-masing: statistik agregat rayon/pembiasaan/infak/keterlambatan untuk Admin, monitoring binaan untuk PS, dan progres 3 jurnal terbaru + jadwal piket untuk Siswa.

## Acceptance Criteria

- [x] **Admin (`/admin/dashboard`):** menampilkan total rayon, total siswa, total PS, total jurnal `confirmed`, filter `jurnal_id` & `rayon_id`, statistik pembiasaan, peringkat infak per rayon (`asc`/`desc`), dan statistik keterlambatan per rayon (`asc`/`desc`).
- [x] **PS (`/ps/dashboard`):** menampilkan daftar rayon binaan, total siswa binaan, total keterlambatan, total nominal infak, statistik pembiasaan rayon binaan, dan statistik progres per siswa binaan (dengan filter `jurnal_id`).
- [x] **Siswa (`/siswa/dashboard`):** menampilkan rayon & nama PS, jumlah notifikasi keterlambatan belum dibaca, maksimal **3 kartu jurnal `confirmed` terbaru** beserta persentase progres, serta jadwal piket rayon (Senin–Jumat).
- **Out of scope:** Pengisian jurnal atau pencatatan keterlambatan langsung dari halaman dashboard.

---

## Table

- **Table name:** `tb_users`, `tb_rayons`, `tb_periodes`, `tb_pembiasaans`, `tb_jurnals`, `tb_keterlambatans`, `tb_jadwal_pikets`
- **Model:** `User`, `Rayon`, `Jurnal`, `Pembiasaan`, `JurnalIsian`, `Keterlambatan`, `JadwalPiket`
- **Migration:** Seluruh migration utama `2026_12_07_043312` s.d. `2026_12_07_043631`.

## Controller & Route

- **Controller:** `App\Http\Controllers\DashboardController` (`admin`, `ps`, `siswa`)
- **Route:**
  - `GET /admin/dashboard` -> `admin.dashboard` (`auth`, `role:admin`)
  - `GET /ps/dashboard` -> `ps.dashboard` (`auth`, `role:ps`)
  - `GET /siswa/dashboard` -> `siswa.dashboard` (`auth`, `role:siswa`)
- **Hak akses:** Terisolasi per role melalui `RoleMiddleware`.

## View (Blade)

- `resources/views/admin/dashboard.blade.php`
- `resources/views/ps/dashboard.blade.php`
- `resources/views/siswa/dashboard.blade.php`

## Flow

1. User diarahkan ke dashboard sesuai role masing-masing.
2. Pada Dashboard Siswa, controller mengambil 3 jurnal `confirmed` terbaru (`orderByDesc('tanggal_mulai')->orderByDesc('id')->limit(3)`), membalik urutannya (`reverse()`), lalu menghitung `terisi / totalTarget` untuk progress bar.
3. Pada Dashboard Admin & PS, query `LEFT JOIN` ke `tb_jurnals` dan `tb_keterlambatans` menghitung agregat sesuai filter `jurnal_id`, `rayon_id`, dan arah pengurutan.

## Code

```php
$jurnals = Jurnal::confirmed()
    ->orderByDesc('tanggal_mulai')
    ->orderByDesc('id')
    ->limit(3)
    ->get()
    ->reverse()
    ->values();
```

---

## Edge Cases

- **PS belum memegang rayon binaan (`empty($rayonIds)`):** Query di-guard dengan `whereRaw('1 = 0')` dan nilai `0` agar tidak menghasilkan error SQL `IN ()`.
- **Siswa memiliki lebih dari 3 jurnal:** Jurnal ke-4 dst. tidak tampil di kartu dashboard, tetapi tetap dapat diakses melalui navigasi minggu di halaman Rekap Jurnal Karakter.

## Testing

- Akses dashboard antar role (mis. siswa membuka `/admin/dashboard`) -> mendapat `403`.
- Filter `jurnal_id` dan `rayon_id` di Admin mengembalikan angka agregat yang sesuai.

## Deployment

- Tidak ada konfigurasi khusus selain database termigrasi.

## Changelog & Catatan

- Kartu jadwal piket di dashboard siswa mengikuti `JadwalPiket::HARI` (Senin–Jumat).

## Definition of Done

- [x] Ketiga dashboard role menampilkan metrik dan filter sesuai hak aksesnya.

---

# Fitur 4: Manajemen Periode Jurnal Karakter (Admin)

## Objective

Memungkinkan Admin membuat, mengubah, mengonfirmasi (`confirm`), dan menghapus periode jurnal karakter mingguan dengan pencegahan bentrok rentang tanggal.

## Acceptance Criteria

- [x] Admin dapat melihat daftar seluruh periode jurnal beserta status konfirmasinya.
- [x] Pembuatan & pembaruan jurnal memvalidasi `nama`, `tanggal_mulai`, dan `tanggal_akhir >= tanggal_mulai`.
- [x] Sistem menolak pembuatan/pembaruan jika rentang `[tanggal_mulai, tanggal_akhir]` bertabrakan dengan periode jurnal lain.
- [x] Aksi `confirm` mengubah `is_confirmed = true` dan mengisi `confirmed_at` sehingga jurnal tampil untuk siswa; jurnal yang sudah di-confirm tidak bisa di-confirm ulang.
- [x] Admin dapat menghapus periode jurnal (`destroy`).
- **Out of scope:** Membatalkan status `is_confirmed` kembali ke `false`.

---

## Table

- **Table name:** `tb_periodes`
- **Model:** `App\Models\Jurnal`
- **Migration:** `2026_12_07_043313_create_tb_periodes_table.php`
- **Relasi:** `Jurnal::creator()` (`belongsTo(User::class, 'created_by')`), `Jurnal::isians()` (`hasMany(JurnalIsian::class, 'periode_id')`).
- **Kolom `tb_periodes`:**

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | `bigint` PK | Tidak | Auto | Primary key |
| `nama` | `string(255)` | Tidak | - | Nama periode jurnal (mis. `Minggu 1`) |
| `tanggal_mulai` | `date` | Tidak | - | Tanggal awal periode (di-index) |
| `tanggal_akhir` | `date` | Tidak | - | Tanggal akhir periode |
| `is_confirmed` | `boolean` | Tidak | `false` | Penanda tampil di siswa & PS |
| `confirmed_at` | `timestamp` | Ya | `NULL` | Waktu dikonfirmasi |
| `created_by` | `foreignId` FK | Tidak | - | Referensi ke `tb_users.id` (`restrictOnDelete`) |

## Controller & Route

- **Controller:** `App\Http\Controllers\JurnalController` (`adminIndex`, `adminStore`, `adminUpdate`, `confirm`, `destroy`)
- **Route (`['auth', 'role:admin']`, prefix `admin.`):**
  - `GET /admin/jurnal` -> `admin.jurnal.index`
  - `POST /admin/jurnal` -> `admin.jurnal.store`
  - `PUT /admin/jurnal/{id}` -> `admin.jurnal.update`
  - `PATCH /admin/jurnal/{id}/confirm` -> `admin.jurnal.confirm`
  - `DELETE /admin/jurnal/{id}` -> `admin.jurnal.destroy`
- **Validasi:** `nama` (`required|string|max:100`), `tanggal_mulai` (`required|date`), `tanggal_akhir` (`required|date|after_or_equal:tanggal_mulai`).

## View (Blade)

- `resources/views/admin/jurnal/index.blade.php` — form tambah periode jurnal, tabel daftar periode, modal edit, dan tombol konfirmasi/hapus.

## Flow

1. Admin membuka `/admin/jurnal`, mengisi nama periode, tanggal mulai, dan tanggal akhir.
2. Controller mengecek overlap tanggal terhadap baris `tb_periodes` lain.
3. Jika tidak bentrok, periode disimpan dengan `is_confirmed = false`.
4. Admin menekan tombol Confirm (`PATCH /admin/jurnal/{id}/confirm`) agar periode mulai muncul di halaman siswa.

## Code

```php
$bentrok = Jurnal::query()
    ->where('tanggal_mulai', '<=', $validatedData['tanggal_akhir'])
    ->where('tanggal_akhir', '>=', $validatedData['tanggal_mulai'])
    ->exists();
```

---

## Edge Cases

- **Menghapus periode jurnal yang sudah memiliki isian siswa:** Cascade foreign key pada `tb_jurnals.periode_id` akan ikut menghapus seluruh isian pada periode tersebut.

## Testing

- Buat periode dengan rentang tanggal tumpang tindih -> ditolak dengan error pada `tanggal_mulai`.
- Confirm periode dua kali -> request kedua ditolak dengan flash `error`.

## Deployment

- Pastikan tabel `tb_periodes` sudah termigrasi.

## Changelog & Catatan

- Placeholder `Contoh: Minggu 1` dipertahankan pada form pembuatan jurnal Admin.

## Definition of Done

- [x] CRUD periode jurnal, validasi anti-bentrok tanggal, dan alur konfirmasi berfungsi.

---

# Fitur 5: Pengisian & Rekap Jurnal Karakter + Navigasi Periode (Siswa)

## Objective

Memungkinkan siswa melihat rekap pembiasaan harian & mingguan pada periode tertentu, mengisi laporan pelaksanaan (beserta detail berjamaah, saksi, atau nominal infak), serta berpindah antar periode menggunakan tombol **Minggu Sebelumnya** dan **Minggu Selanjutnya** (termasuk jurnal lama yang tidak tampil di 3 kartu Dashboard).

## Acceptance Criteria

- [x] Siswa hanya dapat melihat dan mengisi jurnal yang berstatus `is_confirmed = true`.
- [x] Halaman menampilkan status kelengkapan (`LENGKAP` / `BELUM LENGKAP`), tabel pembiasaan harian per tanggal dalam rentang periode, dan tabel pembiasaan mingguan.
- [x] Navigasi **← Minggu Sebelumnya** (`$previousJurnal`) dan **Minggu Selanjutnya →** (`$nextJurnal`) berdasarkan urutan `tanggal_mulai` dan `id`; tombol dinonaktifkan (`disabled`, `cursor-not-allowed`) jika berada di ujung paling lama atau paling baru.
- [x] Pembiasaan ber-detail (`has_detail = true`, seperti `Salat Malam`) menyimpan sub-isian `berjamaah` (`Ya`, `Ya, Masbuk`, `Tidak`).
- [x] Pembiasaan non-infak tanpa detail mewajibkan `jenis_saksi` dan `nama_saksi` (tanpa angka, kecuali jika saksi = `Orang Tua`).
- [x] Pembiasaan berkode `infak` maksimal 1 laporan per jurnal (terkunci setelah diisi) dengan `nominal` dan saksi.
- **Out of scope:** Mengubah laporan infak setelah tersimpan dan mengunggah foto bukti kegiatan.

---

## Table

- **Table name:** `tb_jurnals`, `tb_pembiasaans`, `tb_periodes`
- **Model:** `App\Models\JurnalIsian`, `App\Models\Pembiasaan`, `App\Models\Jurnal`
- **Migration:** `2026_12_07_043314_create_tb_pembiasaans_table.php`, `2026_12_07_043315_create_tb_jurnals_table.php`
- **Relasi:** `JurnalIsian::user()`, `JurnalIsian::jurnal()` (`periode_id`), `JurnalIsian::pembiasaan()`.
- **Kolom `tb_jurnals`:**

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `user_id` | `foreignId` FK | Tidak | - | Siswa pengisi (`cascadeOnDelete`) |
| `periode_id` | `foreignId` FK | Tidak | - | Periode jurnal (`cascadeOnDelete`) |
| `pembiasaan_id` | `foreignId` FK | Tidak | - | Pembiasaan (`cascadeOnDelete`) |
| `tanggal` | `date` | Tidak | - | Tanggal pelaksanaan (harus di dalam rentang periode) |
| `melaksanakan` | `boolean` | Tidak | - | Status pelaksanaan (`Ya` / `Tidak`) |
| `detail_isian` | `json` | Ya | `NULL` | Menyimpan `{"berjamaah": "..."}` jika `has_detail = true` |
| `jenis_infak` | `enum('pagi_berbagi','infak_masjid')` | Ya | `NULL` | Terisi khusus kode `infak` |
| `nominal` | `decimal(12,2)` | Ya | `NULL` | Nominal infak |
| `jenis_saksi` | `enum('Guru','Teman','Orang Tua','Lainnya')` | Ya | `NULL` | Wajib jika melaksanakan (selain `has_detail`) |
| `nama_saksi` | `string(255)` | Ya | `NULL` | Wajib tanpa angka jika `jenis_saksi != 'Orang Tua'` |

## Controller & Route

- **Controller:** `App\Http\Controllers\JurnalController` (`index`, `store`, `simpanInfak`)
- **Route (`['auth', 'role:siswa']`, prefix `siswa.`):**
  - `GET /siswa/jurnal` -> `siswa.jurnal.index` (menerima query `?jurnal_id=`)
  - `POST /siswa/jurnal` -> `siswa.jurnal.store`
- **Validasi (`store` & `simpanInfak`):**
  - `jurnal_id` (`required|integer|exists:tb_periodes,id`, harus `confirmed`), `pembiasaan_id` (`required|integer|exists:tb_pembiasaans,id`), `tanggal` (`required|date` dalam rentang `[tanggal_mulai, tanggal_akhir]`), `melaksanakan` (`required|boolean`).
  - `nama_saksi`: `regex:/^[^\d]+$/u` (tidak boleh mengandung angka).

## View (Blade)

- `resources/views/siswa/jurnal/index.blade.php` — header rekap + tombol navigasi minggu, toggle rincian pembiasaan, tabel matriks harian, tabel mingguan, serta modal input harian/mingguan/infak.

## Flow

1. Siswa membuka `/siswa/jurnal` (atau klik kartu jurnal dari Dashboard Siswa).
2. `JurnalController@index` menentukan `$selectedJurnal`, mencari `$previousJurnal` & `$nextJurnal` (`confirmed`), lalu mengambil seluruh `JurnalIsian` milik siswa pada periode tersebut dan menghitung `$statusLengkap`.
3. Siswa dapat berpindah ke minggu lebih lama/baru lewat tombol navigasi di header, atau klik tombol `+` / ubah pada sel pembiasaan untuk membuka modal dan mengirim `POST /siswa/jurnal`.

## Code

```php
$previousJurnal = Jurnal::confirmed()
    ->where(function ($query) use ($selectedJurnal) {
        $query->where('tanggal_mulai', '<', $selectedJurnal->tanggal_mulai)
            ->orWhere(function ($q) use ($selectedJurnal) {
                $q->where('tanggal_mulai', $selectedJurnal->tanggal_mulai)
                    ->where('id', '<', $selectedJurnal->id);
            });
    })
    ->orderByDesc('tanggal_mulai')
    ->orderByDesc('id')
    ->first();
```

---

## Edge Cases

- **Belum ada jurnal yang di-confirm (`$selectedJurnal === null`):** Script di `@push('scripts')` menggunakan null-safe operator `$selectedJurnal?->tanggal_mulai?->toDateString() ?? ''` agar halaman tidak melempar error `Attempt to read property "tanggal_mulai" on null`.
- **Tanggal di luar rentang periode atau infak dikirim ulang:** Ditolak dengan redirect flash `error`.
- **Constraint unik infak (`uq_jurnal_infak`):** Dicegah di aplikasi sebelum insert dan ditangani oleh `UniqueConstraintViolationException`.

## Testing

- Render `/siswa/jurnal` saat belum ada jurnal `confirmed` -> tampil empty state tanpa error 500.
- Navigasi dari jurnal terbaru ke jurnal sebelumnya dan kembali lagi -> tombol `disabled` muncul tepat di batas terlama & terbaru.
- Input `nama_saksi` mengandung angka -> ditolak validasi.

## Deployment

- Pastikan `PembiasaanSeeder` sudah dijalankan dan aset Tailwind (`npm run build`) sudah di-build untuk styling tombol navigasi minggu.

## Changelog & Catatan

- Ditambahkan query `$previousJurnal` & `$nextJurnal` beserta tombol navigasi **← Minggu Sebelumnya** dan **Minggu Selanjutnya →**.
- Placeholder `Nama Saksi` disederhanakan menjadi `Ketik nama saksi` dan script JS diamankan dengan null-safe operator.

## Definition of Done

- [x] Pengisian harian, mingguan, infak, status kelengkapan, dan navigasi minggu berjalan.

---

# Fitur 6: Direktori Rayon Read-Only (Admin)

## Objective

Memungkinkan Admin melihat daftar seluruh rayon beserta nama Pembimbing Siswa (PS) dan jumlah siswanya, serta melihat rincian daftar siswa dalam satu rayon secara read-only.

## Acceptance Criteria

- [x] Admin dapat melihat daftar semua rayon (`40` rayon) di `/admin/rayon` terurut alfabetis beserta PS dan jumlah siswa (`siswas_count`).
- [x] Admin dapat membuka detail rayon `/admin/rayon/{id}` untuk melihat daftar siswa di rayon tersebut terurut berdasarkan nama.
- [x] Tidak ada aksi tambah, ubah, hapus rayon, maupun penggantian PS pada halaman ini (sesuai catatan read-only di `routes/web.php`).
- **Out of scope:** CRUD rayon dan mutasi siswa/PS antar rayon.

---

## Table

- **Table name:** `tb_rayons`, `tb_users`
- **Model:** `App\Models\Rayon`, `App\Models\User`
- **Migration:** `2026_12_07_043312_create_tb_rayons_table.php`
- **Relasi:** `Rayon::ps()` (`belongsTo(User::class, 'ps_id')`), `Rayon::siswas()` (`hasMany(User::class, 'rayon_id')->where('role', User::ROLE_SISWA)`).

## Controller & Route

- **Controller:** `App\Http\Controllers\RayonController` (`index`, `show`)
- **Route (`['auth', 'role:admin']`, prefix `admin.`):**
  - `GET /admin/rayon` -> `admin.rayon.index`
  - `GET /admin/rayon/{id}` -> `admin.rayon.show`

## View (Blade)

- `resources/views/admin/rayon/index.blade.php`
- `resources/views/admin/rayon/show.blade.php`

## Flow

1. Admin membuka `/admin/rayon` untuk melihat daftar rayon dan jumlah siswa.
2. Admin mengklik salah satu rayon menuju `/admin/rayon/{id}` untuk melihat daftar siswa dan pembimbingnya.

## Code

```php
public function show($id)
{
    $rayon = Rayon::with([
        'ps',
        'siswas' => fn ($q) => $q->orderBy('name'),
    ])->findOrFail($id);

    return view('admin.rayon.show', compact('rayon'));
}
```

---

## Edge Cases

- **ID rayon tidak ditemukan:** `findOrFail($id)` mengembalikan `404`.

## Testing

- Non-admin mengakses `/admin/rayon` -> `403`.
- Admin mengakses `/admin/rayon/{id}` -> menampilkan PS dan seluruh siswa di rayon tersebut.

## Deployment

- Pastikan `RayonSeeder` sudah dijalankan.

## Changelog & Catatan

- Sengaja dibuat read-only sesuai aturan bisnis proyek (`// Rayon read-only`).

## Definition of Done

- [x] Daftar rayon dan detail siswa per rayon tampil read-only untuk Admin.

---

# Fitur 7: Pencatatan & Notifikasi Keterlambatan (PS & Siswa)

## Objective

Memungkinkan Pembimbing Siswa (PS) mencatat keterlambatan siswa di rayon binaannya, serta memungkinkan siswa melihat riwayat keterlambatannya dan menandai notifikasi sudah dibaca.

## Acceptance Criteria

- [x] PS hanya dapat melihat daftar siswa dan riwayat keterlambatan dari rayon binaannya sendiri.
- [x] PS dapat mencatat keterlambatan (`siswa_id`, `tanggal <= today`, `jam` format `H:i`); jika memilih siswa di luar rayon binaannya, sistem menolak dengan `403`.
- [x] Siswa dapat melihat seluruh riwayat keterlambatannya di `/siswa/keterlambatan`.
- [x] Siswa dapat menekan tombol tandai semua sudah dibaca (`POST /siswa/keterlambatan/dibaca`) yang mengisi `read_at = now()` untuk record yang masih `NULL`.
- **Out of scope:** Edit/hapus catatan keterlambatan dan notifikasi email/WhatsApp ke orang tua.

---

## Table

- **Table name:** `tb_keterlambatans`
- **Model:** `App\Models\Keterlambatan`
- **Migration:** `2026_12_07_043316_create_tb_keterlambatans_table.php`
- **Relasi:** `Keterlambatan::siswa()`, `Keterlambatan::ps()`, `Keterlambatan::rayon()`.
- **Kolom `tb_keterlambatans`:**

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `siswa_id` | `foreignId` FK | Tidak | - | Siswa terlambat (`cascadeOnDelete`) |
| `ps_id` | `foreignId` FK | Tidak | - | PS pencatat (`restrictOnDelete`) |
| `rayon_id` | `foreignId` FK | Tidak | - | Rayon siswa (`cascadeOnDelete`) |
| `tanggal` | `date` | Tidak | - | Tanggal terlambat (`<= today`) |
| `jam` | `time` | Tidak | - | Jam kedatangan (`H:i`) |
| `read_at` | `timestamp` | Ya | `NULL` | Waktu dibaca oleh siswa |

## Controller & Route

- **Controller:** `App\Http\Controllers\KeterlambatanController` (`psIndex`, `psStore`, `siswaIndex`, `markAllRead`)
- **Route PS (`['auth', 'role:ps']`):**
  - `GET /ps/keterlambatan` -> `ps.keterlambatan.index`
  - `POST /ps/keterlambatan` -> `ps.keterlambatan.store`
- **Route Siswa (`['auth', 'role:siswa']`):**
  - `GET /siswa/keterlambatan` -> `siswa.keterlambatan.index`
  - `POST /siswa/keterlambatan/dibaca` -> `siswa.keterlambatan.dibaca`
- **Validasi (`psStore`):** `siswa_id` (`required|integer|exists:tb_users,id`), `tanggal` (`required|date|before_or_equal:today`), `jam` (`required|date_format:H:i`).

## View (Blade)

- `resources/views/ps/keterlambatan/index.blade.php` — form catat keterlambatan dan riwayat rayon binaan.
- `resources/views/siswa/keterlambatan.blade.php` — riwayat keterlambatan siswa & tombol tandai sudah dibaca.

## Flow

1. PS membuka `/ps/keterlambatan`, memilih siswa binaan, tanggal, dan jam, lalu submit.
2. Controller memverifikasi kepemilikan rayon siswa, lalu menyimpan `Keterlambatan` dengan `read_at = null`.
3. Badge keterlambatan belum dibaca muncul di Dashboard Siswa; saat siswa membuka `/siswa/keterlambatan` dan klik tandai dibaca, `read_at` diisi `now()`.

## Code

```php
$siswa = User::where('role', User::ROLE_SISWA)
    ->whereIn('rayon_id', $rayonIds)
    ->find($validatedData['siswa_id']);

if (! $siswa) {
    abort(403, 'Siswa bukan anggota Rayon binaan Anda.');
}
```

---

## Edge Cases

- **PS mencoba memanipulasi `siswa_id` dari rayon lain:** Diblokir dengan `403`.
- **Tanggal keterlambatan di masa depan:** Ditolak validasi `before_or_equal:today`.

## Testing

- PS mencatat keterlambatan untuk siswa rayon lain -> `403`.
- Siswa klik tandai sudah dibaca -> jumlah keterlambatan belum dibaca di Dashboard Siswa menjadi `0`.

## Deployment

- Pastikan tabel `tb_keterlambatans` sudah termigrasi.

## Changelog & Catatan

- Tidak ada perubahan skema khusus; mendukung pencatatan multi-rayon jika satu PS memegang lebih dari satu rayon.

## Definition of Done

- [x] Pencatatan keterlambatan oleh PS dan penandaan baca oleh Siswa berjalan aman per rayon.

---

# Fitur 8: Manajemen & Tampilan Jadwal Piket Rayon Senin–Jumat (PS & Siswa)

## Objective

Memungkinkan Pembimbing Siswa mengatur daftar petugas piket harian rayon binaannya untuk hari **Senin sampai Jumat**, serta memungkinkan siswa melihat jadwal piket rayonnya (termasuk penandaan khusus untuk diri sendiri).

## Acceptance Criteria

- [x] Jadwal piket hanya tersedia untuk 5 hari sekolah: **Senin, Selasa, Rabu, Kamis, Jumat** (`JadwalPiket::HARI`).
- [x] PS dapat memilih rayon binaan (jika membina >1 rayon), menambahkan siswa ke hari tertentu, dan menghapus petugas piket.
- [x] Siswa yang sama tidak dapat didaftarkan dua kali pada hari yang sama di satu rayon (`uq_jadwal_piket`).
- [x] PS tidak dapat menambah/menghapus jadwal piket rayon yang bukan binaannya (`403` / `Rule::in`).
- [x] Siswa dapat melihat jadwal piket rayonnya di `/siswa/jadwal-piket` dan Dashboard Siswa.
- **Out of scope:** Jadwal piket hari Sabtu/Minggu dan rotasi otomatis mingguan.

---

## Table

- **Table name:** `tb_jadwal_pikets`
- **Model:** `App\Models\JadwalPiket`
- **Migration:** `2026_12_07_043631_create_tb_jadwal_pikets_table.php`
- **Relasi:** `JadwalPiket::rayon()`, `JadwalPiket::siswa()`, `JadwalPiket::creator()`.
- **Kolom `tb_jadwal_pikets`:**

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `rayon_id` | `foreignId` FK | Tidak | - | Rayon (`cascadeOnDelete`) |
| `siswa_id` | `foreignId` FK | Tidak | - | Siswa petugas (`cascadeOnDelete`) |
| `hari` | `enum` | Tidak | - | Validasi aplikasi membatasi ke `senin`–`jumat` (`JadwalPiket::HARI`) |
| `created_by` | `foreignId` FK | Tidak | - | PS pembuat (`restrictOnDelete`) |

- **Unique index:** `uq_jadwal_piket (rayon_id, siswa_id, hari)`.

## Controller & Route

- **Controller:** `App\Http\Controllers\JadwalPiketController` (`psIndex`, `store`, `destroy`, `siswaIndex`)
- **Route PS (`['auth', 'role:ps']`):**
  - `GET /ps/jadwal-piket` -> `ps.jadwal.index`
  - `POST /ps/jadwal-piket` -> `ps.jadwal.store`
  - `DELETE /ps/jadwal-piket/{id}` -> `ps.jadwal.destroy`
- **Route Siswa (`['auth', 'role:siswa']`):**
  - `GET /siswa/jadwal-piket` -> `siswa.jadwal.index`
- **Validasi (`store`):** `rayon_id` (`Rule::in($rayonIds)`), `siswa_id` (`exists:tb_users,id` & milik rayon tersebut), `hari` (`Rule::in(array_keys(JadwalPiket::HARI))`).

## View (Blade)

- `resources/views/ps/jadwal/index.blade.php` — form tambah petugas + grid kartu hari Senin–Jumat dengan tombol hapus.
- `resources/views/siswa/jadwal.blade.php` — grid kartu jadwal piket mingguan Senin–Jumat dengan badge `"Anda"` pada nama siswa yang sedang login.

## Flow

1. PS membuka `/ps/jadwal-piket`, memilih hari (Senin–Jumat) dan siswa dari rayon binaan, lalu klik tambahkan.
2. Controller memvalidasi rayon, keanggotaan siswa, dan uniknya pasangan `(rayon_id, siswa_id, hari)`.
3. Siswa melihat jadwal piket terbaru pada Dashboard Siswa maupun `/siswa/jadwal-piket`.

## Code

```php
public const HARI = [
    'senin' => 'Senin',
    'selasa' => 'Selasa',
    'rabu' => 'Rabu',
    'kamis' => 'Kamis',
    'jumat' => 'Jumat',
];
```

---

## Edge Cases

- **Duplikasi siswa di hari yang sama:** Menangkap `UniqueConstraintViolationException` dan mengembalikan flash `error` yang ramah pengguna.
- **PS mencoba menghapus jadwal rayon lain:** Diblokir dengan `abort(403)`.

## Testing

- Input `hari = sabtu` pada `POST /ps/jadwal-piket` -> ditolak validasi `Rule::in`.
- Input siswa yang sama dua kali di hari Senin -> gagal dengan pesan sudah terjadwal.

## Deployment

- Pastikan tabel `tb_jadwal_pikets` sudah termigrasi.

## Changelog & Catatan

- Hari `'sabtu'` dihapus dari `JadwalPiket::HARI` sehingga seluruh tampilan dan validasi jadwal piket hanya mencakup Senin–Jumat.

## Definition of Done

- [x] Manajemen jadwal piket PS dan tampilan jadwal siswa Senin–Jumat berjalan dengan isolasi rayon.

---

# Fitur 9: Export Laporan Statistik Pembiasaan & Infak ke Excel (Admin)

## Objective

Memungkinkan Admin mengunduh laporan rekapitulasi pelaksanaan pembiasaan dan peringkat infak per rayon dalam format Excel (`.xlsx`) tanpa bergantung pada library pihak ketiga yang berat, dengan filter periode jurnal, rayon, dan pembiasaan.

## Acceptance Criteria

- [x] Admin dapat mengakses halaman `/admin/export` dan memilih filter opsional: `jurnal_id`, `rayon_id`, dan `pembiasaan_id`.
- [x] Endpoint `GET /admin/export/download` menghasilkan file `.xlsx` valid dengan nama `laporan-rayonkita-{timestamp}.xlsx`.
- [x] File Excel berisi 3 sheet: **Statistik Pembiasaan**, **Rekap Infak Rayon** (urut nominal terbesar ke terkecil), dan **Info Filter**.
- **Out of scope:** Export daftar detail per siswa baris-demi-baris atau format PDF.

---

## Table

- **Table name:** `tb_periodes`, `tb_rayons`, `tb_pembiasaans`, `tb_users`, `tb_jurnals`
- **Model / Support:** `Jurnal`, `Pembiasaan`, `Rayon`, `App\Support\SimpleXlsx`

## Controller & Route

- **Controller:** `App\Http\Controllers\ExportController` (`index`, `download`)
- **Route (`['auth', 'role:admin']`, prefix `admin.`):**
  - `GET /admin/export` -> `admin.export.index`
  - `GET /admin/export/download` -> `admin.export.download`
- **Validasi (`download`):** `jurnal_id` (`nullable|integer|exists:tb_periodes,id`), `rayon_id` (`nullable|integer|exists:tb_rayons,id`), `pembiasaan_id` (`nullable|integer|exists:tb_pembiasaans,id`).

## View (Blade)

- `resources/views/admin/export/index.blade.php` — form filter jurnal, rayon, pembiasaan + tombol download Excel.

## Flow

1. Admin membuka `/admin/export` dan memilih filter (atau membiarkan kosong untuk semua data).
2. Admin menekan tombol unduh menuju `GET /admin/export/download`.
3. `ExportController@download` menjalankan query agregasi pembiasaan dan rekap infak per rayon, menyusun 3 sheet melalui `SimpleXlsx`, lalu mengirimkan respons download `.xlsx`.

## Code

```php
$xlsx = (new SimpleXlsx)
    ->addSheet('Statistik Pembiasaan', [
        'Nama Pembiasaan', 'Tipe', 'Kategori', 'Siswa Melaksanakan', 'Total Pelaksanaan',
    ], $rowsPembiasaan)
    ->addSheet('Rekap Infak Rayon', [
        'Peringkat', 'Rayon', 'Jumlah Laporan', 'Total Nominal (Rp)',
    ], $rowsInfak)
    ->addSheet('Info Filter', ['Parameter', 'Nilai'], [...]);
```

---

## Edge Cases

- **Filter mengembalikan 0 pelaksanaan:** Query menggunakan `LEFT JOIN` sehingga seluruh pembiasaan/rayon tetap muncul dengan nilai `0`.
- **Parameter filter tidak valid (ID tidak ada di DB):** Ditolak oleh validasi `exists:...`.

## Testing

- Non-admin mengakses `/admin/export/download` -> `403`.
- Admin mengunduh dengan filter atau tanpa filter -> respons sukses dengan content-type/header file `.xlsx`.

## Deployment

- Pastikan ekstensi PHP `zip` (`ZipArchive`) aktif di server karena dibutuhkan oleh `App\Support\SimpleXlsx` untuk membungkus file `.xlsx`.

## Changelog & Catatan

- Menggunakan helper internal `App\Support\SimpleXlsx` untuk menghasilkan file `.xlsx` multi-sheet secara ringan.

## Definition of Done

- [x] Halaman filter export dan unduhan `.xlsx` 3 sheet berfungsi khusus untuk Admin.