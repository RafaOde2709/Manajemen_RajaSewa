# PRD Final v1.0 — Web Manajemen Dashboard RajaSewa (Samata)

> **Status Dokumen:** Terkunci untuk acuan kerja **Frontend (FE)**, **Backend (BE)**, dan **AI Assistant**.  
> **Catatan UI:** Desain UI/visual detail (warna, tipografi, gaya komponen ala `rajasewa.kotaknarsis.com`) belum dibuat dan akan dibahas pada sesi berikutnya.

---

## 1. Profil Proyek & Tech Stack

- **Nama Proyek:** Web Manajemen Dashboard RajaSewa (Gudang Samata)
- **Produk:** Admin Dashboard Manajemen Aset Dipinjam/Keluar RajaSewa (tanpa web publik; alur langsung **Login → Dashboard**).
- **Prioritas UX:** **Mobile-First** — nyaman dipakai langsung dari HP di gudang/lapangan, sekaligus rapi di desktop.
- **Framework Backend:** CodeIgniter 4 (Monolitik / Server-Side Rendering)
- **Database:** MySQL 8 (dibuat dari nol)
- **Environment:** Docker Compose (`app` + `db` + `phpmyadmin`)
- **Stack Frontend:** Tailwind CSS + Vanilla JS / Alpine.js
- **Tim & Target:** 2 orang (FE & BE), sprint cepat **1–2 minggu** (10 hari kerja).

---

## 2. Keputusan Terkunci (Hasil Asesmen & Konfirmasi)

Berdasarkan asesmen tim dan konfirmasi terhadap referensi spreadsheet operasional (*Daftar List Aset Dipinjam / Keluar Terbaru Dari Samata*), berikut 5 keputusan final:

1. **Kolom Spreadsheet `E`, `F`, dan `K`:** Kolom tersembunyi `E` & `F` **tidak dipakai**; kolom `K` (kondisi/minus) dijadikan kolom **`catatan`**.
2. **Status Database:** Database MySQL **dibuat dari nol** khusus untuk aplikasi ini.
3. **Master Data:** **Wajib punya Master Barang (beserta stok) dan Master Peminjam** sejak Fase 1.
4. **Lokasi / Gudang:** Tidak perlu kolom atau filter lokasi gudang karena seluruh barang disimpan di **Samata**.
5. **Hak Akses:** Untuk saat ini, **semua admin yang login memiliki akses penuh** (termasuk mencatat keluar dan menekan Validasi Balik).

---

## 3. Struktur Menu & Ruang Lingkup Fitur

Navigasi dirancang dengan **3 Menu Inti** agar ideal untuk *Bottom Navigation* di layar HP dan *Sidebar* di desktop:

### A. Autentikasi (`/login` & `/logout`)
- Halaman Login & proses Logout berbasis session CodeIgniter 4 + `AuthFilter`.
- Seluruh route dashboard, barang, peminjam, dan peminjaman wajib login.
- Nama user yang login otomatis dicatat sebagai validator pada proses **Validasi Balik**.

### B. Dashboard & Aset Keluar (`/dashboard`)
- **Kartu KPI Ringkas:**
  - Jumlah transaksi **Belum Balik (`T`)**
  - Jumlah transaksi **Sudah Balik (`Y`)**
  - **Total Unit Sedang di Luar** (`SUM(jumlah)` untuk status `T`)
  - **Total Jenis Barang** (dari Master Barang)
- **Daftar Aset Keluar:**
  - Pencarian berdasarkan nama barang atau nama peminjam.
  - Filter cepat status: `Semua` | `Belum Balik (T)` | `Sudah Balik (Y)`.
  - Transaksi dengan status **Belum Balik (`T`)** diprioritaskan tampil di atas.
  - **Responsif Mobile-First:** tampil sebagai **Card List** di layar HP dan **Tabel** di layar desktop.
- **Aksi Cepat:**
  - **Catat Aset Keluar (`store`):** pilih dari Master Barang (menampilkan `stok_tersedia`), pilih dari Master Peminjam, isi `jumlah`, `tgl_pinjam` (default hari ini), dan `catatan`.
  - **Edit (`update`) & Hapus (`delete`):** ubah data peminjaman atau hapus baris (dengan konfirmasi).
  - **Validasi Balik (`validasi`, 1–2 ketukan di HP):** ubah status `T → Y`, otomatis isi `validated_by` dari akun login, `tgl_balik` default hari ini (bisa disesuaikan), dan input `catatan` kondisi/minus.
  - **Batal Validasi (`batal-validasi`):** kembalikan status `Y → T` jika admin salah klik.

### C. Master Barang (`/barang`)
- CRUD data barang/aset (`kode_barang`, `nama_barang`, `kategori`, `stok_total`, `stok_tersedia`, `kondisi`, `catatan`).
- Pencarian barang, filter kondisi, dan indikator stok (mis. badge *Tersedia* vs *Habis Dipinjam*).

### D. Master Peminjam (`/peminjam`)
- CRUD data peminjam/kru/penyewa (`nama`, `no_hp`, `keterangan`).
- Pencarian peminjam & tombol cepat hubungi via WhatsApp apabila `no_hp` terisi.

### E. Catatan Fase 2 (Di Luar Sprint 1–2 Minggu)
- Transaksi sewa berbayar (multi-item, harga harian/bulanan, DP/lunas, denda telat, kirim ringkasan via WhatsApp).
- Manajemen Role (`admin` vs `staff`) & Export laporan ke Excel/CSV.

---

## 4. Rancangan Database MySQL (Dari Nol)

### 1. Tabel `users`
| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | `INT PK AI` | ID admin |
| `name` | `VARCHAR(100)` | Nama lengkap (muncul di kolom `VALIDASI BALIK`, mis. `AHYAR`) |
| `username` | `VARCHAR(50) UNIQUE` | Username login |
| `password_hash` | `VARCHAR(255)` | Password terenkripsi (`password_hash()`) |
| `created_at`, `updated_at` | `DATETIME` | Timestamps |

### 2. Tabel `barang` (Master Barang)
| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | `INT PK AI` | ID barang |
| `kode_barang` | `VARCHAR(30) UNIQUE NULL` | Kode aset opsional (mis. `RS-001`) |
| `nama_barang` | `VARCHAR(150)` | Nama aset (mis. `SONY A7 MARK 2`, `BAOFENG`) |
| `kategori` | `VARCHAR(80) NULL` | Mis. `Kamera`, `Drone`, `Komunikasi`, `Event` |
| `stok_total` | `INT DEFAULT 1` | Total unit yang dimiliki |
| `stok_tersedia` | `INT DEFAULT 1` | Sisa unit di Samata (berubah otomatis saat pinjam/balik) |
| `kondisi` | `ENUM('baik','rusak_ringan','perbaikan')` | Default `'baik'` |
| `catatan` | `TEXT NULL` | Catatan aset |
| `created_at`, `updated_at` | `DATETIME` | Timestamps |

### 3. Tabel `peminjam` (Master Peminjam)
| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | `INT PK AI` | ID peminjam |
| `nama` | `VARCHAR(100)` | Nama peminjam (mis. `TAUFIQ`, `PANJI`, `KASMIR`, `AHYAR (PACE)`) |
| `no_hp` | `VARCHAR(25) NULL` | Nomor HP / WhatsApp |
| `keterangan` | `VARCHAR(150) NULL` | Mis. Kru Internal / Penyewa / Instansi |
| `created_at`, `updated_at` | `DATETIME` | Timestamps |

### 4. Tabel `peminjaman_aset` (Transaksi Keluar & Validasi Balik)
| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | `INT PK AI` | ID transaksi |
| `barang_id` | `INT FK -> barang.id` | Relasi ke Master Barang |
| `peminjam_id` | `INT FK -> peminjam.id` | Relasi ke Master Peminjam |
| `jumlah` | `INT DEFAULT 1` | Jumlah dipinjam (wajib `<= barang.stok_tersedia`) |
| `tgl_pinjam` | `DATE NULL` | Tanggal barang keluar (default hari ini) |
| `sudah_balik` | `ENUM('T','Y') DEFAULT 'T'` | `T` = Belum Balik, `Y` = Sudah Balik |
| `validated_by` | `INT FK -> users.id NULL` | Admin yang memvalidasi balik |
| `tgl_balik` | `DATE NULL` | Tanggal validasi pengembalian |
| `catatan` | `TEXT NULL` | Catatan / kondisi / minus saat keluar atau balik (kolom K) |
| `created_by` | `INT FK -> users.id NULL` | Admin yang mencatat keluar |
| `created_at`, `updated_at` | `DATETIME` | Timestamps |

### Aturan Logika Stok Otomatis (Wajib dalam Database Transaction BE)
- **Catat Keluar (`store`):** Validasi `jumlah >= 1` dan `jumlah <= barang.stok_tersedia` → simpan status `'T'` → kurangi `barang.stok_tersedia -= jumlah`.
- **Edit Transaksi (`update`):** Jika `barang_id` atau `jumlah` berubah pada transaksi berstatus `'T'`, hitung selisih stok secara aman (kembalikan stok lama, validasi & potong stok baru) dalam satu transaksi DB.
- **Validasi Balik (`validasi`):** Pastikan status masih `'T'` → ubah `'T' → 'Y'`, isi `validated_by` dari session & `tgl_balik` → tambah `barang.stok_tersedia += jumlah`.
- **Batal Validasi (`batal-validasi`):** Pastikan status `'Y'` dan `barang.stok_tersedia >= jumlah` → ubah `'Y' → 'T'`, kosongkan `validated_by` & `tgl_balik` → kurangi `barang.stok_tersedia -= jumlah`.
- **Hapus Transaksi (`delete`):** Jika status masih `'T'`, kembalikan `barang.stok_tersedia += jumlah` sebelum baris dihapus.
- **Hapus Master Barang / Peminjam:** Tolak dengan pesan error ramah jika masih memiliki transaksi aktif (`sudah_balik = 'T'`).

---

## 5. Kontrak Kerja & Data Contract FE–BE (Anti-Bentrok)

### Pembagian Kepemilikan Folder
| Area / Folder | Pemilik | Tanggung Jawab |
| :--- | :---: | :--- |
| `app/Views/**` | **FE** | Base layout, navigasi mobile/desktop, halaman Login, Dashboard, Barang, Peminjam, Modal/Form. |
| `public/assets/**` | **FE** | CSS hasil compile Tailwind, JS interaktif (Alpine/Vanilla), ikon, logo. |
| `app/Controllers/**` | **BE** | Request handling, autentikasi, validasi server-side, mengirim data sesuai Data Contract ke View. |
| `app/Models/**` | **BE** | Query MySQL, agregasi KPI, filter & pencarian, transaksi stok. |
| `app/Database/**` | **BE** | Migrations & Seeders (termasuk user awal & sampel data Samata). |
| `app/Filters/**` | **BE** | `AuthFilter` untuk proteksi route dashboard. |
| `docker/` & `docker-compose.yml` | **BE (Setup) + Bersama** | Menjaga environment PHP, Composer, dan MySQL identik di kedua laptop. |
| `app/Config/Routes.php` | **Kontrak Bersama** | Disepakati di awal; setiap perubahan harus dikomunikasikan di tim. |

### Alur Git Simpel (2 Orang)
- **`main`:** Branch bersih siap demo ke pembimbing.
- **`dev`:** Branch integrasi harian FE + BE.
- **Branch fitur:** `feat/fe-...` (FE) dan `feat/be-...` (BE). Setelah selesai 1 modul kecil, merge ke `dev` lalu `git pull origin dev`.

### Daftar Route Inti
| Grup | Method & Endpoint | View (FE) / Aksi |
| :--- | :--- | :--- |
| **Auth** | `GET /login`, `POST /login`, `POST /logout` | `auth/login` |
| **Dashboard** | `GET /`, `GET /dashboard` | `dashboard/index` |
| **Peminjaman** | `POST /peminjaman/store`, `POST /peminjaman/update/(:num)`, `POST /peminjaman/validasi/(:num)`, `POST /peminjaman/batal-validasi/(:num)`, `POST /peminjaman/delete/(:num)` | Redirect ke `/dashboard` + flashdata |
| **Master Barang** | `GET /barang`, `POST /barang/store`, `POST /barang/update/(:num)`, `POST /barang/delete/(:num)` | `barang/index` |
| **Master Peminjam** | `GET /peminjam`, `POST /peminjam/store`, `POST /peminjam/update/(:num)`, `POST /peminjam/delete/(:num)` | `peminjam/index` |

### Data Contract (Variabel PHP dari Controller ke View)

Selama BE membangun database & model, Controller dapat mengirim array dummy dengan struktur di bawah agar FE bisa langsung bekerja paralel:

#### 1. View `dashboard/index`
```php
$data = [
    'title'   => 'Dashboard Aset Keluar - RajaSewa',
    'user'    => ['id' => 1, 'name' => 'Ahyar'],
    'summary' => [
        'belum_balik'        => 2,
        'sudah_balik'        => 6,
        'total_unit_keluar'  => 2,
        'total_jenis_barang' => 12,
    ],
    'filters' => [
        'search' => '',     // keyword nama_barang / nama_peminjam
        'status' => 'all',  // 'all' | 'T' | 'Y'
    ],
    'items' => [
        [
            'id'             => 1,
            'barang_id'      => 1,
            'nama_barang'    => 'SCAFFHOLDING',
            'peminjam_id'    => 1,
            'nama_peminjam'  => 'TAUFIQ',
            'jumlah'         => 1,
            'tgl_pinjam'     => '2025-07-01',
            'sudah_balik'    => 'T',
            'validator_name' => null, // tampilkan '-' di UI jika null
            'tgl_balik'      => null, // tampilkan '-' di UI jika null
            'catatan'        => null,
        ],
    ],
    // Dropdown untuk form Catat / Edit Aset Keluar
    'barang_options' => [
        ['id' => 1, 'nama_barang' => 'SCAFFHOLDING', 'stok_tersedia' => 2],
    ],
    'peminjam_options' => [
        ['id' => 1, 'nama' => 'TAUFIQ'],
    ],
];
```

#### 2. View `barang/index`
```php
$data = [
    'title'   => 'Master Barang - RajaSewa',
    'user'    => ['id' => 1, 'name' => 'Ahyar'],
    'filters' => [
        'search'  => '',
        'kondisi' => 'all', // 'all' | 'baik' | 'rusak_ringan' | 'perbaikan'
    ],
    'barang_list' => [
        [
            'id'            => 1,
            'kode_barang'   => 'RS-001',
            'nama_barang'   => 'SONY A7 MARK 2',
            'kategori'      => 'Kamera',
            'stok_total'    => 2,
            'stok_tersedia' => 1,
            'kondisi'       => 'baik',
            'catatan'       => null,
        ],
    ],
];
```

#### 3. View `peminjam/index`
```php
$data = [
    'title'   => 'Master Peminjam - RajaSewa',
    'user'    => ['id' => 1, 'name' => 'Ahyar'],
    'filters' => [
        'search' => '',
    ],
    'peminjam_list' => [
        [
            'id'                  => 1,
            'nama'                => 'TAUFIQ',
            'no_hp'               => '081234567890',
            'keterangan'          => 'Kru Lapangan',
            'sedang_pinjam_count' => 1,
        ],
    ],
];
```

#### 4. Kontrak Field Form (`name="..."`) & Flashdata
Semua form `POST` wajib menyertakan `<?= csrf_field() ?>`.
- **Login (`POST /login`):** `username`, `password`
- **Peminjaman (`POST /peminjaman/store` & `/update/{id}`):** `barang_id`, `peminjam_id`, `jumlah`, `tgl_pinjam`, `catatan`
- **Validasi Balik (`POST /peminjaman/validasi/{id}`):** `tgl_balik`, `catatan`
- **Master Barang (`POST /barang/store` & `/update/{id}`):** `kode_barang`, `nama_barang`, `kategori`, `stok_total`, `kondisi`, `catatan`
- **Master Peminjam (`POST /peminjam/store` & `/update/{id}`):** `nama`, `no_hp`, `keterangan`
- **Flashdata Session:** `success` (string), `error` (string), `errors` (array error validasi per field).

---

## 6. Rencana Setup Docker Compose

3 container ringan agar environment FE & BE identik:
1. **`app`**: PHP 8.2 + Apache + ekstensi CI4 (`intl`, `mysqli`, `mbstring`) → akses di `http://localhost:8080`
2. **`db`**: MySQL 8.0 dengan volume persisten → port `3306`
3. **`phpmyadmin`**: Akses DB visual opsional → `http://localhost:8081`

Perintah harian:
- Mulai bekerja: `docker compose up -d`
- Selesai bekerja: `docker compose down`
- Sinkronisasi kode langsung via *bind mount* (`./:/var/www/html`).

---

## 7. Roadmap Sprint Cepat (10 Hari Kerja / 2 Minggu)

| Hari | Tugas FE (Kamu) | Tugas BE (Temanmu) |
| :--- | :--- | :--- |
| **Hari 1** | Finalisasi PRD & sepakati konsep UI (sesi berikutnya). | Init Git, setup Docker Compose + CI4 + MySQL. |
| **Hari 2** | Base layout mobile-first (top bar + bottom nav HP / sidebar desktop) + halaman Login. | Migrations 4 tabel + Seeder sampel data Samata + Controller mode dummy (Data Contract). |
| **Hari 3–4** | Halaman **Master Barang** & **Master Peminjam** (Card List HP + Tabel Desktop + Modal CRUD). | Login/Logout, `AuthFilter`, dan CRUD nyata Master Barang & Master Peminjam. |
| **Hari 5–6** | Halaman **Dashboard & Aset Keluar** (KPI, Filter/Search, Card List HP, Modal Catat Keluar & Edit). | Query Dashboard + logika stok otomatis di `store`, `update`, `delete`. |
| **Hari 7–8** | Modal/aksi cepat **Validasi Balik** & **Batal Validasi** + tampilan flash & error validasi. | Endpoint `validasi` & `batal-validasi` (auto-isi validator & balikkan stok). |
| **Hari 9–10** | Uji responsif di layar HP asli (360px–430px), rapikan UX & empty state, persiapan demo. | Uji transaksi stok, keamanan CSRF/`AuthFilter`, siapkan seeder demo bersih. |

---

## 8. Checklist Verifikasi (Setelah Tahap Implementasi)

- [ ] **Docker & DB:** `docker compose up -d` berjalan tanpa error; `php spark migrate` & `php spark db:seed` sukses mengisi tabel `users`, `barang`, `peminjam`, dan `peminjaman_aset`.
- [ ] **Auth & Keamanan:** Akses `/dashboard`, `/barang`, `/peminjam` tanpa login otomatis dialihkan ke `/login`; semua form `POST` terproteksi CSRF CI4.
- [ ] **Logika Stok Otomatis:** Catat keluar mengurangi `stok_tersedia`; Validasi Balik menambah kembali `stok_tersedia` dan mencatat `validated_by` sesuai akun login; Batal Validasi mengembalikan status `'T'` dan memotong stok lagi; penghapusan Master Barang/Peminjam yang sedang dipinjam aktif ditolak dengan aman.
- [ ] **Mobile-First UX:** Diuji pada viewport `360×800` dan `390×844` (serta HP asli via Wi-Fi lokal) tanpa *horizontal scroll* berlebih, tombol aksi mudah ditekan ibu jari, dan seluruh alur CRUD + Validasi Balik berjalan lancar.
