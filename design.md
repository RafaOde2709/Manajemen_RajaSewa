# Design System & UI Blueprint — Dashboard Manajemen Aset RajaSewa (Samata)

> **Acuan Produk:** [docs/PRD.md](docs/PRD.md) & [docs/WORKFLOW_TIM.md](docs/WORKFLOW_TIM.md)  
> **Referensi Brand:** `rajasewa.kotaknarsis.com` (diobservasi dari rekaman layar pengguna)  
> **Design Read:** Panel operasional gudang untuk petugas lapangan (HP) dan admin (desktop), bahasa visual "ledger gudang" bersih dengan bingkai charcoal RajaSewa, **Dial: ENERGY 2 / RHYTHM 2 / MOTION 2**.  
> **Gaya & Mode:** **Bersih & Operasional** (Mode Terang + *Dark Charcoal Shell* khas RajaSewa + motif status persegi `T`/`Y` dari spreadsheet Samata), responsif HP, Tablet, dan Desktop.

---

## 1. Identitas Visual & Arah Peningkatan

### DNA Brand dari `rajasewa.kotaknarsis.com` yang Dipertahankan
- **Latar kerja terang & bersih:** Putih (`#FFFFFF`) dan abu sangat terang (`#F8FAFC`) agar mudah dibaca di gudang/lapangan dari layar HP.
- **Charcoal gelap untuk bingkai brand:** Warna `#1E2229` (seperti header & footer web RajaSewa) digunakan pada Top Bar HP dan Sidebar Desktop agar identitas RajaSewa langsung terasa.
- **Aksen Hijau Daun khas RajaSewa:** Warna hijau merek `#60AD5E` (border/aksen) dan `#2F6F2E` (tombol/teks utama >= 6.1:1 WCAG AA) persis seperti stylesheet web `rajasewa.kotaknarsis.com`. Logo resmi `RajaSewa` disiapkan slotnya agar bisa langsung diganti file logo asli tanpa membuat ikon buatan.

### Peningkatan dari Web Lama (Agar Lebih Modern & Tidak Kaku)
- **Hierarki operasional yang jelas:** Angka **Belum Balik (`T`)** dan tombol **Validasi Balik** dibuat paling mudah ditemukan dalam 1 detik di HP, tanpa dekorasi atau gradien berlebihan.
- **Tipografi rapi & sejajar:** Memakai **Plus Jakarta Sans** dengan `tabular-nums` untuk seluruh angka KPI, jumlah unit, stok, dan tanggal.
- **Proporsi lega & ramah ibu jari:** Semua tombol, filter, input, dan tab navigasi memiliki tinggi minimal **`44px`**, dengan jarak antar-kartu yang konsisten.
- **Batas radius & bayangan terukur:** Kartu memakai `rounded-xl` (`12px`), tombol/input memakai `rounded-lg` (`8px`), badge memakai `rounded-md` (`6px`). Elemen harian duduk datar dengan border tipis `#E2E8F0`; shadow hanya digunakan untuk mengangkat **Modal / Bottom Sheet** dan **Toast**.

---

## 2. Token Desain (`:root` CSS & Pemetaan Tailwind)

Salin blok token ini ke file CSS utama (`public/assets/css/app.css`) agar konsisten di seluruh View:

```css
:root {
  /* Surface & Canvas */
  --bg-canvas: #F8FAFC;      /* Tailwind: bg-slate-50 */
  --bg-surface: #FFFFFF;     /* Tailwind: bg-white */
  --bg-shell-dark: #1E2229;  /* Sidebar desktop & top bar mobile */
  --bg-shell-hover: #2A303A; /* Hover item sidebar gelap */
  --border-subtle: #E2E8F0;  /* Tailwind: border-slate-200 */
  --border-strong: #CBD5E1;  /* Tailwind: border-slate-300 */

  /* Typography */
  --text-primary: #0F172A;   /* Tailwind: text-slate-900 */
  --text-secondary: #475569; /* Tailwind: text-slate-600 */
  --text-muted: #64748B;     /* Tailwind: text-slate-500 */
  --text-on-dark: #F8FAFC;   /* Teks utama di sidebar/top bar gelap */
  --text-on-dark-muted: #94A3B8;

  /* Brand RajaSewa (dari CSS live rajasewa.kotaknarsis.com) */
  --brand-primary: #2F6F2E;       /* Hijau utama (6.18:1 vs putih): CTA primer, link aktif */
  --brand-primary-hover: #245723; /* Hover CTA primer */
  --brand-primary-soft: #F3F9F2;  /* Latar highlight lembut */
  --brand-green: #60AD5E;         /* Hijau merek RajaSewa: border aksen & highlight */

  /* Semantik Operasional */
  --status-out-bg: #FEF3C7;       /* Belum Balik (T) - latar amber terang */
  --status-out-text: #B45309;     /* Belum Balik (T) - teks kontras tinggi */
  --status-out-border: #F59E0B;   /* Belum Balik (T) - border/indikator */

  --status-back-bg: #ECFDF5;      /* Sudah Balik (Y) - latar emerald lembut */
  --status-back-text: #047857;    /* Sudah Balik (Y) - teks kontras tinggi */
  --status-back-border: #A7F3D0;

  --danger-solid: #DC2626;        /* Aksi Hapus / stok habis */
  --danger-bg: #FEF2F2;
  --danger-text: #B91C1C;

  /* Radius & Elevation */
  --radius-card: 12px;   /* rounded-xl */
  --radius-control: 8px; /* rounded-lg */
  --radius-badge: 6px;   /* rounded-md */
  --shadow-modal: 0 20px 25px -5px rgb(15 23 42 / 0.14), 0 8px 10px -6px rgb(15 23 42 / 0.08);
}
```

### Aturan Penggunaan Warna (Biar Tidak Ramai)
- **Aksen Hijau RajaSewa (`#2F6F2E` / `#60AD5E`)** hanya dipakai di titik keputusan penting: tombol utama (`+ Catat Keluar`, `Validasi Balik`, `Simpan`), tab navigasi aktif, dan focus ring input.
- **Amber (`#B45309` / `#FEF3C7`)** dikhususkan untuk status **Belum Balik (`T`)** dan kondisi *Rusak Ringan* agar mata langsung menangkap item yang butuh tindak lanjut.
- **Emerald (`#047857` / `#ECFDF5`)** dikhususkan untuk status **Sudah Balik (`Y`)**, stok tersedia, dan notifikasi sukses.
- **Merah (`#DC2626`)** hanya untuk aksi destruktif (**Hapus**), **Stok Habis (`0`)**, dan pesan error.

### Tipografi
- **Font:** `Plus Jakarta Sans`, fallback `system-ui, -apple-system, sans-serif`.
- **Skala:**
  - Judul Halaman (`h1`): `20px` (HP) / `24px` (Desktop), `font-bold`, `tracking-tight`
  - Angka KPI: `24px–28px`, `font-bold`, `tabular-nums`
  - Judul Kartu / Nama Barang: `15px–16px`, `font-semibold`
  - Teks Isi & Tabel: `14px`, `leading-relaxed`
  - Label Meta / Tanggal: `12px–13px`, `text-slate-500`, `tabular-nums`

---

## 3. Struktur Shell & Navigasi (Mobile-First)

### Tampilan HP (`< 1024px`)
- **Top Bar (`h-14`, sticky top, bg `#1E2229`):**
  - Kiri: `[LOGO]` (atau wordmark **RajaSewa** hijau-putih + label kecil `Samata`).
  - Kanan: Nama admin aktif (mis. `Ahyar`) + tombol `Keluar` (form `POST /logout`).
- **Konten Utama:** `px-4 pt-4 pb-24` (ruang bawah aman agar konten terbawah tidak ketutup Bottom Nav).
- **Bottom Navigation (`h-16`, fixed bottom, bg `#FFFFFF`, border-t `#E2E8F0`):**
  - 3 menu persis sesuai PRD: **Dashboard** (`/dashboard`), **Barang** (`/barang`), **Peminjam** (`/peminjam`).
  - Tiap tab memiliki tinggi penuh (`>= 44px`), ikon SVG tegas (bukan emoji), dan label teks.
  - Tab aktif ditandai garis tipis hijau `#2F6F2E` di sisi atas + ikon & teks `text-raja-700 font-semibold`.

### Tampilan Desktop (`>= 1024px`)
- **Sidebar Kiri Tetap (`w-60`, bg `#1E2229`):**
  - Atas: Brand **RajaSewa** + sublabel `Manajemen Aset Samata`.
  - Tengah: 3 menu navigasi dengan indikator aktif (`bg-raja-500/15 text-raja-400 border-l-2 border-raja-500`).
  - Bawah: Info akun login (`Ahyar`) + tombol `Keluar`.
- **Area Konten Utama:** `flex-1 bg-slate-50`, kontainer `max-w-6xl mx-auto px-6 py-6`.

---

## 4. Blueprint 4 Layar Inti

### A. Halaman Login (`/login`)
- Latar `#F8FAFC` dengan satu kartu putih (`max-w-sm`, `rounded-xl`, `border-slate-200`, `p-6`) di tengah layar — langsung muat di layar HP tanpa scroll.
- Header kartu: Wordmark **RajaSewa** (placeholder `[LOGO]` sampai file logo resmi tersedia) + judul `Masuk Dashboard Samata`.
- Field: `username`, `password` (dengan tombol tampil/sembunyikan password), `<?= csrf_field() ?>`, dan tombol penuh `Masuk` (`bg-raja-700`, `min-h-[44px]`).
- Alert merah di atas form apabila login gagal (`session()->getFlashdata('error')`).

### B. Dashboard & Aset Keluar (`/dashboard`)
1. **Header Bar & CTA Utama:**
   - Judul `Aset Dipinjam / Keluar` + tombol utama **`+ Catat Keluar`** (lebar penuh di bawah judul pada HP, atau di sisi kanan pada Desktop).
2. **Strip KPI (Grid 2×2 di HP, 4 kolom di Desktop):**
   - **Kartu 1 (Prioritas — border kiri/atas amber halus):** `Belum Balik` (`$summary['belum_balik']`) — paling menonjol karena butuh tindakan.
   - **Kartu 2:** `Unit di Luar` (`$summary['total_unit_keluar']`).
   - **Kartu 3:** `Sudah Balik` (`$summary['sudah_balik']`).
   - **Kartu 4:** `Jenis Barang` (`$summary['total_jenis_barang']`).
3. **Bar Pencarian & Filter Cepat:**
   - Input cari (`Cari barang atau peminjam...`) + 3 tombol filter horizontal (`Semua` | `Belum Balik` | `Sudah Balik`), masing-masing `min-h-[44px]`.
4. **Daftar Transaksi (Adaptif):**
   - **Di HP — Card List (`lg:hidden`):**
     - **Baris Atas:** Nama Barang (`SONY A7 MARK 2`, tebal) + chip jumlah (`1 unit`) di kiri, Badge Status (`Belum Balik` amber / `Sudah Balik` hijau) di kanan.
     - **Baris Tengah:** Peminjam (`PANJI`) + `Tgl Pinjam`. Jika sudah balik: baris tambahan `Validasi: AHYAR • 29/07/2024`. Jika ada `catatan`: tampilkan kotak catatan singkat di bawahnya.
     - **Baris Aksi (bawah kartu, dipisah `border-t`):**
       - Jika status `T`: tombol utama **`Validasi Balik`** (`bg-raja-700 text-white`, lebar dominan, `min-h-[44px]`) + tombol ikon `Edit` & `Hapus`.
       - Jika status `Y`: tombol sekunder `Batal Validasi` + tombol ikon `Edit` & `Hapus`.
   - **Di Desktop — Tabel (`hidden lg:block`):**
     - Kolom berurutan: `Nama Barang`, `Jml`, `Peminjam`, `Tgl Pinjam`, `Status`, `Validasi & Tgl Balik`, `Catatan`, `Aksi`.
5. **Modal / Bottom Sheet (Tampil dari bawah di HP, tengah di Desktop):**
   - **Modal Catat / Edit Keluar:** Select `barang_id` (tampilkan `nama_barang (Tersedia: X)`), Select `peminjam_id`, Input `jumlah` (min `1`), Input `tgl_pinjam` (default hari ini), Textarea `catatan`.
   - **Modal Validasi Balik:** Ringkasan nama barang + peminjam + jumlah (read-only agar tidak salah validasi), Input `tgl_balik` (default hari ini), Textarea `catatan` (placeholder `Opsional: aman / ada minus...`), tombol **`Konfirmasi Barang Balik`**.

### C. Master Barang (`/barang`)
- Bar atas: Judul `Master Barang` + tombol `+ Tambah Barang`.
- Filter: Input cari (`Cari nama atau kode barang...`) + dropdown kondisi (`Semua`, `Baik`, `Rusak Ringan`, `Perbaikan`).
- **HP (Card List):** Nama Barang + Kode/Kategori, badge kondisi, dan indikator stok tegas (`Tersedia 1 / 2` — teks merah jika `0`), plus tombol `Edit` & `Hapus`.
- **Desktop (Tabel):** `Kode`, `Nama Barang`, `Kategori`, `Stok (Tersedia/Total)`, `Kondisi`, `Catatan`, `Aksi`.
- **Modal Tambah / Edit Barang:** `kode_barang`, `nama_barang`, `kategori`, `stok_total`, `kondisi`, `catatan`.

### D. Master Peminjam (`/peminjam`)
- Bar atas: Judul `Master Peminjam` + tombol `+ Tambah Peminjam`.
- Filter: Input cari (`Cari nama peminjam...`).
- **HP (Card List):** Nama Peminjam, Keterangan (`Kru Lapangan`, dll.), badge jumlah sedang pinjam (`1 aktif` jika `> 0`), tombol cepat **`Chat WA`** (jika `no_hp` ada, link `https://wa.me/...`), plus `Edit` & `Hapus`.
- **Desktop (Tabel):** `Nama`, `No. HP / WA`, `Keterangan`, `Sedang Pinjam`, `Aksi`.
- **Modal Tambah / Edit Peminjam:** `nama`, `no_hp`, `keterangan`.

---

## 5. Standar Interaksi, State, & Aksesibilitas

- **Empty State Informatif:**
  - Data masih kosong: jelaskan penyebab + berikan tombol aksi (contoh: *"Belum ada aset keluar yang tercatat. Mulai catat barang yang keluar dari Samata."* + tombol `+ Catat Keluar`).
  - Hasil pencarian/filter kosong: tampilkan *"Tidak ditemukan data untuk filter ini."* + tombol `Reset Filter`.
- **Notifikasi Flashdata:** Banner sukses (hijau) / error (merah) di atas konten utama yang bisa ditutup manual, plus pesan error merah persis di bawah field input saat validasi form gagal.
- **Konfirmasi Aksi Kritis:** Hapus data dan Batal Validasi wajib meminta konfirmasi jelas sebelum submit `POST`.
- **Aksesibilitas Dasar:**
  - Semua `<button>` dan `<a href>` memiliki `cursor-pointer` dan `focus-visible:ring-2 focus-visible:ring-raja-700 focus-visible:ring-offset-2`.
  - Semua tombol ikon saja wajib punya `aria-label` (mis. `aria-label="Edit SONY A7 MARK 2"`).
  - Semua modal dapat ditutup dengan tombol `Escape` dan klik backdrop.
  - Tanpa emoji dekoratif pada label tombol, judul, atau status (gunakan teks jelas dan ikon SVG yang relevan).
