# Workflow Tim (v2) — Web Manajemen Dashboard RajaSewa (Samata)

> **Acuan Produk & UI:** [PRD.md](PRD.md) | [design.md](../design.md)  
> **Skema Tim (Diperbarui):** 2 Orang dengan peran **Full-Stack Developer** + **Data, QA Tester Mobile, & Dokumentasi** agar sprint cepat **1–2 minggu** berjalan lancar tanpa saling tunggu dan tanpa konflik Git.

---

## 1. Pembagian Peran Tim (2 Orang)

| Peran | Penanggung Jawab | Fokus Utama |
| :--- | :--- | :--- |
| **Full-Stack Developer** | **Kamu (dibantu AI)** | Setup Docker + CodeIgniter 4 + MySQL, migrasi & seeder database, logika stok otomatis, seluruh tampilan mobile-first sesuai `design.md`, perbaikan bug, dan manajemen Git. |
| **Data, QA Mobile, & Dokumentasi** | **Temanmu** | Mengumpulkan & merapikan data riil aset Samata (barang, stok, peminjam), mengetes setiap fitur langsung dari HP asli menggunakan checklist QA, melaporkan bug, serta menyusun panduan pemakaian & bahan demo ke pembimbing. |

> **Kenapa skema ini efektif?**  
> Tidak ada hambatan teknis atau konflik merge kode, sementara seluruh aspek penting proyek (**kodingan, data asli gudang Samata, uji coba langsung di HP, dan materi presentasi**) tetap tergarap tuntas dalam 1–2 minggu.

---

## 2. Alur Kerja Git & Docker (Simpel untuk 1 Coder Utama)

Karena coding terpusat di satu orang, alur Git dibuat sangat ringkas:
- **`main`:** Branch stabil yang siap didemokan ke pembimbing.
- **`dev`:** Branch kerja harian per fitur (setelah 1 modul selesai & dites QA, merge `dev` → `main`).
- **Docker Compose:** 3 container ringan (`app` di `localhost:8080`, `db` MySQL 8 port `3306`, `phpmyadmin` di `localhost:8081`).
- **Temanmu (QA/Data)** tidak wajib menginstall Docker atau ngoding; cukup akses aplikasi lewat browser HP di Wi-Fi yang sama (`http://<IP-Laptop>:8080`) untuk mengetes fitur.

---

## 3. Workflow Masing-Masing Orang

### A. Workflow Orang 1 — Full-Stack Developer (Kamu)

#### Tahap 1: Pondasi Project & Database (Hari 1–2)
1. Buat branch `dev` dari `main` (`git checkout -b dev`).
2. Setup **CodeIgniter 4 + `docker-compose.yml` + `Dockerfile` + `.env`**.
3. Jalankan `docker compose up -d` dan pastikan `http://localhost:8080` & `http://localhost:8081` menyala normal.
4. Buat 4 **Migrations** (`users`, `barang`, `peminjam`, `peminjaman_aset`) dan **Seeder** awal (akun admin + sampel data Samata dari spreadsheet).
5. Jalankan `docker compose exec app php spark migrate` dan `db:seed`.

#### Tahap 2: Fitur Backend & Logika Stok (Hari 3–4)
1. Implementasikan **Login, Logout, dan `AuthFilter`**.
2. Implementasikan CRUD **Master Barang** (`/barang`) dan **Master Peminjam** (`/peminjam`), termasuk proteksi tolak hapus jika masih sedang dipinjam aktif (`sudah_balik = 'T'`).
3. Implementasikan CRUD **Peminjaman Aset** (`/dashboard`, `store`, `update`, `delete`) dan aksi **Validasi Balik** (`validasi`) serta **Batal Validasi** (`batal-validasi`) dengan **logika stok otomatis di dalam Database Transaction**.

#### Tahap 3: Tampilan Mobile-First Sesuai `design.md` (Hari 5–7)
1. Pasang **Tailwind CSS + Alpine.js/Vanilla JS** serta token warna & tipografi **Plus Jakarta Sans** dari `design.md`.
2. Bangun shell navigasi (**Top Bar Charcoal + Bottom Nav 3 Tab** di HP, **Sidebar Charcoal** di Desktop).
3. Bangun 4 halaman inti lengkap dengan Card List (HP), Tabel (Desktop), Modal/Bottom Sheet, flashdata, dan empty state:
   - `auth/login`
   - `dashboard/index` (KPI, Filter/Search, Catat Keluar, Validasi Balik)
   - `barang/index`
   - `peminjam/index`

#### Tahap 4: Integrasi Data Riil, Bugfix QA, & Audit Akhir (Hari 8–10)
1. Masukkan data riil barang & peminjam Samata yang sudah dirapikan temanmu ke Seeder/DB.
2. Perbaiki semua temuan bug/UX dari hasil tes HP temanmu.
3. Jalankan audit akhir **`antislop` (Mode After)** untuk merapikan detail UI/aksesibilitas.
4. Merge `dev` → `main` (`git checkout main && git merge dev && git push origin main`) untuk versi demo final.

---

### B. Workflow Orang 2 — Data, QA Tester Mobile, & Dokumentasi (Temanmu)

#### Tahap 1: Siapkan Data Riil Gudang Samata (Hari 1–3)
Kumpulkan daftar aset & peminjam yang rapi (bisa di Google Sheets / Excel) dengan kolom sederhana berikut agar mudah dimasukkan ke sistem:
- **Sheet 1 — Daftar Barang:** `Nama Barang` | `Kategori` (Kamera/Drone/Audio/Event/Lainnya) | `Stok Total` | `Kondisi` (Baik/Rusak Ringan/Perbaikan) | `Catatan`
- **Sheet 2 — Daftar Peminjam/Kru:** `Nama` | `No. HP / WA (opsional)` | `Keterangan` (Kru/Penyewa/Instansi)
- Jika ada **logo resmi RajaSewa** (PNG transparan), kumpulkan juga untuk dipasang di header & halaman login.

#### Tahap 2: QA Testing Langsung dari HP (Hari 5–8)
Buka aplikasi dari browser HP via Wi-Fi lokal (`http://<IP-Laptop>:8080`) lalu uji checklist berikut satu per satu:
- [ ] **Login:** Coba password salah (muncul pesan error), lalu login benar (masuk Dashboard). Coba buka `/dashboard` tanpa login (harus balik ke `/login`).
- [ ] **Master Barang:** Tambah 1 barang baru, edit stoknya, cari barang di kotak pencarian.
- [ ] **Master Peminjam:** Tambah 1 peminjam dengan No. HP, klik tombol `Chat WA` (pastikan mengarah ke WhatsApp dengan benar).
- [ ] **Catat Aset Keluar:** Catat peminjaman 1 barang → cek di Master Barang apakah `stok_tersedia` berkurang otomatis.
- [ ] **Uji Stok Habis:** Coba pinjam jumlah melebihi `stok_tersedia` → sistem harus menolak dengan pesan jelas.
- [ ] **Validasi Balik:** Klik `Validasi Balik`, isi catatan mis. *"baterai minus 1"* → cek status berubah `Sudah Balik`, nama validator terisi otomatis, dan `stok_tersedia` bertambah kembali.
- [ ] **Batal Validasi:** Coba klik `Batal Validasi` → status kembali `Belum Balik` dan stok berkurang lagi.
- [ ] **Kenyamanan Layar HP:** Pastikan teks tidak kepotong, tidak perlu geser layar ke samping (*horizontal scroll*), dan semua tombol enak ditekan jempol.

#### Tahap 3: Cara Lapor Bug (Singkat & Jelas)
Setiap menemukan error atau tampilan aneh di HP, kirim ke chat dengan format 3 baris:
1. **Halaman:** (mis. Dashboard / Master Barang)
2. **Yang dilakukan:** (mis. Klik tombol Validasi Balik pada SONY A7)
3. **Hasil / Screenshot:** (kirim screenshot HP + penjelasan singkat)

#### Tahap 4: Dokumentasi & Persiapan Demo Pembimbing (Hari 8–10)
1. Ambil screenshot alur utama dari HP & Desktop (Login, Dashboard, Catat Keluar, Validasi Balik, Master Barang).
2. Buat **Panduan Singkat Penggunaan (1–2 halaman)** untuk staf gudang Samata.
3. Siapkan poin presentasi demo ke pembimbing (masalah spreadsheet manual → solusi dashboard mobile-first → demo langsung dari HP).

---

## 4. Roadmap Sprint Cepat (10 Hari Kerja / 2 Minggu)

| Hari | Orang 1 — Full-Stack (Kamu) | Orang 2 — Data, QA, & Docs (Temanmu) | Target Milestone |
| :--- | :--- | :--- | :--- |
| **Hari 1–2** | Setup Docker Compose + CI4 + MySQL + 4 Migrations + Seeder sampel. | Kumpulkan daftar barang riil Samata, daftar peminjam, & file logo RajaSewa (jika ada). | Server lokal (`localhost:8080`) & database siap. |
| **Hari 3–4** | Implementasi Auth + CRUD Master Barang & Peminjam + Logika Stok Peminjaman & Validasi. | Rapikan & serahkan Sheet Data Barang & Peminjam Samata. | Seluruh alur backend & stok berjalan akurat. |
| **Hari 5–7** | Implementasi seluruh UI Mobile-First (`design.md`) untuk 4 layar & modal/bottom sheet. | Mulai uji awal tampilan Login, Master Barang, & Master Peminjam dari HP. | Seluruh 4 layar MVP selesai & bisa dibuka di HP. |
| **Hari 8** | Masukkan data riil Samata + tes menyeluruh alur Validasi Balik & Batal Validasi. | Jalankan penuh **Checklist QA Testing HP** & kirim daftar temuan bug/UX. | Semua skenario inti teruji di HP asli. |
| **Hari 9** | Perbaiki temuan bug QA + jalankan audit akhir `antislop` (Mode After). | Ambil screenshot HP/Desktop, buat panduan singkat & materi presentasi. | Aplikasi bersih, rapi, dan siap demo. |
| **Hari 10** | Merge `dev` → `main` & uji coba terakhir sebelum presentasi. | Latihan alur demo bareng + presentasi ke pembimbing. | **Demo MVP ke Pembimbing.** |

---

## 5. Panduan Teknis Cepat (Akses HP & Perintah Docker)

### Cara Buka Aplikasi dari HP Temanmu (Wi-Fi yang Sama)
1. Di laptopmu (Windows), jalankan `ipconfig` di PowerShell/CMD dan catat **IPv4 Address** (contoh: `192.168.1.15`).
2. Pastikan container sedang menyala (`docker compose up -d`).
3. Minta temanmu buka di browser HP: `http://192.168.1.15:8080` *(jika tidak terhubung, izinkan port `8080` di Windows Defender Firewall untuk jaringan Private)*.

### Perintah Docker & CI4 Harian
| Kebutuhan | Perintah |
| :--- | :--- |
| Mulai kerja (nyalakan server & DB) | `docker compose up -d` |
| Selesai kerja (matikan server & DB) | `docker compose down` |
| Cek status container | `docker compose ps` |
| Lihat log error PHP/Apache | `docker compose logs -f app` |
| Jalankan migrasi tabel | `docker compose exec app php spark migrate` |
| Isi data awal / sampel Samata | `docker compose exec app php spark db:seed DatabaseSeeder` |
| Reset ulang semua tabel (hapus data lama!) | `docker compose exec app php spark migrate:refresh` |
