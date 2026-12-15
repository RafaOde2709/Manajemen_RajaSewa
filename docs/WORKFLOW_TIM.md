# Workflow Lengkap Tim FE & BE — Web Manajemen Dashboard RajaSewa

> **Acuan Utama:** [PRD.md](PRD.md)  
> **Tujuan Dokumen:** Panduan langkah demi langkah (dari laptop kosong sampai demo) agar **Frontend (FE)** dan **Backend (BE)** bisa bekerja paralel, cepat, bebas konflik Git, dan nyaman meskipun baru mulai memakai Docker & Git tim.

---

## 1. Prinsip Kerja & Batas File (Anti-Bentrok Git)

Supaya pekerjaan kamu (FE) dan temanmu (BE) tidak saling menimpa file saat merge, patuhi batas folder berikut:

| Area / Folder | Pemilik | Yang Boleh Dilakukan |
| :--- | :---: | :--- |
| `app/Views/**` | **FE (Kamu)** | Membuat & mengedit seluruh tampilan HTML/PHP, layout mobile-first, modal, form, dan card/tabel. |
| `public/assets/**` | **FE (Kamu)** | Menaruh CSS hasil compile Tailwind, JS interaktif (Alpine/Vanilla), ikon, dan gambar. |
| `app/Controllers/**` | **BE (Temanmu)** | Mengatur request, login/logout, validasi input, dan mengirim variabel sesuai Data Contract ke View. |
| `app/Models/**` | **BE (Temanmu)** | Query MySQL, hitung KPI, pencarian/filter, dan transaksi stok otomatis. |
| `app/Database/**` | **BE (Temanmu)** | Membuat Migrations & Seeders (termasuk user awal & sampel data Samata). |
| `app/Filters/**` | **BE (Temanmu)** | Membuat `AuthFilter` untuk melindungi halaman dashboard. |
| `docker/`, `docker-compose.yml` | **BE (Setup) + Bersama** | Menjaga environment PHP, Apache, dan MySQL identik di kedua laptop. |
| `app/Config/Routes.php`, `docs/PRD.md` | **Area Bersama** | **Kontrak Tim.** Jangan ubah sepihak — jika perlu perubahan, kabari partner terlebih dahulu. |

### Aturan Emas Komunikasi Tim
1. **Jangan sentuh folder partner tanpa izin.** Jika FE butuh data tambahan di View, minta BE menambahkannya di Controller (jangan edit Controller sendiri).
2. **Perubahan Route atau Data Contract wajib diumumkan** di chat/grup sebelum di-push ke `dev`.
3. **Branch `main` hanya untuk kode yang sudah dites dan siap demo.** Kerja harian integrasi selalu lewat branch `dev`.

---

## 2. Workflow Setup Awal (Hari 1 — Dari Laptop Kosong)

> **Urutan wajib:** **BE setup duluan**, baru **FE clone & jalankan**. Jangan membuat project CI4 terpisah di masing-masing laptop agar tidak bentrok struktur folder.

### A. Langkah BE (Temanmu — Duluan)
1. Buat repository baru di GitHub/GitLab (mis. `manajemen-rajasewa`), lalu **invite akun Git FE** sebagai collaborator.
2. Di laptop BE, siapkan struktur awal:
   - Install **CodeIgniter 4**.
   - Tambahkan `docker-compose.yml` (berisi service `app` port `8080`, `db` MySQL 8.0 port `3306`, dan `phpmyadmin` port `8081`), `Dockerfile`, `.env.example`, dan `.gitignore` (pastikan `.env`, `vendor/`, dan `writable/logs/*` tidak ikut ter-commit).
3. Jalankan dan pastikan server menyala tanpa error:
   ```bash
   docker compose up -d
   ```
   Cek di browser: `http://localhost:8080` harus tampil halaman awal CI4, dan `http://localhost:8081` membuka phpMyAdmin.
4. Buat branch `main` (awal) dan branch `dev`, lalu push keduanya ke remote:
   ```bash
   git init
   git add .
   git commit -m "chore: init ci4 project and docker setup"
   git branch -M main
   git remote add origin <URL_REPO_GIT>
   git push -u origin main
   git checkout -b dev
   git push -u origin dev
   ```
5. **Beri aba-aba ke FE:** *"Repo & Docker sudah siap di branch `dev`, silakan clone!"*

### B. Langkah FE (Kamu — Setelah Aba-aba BE)
1. Clone repository ke laptopmu dan masuk ke branch `dev`:
   ```bash
   git clone <URL_REPO_GIT>
   cd Manajemen_RajaSewa
   git checkout dev
   ```
2. Salin file `.env.example` menjadi `.env` (sesuaikan jika ada instruksi dari BE).
3. Jalankan Docker:
   ```bash
   docker compose up -d
   ```
4. Buka browser dan cek `http://localhost:8080`. Jika tampil, artinya environment laptopmu sudah 100% sama dengan laptop BE.
5. Buat branch fitur pertamamu dari `dev` (contoh untuk layout awal):
   ```bash
   git checkout -b feat/fe-layout-login
   ```

---

## 3. Workflow Harian (Daily Routine)

### A. Saat Mulai Kerja (Pagi / Awal Sesi — FE & BE)
Selalu tarik update terbaru dari `dev` sebelum mulai ngoding agar tidak ketinggalan perubahan partner:
```bash
docker compose up -d
git checkout dev
git pull origin dev
```
Lalu pindah ke branch fitur aktifmu (atau buat branch fitur baru) dan gabungkan `dev` terbaru:
```bash
git checkout -b feat/fe-nama-fitur
# atau jika branch sudah ada:
git checkout feat/fe-nama-fitur
git merge dev
```

---

### B. Alur Kerja Khusus FE (Kamu)
1. **Cek Kontrak Data di [PRD.md](PRD.md):**
   - Pastikan nama variabel yang kamu pakai di View (`$summary`, `$items`, `$barang_list`, `$peminjam_list`, dll.) sama persis dengan Data Contract.
   - Pastikan atribut `name="..."` di `<input>` / `<select>` / `<textarea>` sama persis dengan kontrak form.
2. **Aturan Wajib di Setiap View Form:**
   - Selalu sertakan `<?= csrf_field() ?>` di dalam semua `<form method="post">`.
   - Selalu siapkan area tampilan flashdata `session()->getFlashdata('success')`, `session()->getFlashdata('error')`, dan `session()->getFlashdata('errors')`.
   - Untuk nilai kosong dari DB (`validator_name`, `tgl_balik`, `catatan`), tampilkan `-` agar rapi seperti spreadsheet.
3. **Bangun UI Mobile-First di `app/Views/**` & `public/assets/**`:**
   - Kerjakan tampilan **HP terlebih dahulu** (Card List, tombol ibu jari, bottom navigation), baru sesuaikan tampilan **Desktop** (Tabel, sidebar/top bar).
4. **Uji Sebelum Commit:**
   - Buka `http://localhost:8080` di browser.
   - Tekan `F12` → aktifkan **Device Toolbar** → cek di ukuran **360×800** dan **390×844** (pastikan tidak ada *horizontal scroll* yang merusak layout), lalu cek juga ukuran Desktop.
5. **Jika butuh field/key baru dari Controller:**
   - Jangan ubah Controller sendiri. Catat kebutuhannya dan kabari BE untuk ditambahkan ke Data Contract.

---

### C. Alur Kerja Khusus BE (Temanmu)
1. **Prioritaskan Dummy Controller di Awal (Hari 2):**
   - Buat seluruh Route inti di `app/Config/Routes.php` dan Controller (`AuthController`, `DashboardController`, `BarangController`, `PeminjamController`, `PeminjamanController`) dengan **array dummy** persis seperti Data Contract di [PRD.md](PRD.md).
   - Push ke `dev` secepat mungkin agar FE bisa langsung preview semua halaman tanpa menunggu database selesai.
2. **Bangun Database & Model:**
   - Buat 4 Migrations (`users`, `barang`, `peminjam`, `peminjaman_aset`) dan Seeder (akun admin awal + sampel data Samata).
   - Implementasikan `AuthFilter` agar route selain `/login` otomatis redirect jika belum login.
   - Implementasikan seluruh logika **stok otomatis** (`store`, `update`, `validasi`, `batal-validasi`, `delete`) di dalam **Database Transaction** (`$db->transStart()` ... `$db->transComplete()`).
3. **Sambungkan Controller ke Model Nyata:**
   - Ganti array dummy dengan data dari MySQL, pastikan **nama key array tetap 100% sama** dengan Data Contract agar View FE tidak error.
4. **Uji Sebelum Commit:**
   - Cek isi tabel langsung lewat phpMyAdmin (`http://localhost:8081`).
   - Tes kasus pinggiran: input jumlah melebihi `stok_tersedia`, validasi balik, batal validasi saat stok tidak cukup, dan tolak hapus Master Barang/Peminjam yang sedang dipinjam aktif (`sudah_balik = 'T'`).

---

### D. Saat Selesai 1 Fitur / Selesai Kerja (Sore Hari — FE & BE)
1. Cek file apa saja yang berubah (pastikan kamu **tidak** mengubah file milik partner):
   ```bash
   git status
   ```
2. Commit dengan pesan yang jelas (`feat(fe): ...` atau `feat(be): ...`):
   ```bash
   git add .
   git commit -m "feat(fe): buat card list dashboard mobile-first"
   git push -u origin feat/fe-nama-fitur
   ```
3. Merge ke `dev` (lewat Pull Request di GitHub/GitLab atau merge langsung jika sudah disepakati):
   ```bash
   git checkout dev
   git pull origin dev
   git merge feat/fe-nama-fitur
   git push origin dev
   ```
4. **Kabari partner di chat:** *"Sudah merge fitur X ke `dev`, silakan `git pull origin dev`."*
5. Matikan container Docker saat laptop mau dimatikan:
   ```bash
   docker compose down
   ```

---

## 4. Workflow Step-by-Step Per Fase (Hari 1–10 + Sync Point)

| Hari | Tugas FE (Kamu) | Tugas BE (Temanmu) | Sync Point (Titik Temu) |
| :--- | :--- | :--- | :--- |
| **Hari 1** | Sepakati PRD & bahas konsep tampilan UI. Clone repo setelah BE siap, tes `docker compose up -d`. | Init Git (`main` + `dev`), setup CI4 + Docker Compose + MySQL + phpMyAdmin, push ke `dev`. | **Sync #1:** `localhost:8080` & `localhost:8081` jalan di kedua laptop. |
| **Hari 2** | Buat base layout (top bar + bottom nav HP / sidebar desktop) + halaman `auth/login`. | Buat `Routes.php`, 4 Migrations + Seeder sampel Samata, dan semua Controller dalam **mode dummy**. | **Sync #2:** FE pull `dev` dan bisa langsung buka `/login`, `/dashboard`, `/barang`, `/peminjam` pakai data dummy. |
| **Hari 3–4** | Bangun halaman `barang/index` & `peminjam/index` (Card List HP + Tabel Desktop + Modal CRUD + flash/error). | Implementasi Login/Logout + `AuthFilter` + CRUD nyata Master Barang & Master Peminjam di MySQL. | **Sync #3:** Login asli jalan, CRUD Master Barang & Master Peminjam tersimpan ke MySQL. |
| **Hari 5–6** | Bangun halaman `dashboard/index` (4 KPI Card, search & filter status, Card List HP / Tabel Desktop, Modal Catat Keluar & Edit). | Sambungkan Query Dashboard (`summary` + `items` + dropdown options) + logika stok otomatis di `store`, `update`, `delete`. | **Sync #4:** Catat aset keluar dari HP/Desktop otomatis mengurangi `stok_tersedia` di Master Barang. |
| **Hari 7–8** | Bangun modal/aksi cepat **Validasi Balik** & **Batal Validasi** (default tgl balik hari ini + input `catatan` minus). | Implementasi endpoint `validasi` & `batal-validasi` (auto-isi `validated_by` dari session + kembalikan stok). | **Sync #5:** Alur penuh spreadsheet Samata (`T → Y`, validator otomatis, catatan minus) jalan end-to-end. |
| **Hari 9–10** | Uji responsif langsung di HP asli via Wi-Fi lokal, rapikan empty state & spacing, siapkan alur demo. | Uji edge-case stok, cek proteksi CSRF & `AuthFilter`, siapkan Seeder bersih untuk demo ke pembimbing. | **Sync #6:** Merge `dev` → `main` & **Demo MVP ke pembimbing**. |

---

## 5. Panduan Situasi Umum & Perintah Penting

### A. Bagaimana Jika Perlu Menambah Kolom/Field Baru di Tengah Jalan?
1. **Diskusikan dulu (2 menit):** FE & BE sepakat nama field dan tipe datanya.
2. **Update [PRD.md](PRD.md)** agar dokumentasi tetap sinkron.
3. **BE** menambah migrasi/kolom DB + mengirim key baru tersebut di Controller → push ke `dev`.
4. **FE** `git pull origin dev` → menambahkan input/tampilan field baru di View.

### B. Cara Uji Tampilan Langsung dari HP Asli (Simulasi Gudang Samata)
1. Pastikan laptop dan HP terhubung ke **Wi-Fi yang sama**.
2. Cari IP lokal laptop di terminal Windows (`ipconfig`, lihat bagian *IPv4 Address*, misal `192.168.1.15`).
3. Pastikan `docker compose up -d` sedang berjalan di laptop.
4. Di browser HP, buka `http://192.168.1.15:8080` (jika tidak bisa diakses, izinkan port `8080` pada Windows Firewall untuk jaringan Private).

### C. Kumpulan Perintah Docker & CI4 Paling Sering Dipakai
| Kebutuhan | Perintah |
| :--- | :--- |
| Jalankan server & DB | `docker compose up -d` |
| Matikan server & DB | `docker compose down` |
| Cek container yang aktif | `docker compose ps` |
| Lihat log error PHP/Apache | `docker compose logs -f app` |
| Jalankan migrasi tabel (BE / setelah pull update DB) | `docker compose exec app php spark migrate` |
| Isi data awal / sampel Samata | `docker compose exec app php spark db:seed DatabaseSeeder` |
| Reset ulang semua tabel & migrasi (hati-hati, hapus data!) | `docker compose exec app php spark migrate:refresh` |
