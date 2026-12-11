# Revisi

## Objective

Menambahkan pengelolaan data murid pada halaman admin, termasuk penambahan murid baru, pencarian dan pemfilteran berdasarkan rayon, serta ekspor daftar anggota rayon ke file Excel.

## Acceptance Criteria

- [x] Admin dapat membuka halaman **Data Murid**.
- [x] Admin dapat menambahkan murid baru melalui form **Tambah Murid**.
- [x] Form penambahan murid memuat input **Nama Lengkap**, **Email**, **Rayon**, dan **Password**.
- [x] Murid yang baru ditambahkan muncul pada tabel **Daftar Murid**.
- [x] Tabel menampilkan nomor urut, nama murid, email, rayon, dan aksi.
- [x] Admin dapat mencari murid berdasarkan nama atau email.
- [x] Admin dapat memfilter daftar murid berdasarkan rayon.
- [x] Admin dapat membuka halaman detail anggota pada setiap rayon.
- [x] Halaman detail rayon menampilkan nama siswa, email, pembimbing siswa, dan total siswa.
- [x] Admin dapat mengekspor daftar anggota rayon ke format Excel.
- [x] Tombol **Kembali** mengembalikan admin ke halaman sebelumnya.
- [x] Data murid yang ditambahkan memiliki peran `siswa`.
- [x] Password murid disimpan dalam bentuk hash.
- [x] Email murid harus unik dan menggunakan format email yang valid.
- **Out of scope:** Registrasi publik, reset password melalui email, dan perubahan data murid melalui import file.

---

## Table

- **Table utama:** `tb_users`
- **Table rayon:** `tb_rayons`
- **Model:** `App\Models\User`, `App\Models\Rayon`
- **Relasi:** `User::rayon()` dan `Rayon::siswa()`
- **Kolom utama `tb_users`:**

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | `bigint` PK | Tidak | Auto | Primary key |
| `name` | `string(255)` | Tidak | - | Nama lengkap murid |
| `email` | `string(255)` Unique | Tidak | - | Email murid |
| `password` | `string(255)` | Tidak | - | Password hasil hash |
| `role` | `enum('admin','ps','siswa')` | Tidak | - | Peran pengguna |
| `rayon_id` | `foreignId` FK | Tidak | - | Rayon tempat murid berada |

- **Kolom utama `tb_rayons`:**

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | `bigint` PK | Tidak | Primary key |
| `name` | `string(255)` | Tidak | Nama rayon |
| `ps_id` | `foreignId` FK | Ya | Pembimbing siswa rayon |

---

## Controller & Route

- **Controller:** Controller admin untuk pengelolaan murid dan rayon.
- **Middleware:** `auth` dan `role:admin`.
- **Halaman Data Murid:** Menampilkan form tambah murid dan daftar murid.
- **Halaman Detail Rayon:** Menampilkan daftar murid berdasarkan rayon.
- **Endpoint Export:** Menghasilkan file Excel dari anggota rayon yang dipilih.
- **Hak akses:** Hanya admin yang dapat menambah, melihat, mengubah, menghapus, dan mengekspor data murid.

### Validasi Penambahan Murid

- `name`: `required|string|max:255`
- `email`: `required|email|max:255|unique:tb_users,email`
- `rayon_id`: `required|exists:tb_rayons,id`
- `password`: `required|string|min:8`

---

## View (Blade)

- `resources/views/admin/data-murid.blade.php`
  - Form **Tambah Murid**
  - Input nama lengkap, email, rayon, dan password
  - Tombol **Tambah Murid**
  - Pencarian murid
  - Filter rayon
  - Tabel daftar murid
  - Tombol aksi **Detail**, **Edit**, dan **Hapus**

- `resources/views/admin/rayon-anggota.blade.php`
  - Judul nama rayon
  - Informasi pembimbing siswa
  - Total siswa
  - Tombol **Export Excel**
  - Tombol **Kembali**
  - Tabel nama siswa dan email

---

## Flow Penambahan Murid

1. Admin membuka halaman **Data Murid**.
2. Admin mengisi nama lengkap, email, rayon, dan password.
3. Admin menekan tombol **Tambah Murid**.
4. Sistem memvalidasi input.
5. Sistem membuat akun dengan peran `siswa`.
6. Password dienkripsi sebelum disimpan.
7. Murid baru ditambahkan ke `tb_users`.
8. Data murid baru muncul pada tabel daftar murid.
9. Murid dapat dicari atau difilter berdasarkan rayon.

## Flow Export Anggota Rayon

1. Admin membuka halaman detail rayon.
2. Sistem mengambil seluruh murid yang memiliki `rayon_id` sesuai rayon yang dipilih.
3. Admin menekan tombol **Export Excel**.
4. Sistem membuat file Excel berisi nama siswa dan email.
5. File Excel dapat diunduh oleh admin.

---

## Edge Cases

- **Email sudah digunakan:** Sistem menampilkan pesan validasi bahwa email telah terdaftar.
- **Rayon belum dipilih:** Sistem menampilkan pesan bahwa rayon wajib dipilih.
- **Password kosong atau terlalu pendek:** Sistem menampilkan pesan validasi password.
- **Rayon tidak memiliki murid:** Sistem menampilkan daftar kosong atau pesan bahwa belum ada anggota rayon.
- **Data export kosong:** Sistem tetap menghasilkan file Excel dengan header tabel atau menampilkan pesan bahwa tidak ada data.
- **Admin menghapus murid:** Data murid dihapus dari daftar dan tidak lagi muncul pada detail rayon.
- **Nama atau email mengandung karakter khusus:** Sistem tetap menyimpan data sesuai validasi yang berlaku.

---

## Testing

- Tambah murid dengan data valid -> murid berhasil tersimpan dan tampil pada tabel.
- Tambah murid dengan email duplikat -> tampil pesan validasi email.
- Tambah murid tanpa memilih rayon -> tampil pesan rayon wajib dipilih.
- Tambah murid dengan password kosong -> tampil pesan validasi password.
- Cari murid berdasarkan nama -> tabel menampilkan hasil yang sesuai.
- Cari murid berdasarkan email -> tabel menampilkan hasil yang sesuai.
- Filter murid berdasarkan rayon -> hanya murid pada rayon tersebut yang ditampilkan.
- Buka detail rayon -> seluruh murid pada rayon tersebut ditampilkan.
- Export Excel -> file berhasil diunduh dan berisi nama serta email murid.
- Export rayon tanpa murid -> sistem menangani kondisi kosong dengan benar.
- Akses halaman oleh user selain admin -> akses ditolak.

---

## Deployment

- Pastikan migration `tb_users` dan `tb_rayons` sudah dijalankan.
- Pastikan data rayon tersedia sebelum menambahkan murid.
- Pastikan package ekspor Excel sudah terpasang dan dikonfigurasi.
- Pastikan akun admin tersedia untuk mengakses halaman pengelolaan murid.
- Pastikan storage atau direktori sementara dapat digunakan untuk menghasilkan file export.

---

## Changelog & Catatan

- Ditambahkan form **Tambah Murid** pada halaman Data Murid.
- Ditambahkan tabel daftar murid beserta pencarian dan filter rayon.
- Ditambahkan tampilan detail anggota rayon.
- Ditambahkan tombol **Export Excel** pada halaman detail rayon.
- Data murid baru disimpan dengan role `siswa`.
- Password murid disimpan menggunakan hash.
- Tabel detail rayon menampilkan informasi pembimbing siswa dan total anggota rayon.

---

## Definition of Done

- [x] Admin dapat menambah murid baru dengan rayon yang sesuai.
- [x] Murid baru tampil pada daftar murid.
- [x] Pencarian dan filter rayon berjalan dengan benar.
- [x] Detail rayon menampilkan anggota rayon yang sesuai.
- [x] Export Excel menghasilkan daftar nama dan email murid.
- [x] Validasi dan hak akses admin berjalan konsisten.
