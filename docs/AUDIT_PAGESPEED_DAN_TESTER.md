# Pedoman Audit PageSpeed Insights & Catatan Tester — Manajemen RajaSewa

> **Tanggal Audit:** 16 Desember 2026  
> **Sumber 1 (PageSpeed Insights):** `https://pagespeed.web.dev/analysis/https-owned-petition-loving-hire-trycloudflare-com/4ip3ayegjbdjgw4ewa282m?form_factor=desktop`  
> **URL Asli Diuji:** `https://owned-petition-loving-hire.trycloudflare.com/` → *redirect 302* ke `/login` (`Masuk Dashboard - RajaSewa Samata`)  
> **Engine:** Lighthouse `13.8.0` (`HeadlessChromium 158.0.8127.107`)  
> **Sumber 2 (Catatan Tester):** `"react navbar lambat"`, `"react kategori lambat"`, `"warna header"`  
> **Catatan Stack:** Workspace aktif ini menggunakan **CodeIgniter 4 (PHP SSR) + Tailwind CSS v4 + Vanilla JS** (`package.json`), bukan React.js. Istilah *"react"* dari tester merujuk pada **reaksi/responsivitas UI** saat klik navbar & filter kategori/status.

---

## 1. Ringkasan Skor & Metrik PageSpeed Insights

| Kategori / Metrik | Desktop | Mobile | Keterangan |
| :--- | :---: | :---: | :--- |
| **Performance** | **98 / 100** | **98 / 100** | Terpotong `-2` poin hanya dari **Speed Index** |
| **Accessibility** | **100 / 100** | **100 / 100** | 0 gagal di `/login` (namun header `/dashboard` belum diuji karena terhalang login) |
| **Best Practices** | **100 / 100** | **100 / 100** | 0 gagal berpoin, namun ada **5 Security Header High-Severity** (*unscored*) |
| **SEO** | **50 / 100** | **50 / 100** | **3 audit gagal** |
| **FCP** | `0.2 s` (`241 ms`) | `0.9 s` (`901 ms`) | Hijau (`+10/10`) |
| **LCP** | `0.2 s` (`241 ms`) | `0.9 s` (`901 ms`) | Hijau (`+25/25`) — *element render delay*: `2,440 ms` (Desktop) / `2,300 ms` (Mobile) |
| **TBT** | `0 ms` | `0 ms` | Hijau (`+30/30`) |
| **CLS** | `0.001` | `0` | Hijau (`+25/25`) — geser `0.001` di Desktop pada `<div class="space-y-6 max-w-md">` akibat swap font |
| **Speed Index (SI)** | **`1.6 s`** (`1,580 ms`) | **`3.8 s`** (`3,779 ms`) | **Oranye (`+8/10`)** — satu-satunya pengurang skor Performance |
| **Max Critical Path Latency** | **`2,861 ms`** | **`2,414 ms`** | Navigasi awal `/login` saja memakan `1,596 ms` (Desktop) / `1,515 ms` (Mobile) |

---

## 2. Daftar Lengkap Masalah yang Ditemukan

### A. Temuan PageSpeed Insights (Desktop & Mobile)

1. **CodeIgniter 4.7.7 Debug Toolbar Aktif di Publik (`.env`)**
   - Ikon api oranye DebugBar terlihat di screenshot Desktop & Mobile.
   - Memicu request render-blocking `/?debugbar` (`1.5 KiB`, selesai di `2,412 ms` Desktop / `2,256 ms` Mobile).
   - Menimbulkan **13 link tidak bisa di-crawl** (`Links are not crawlable`) pada audit SEO karena `<a>` di DebugBar memakai `data-tab` / `data-toggle` tanpa `href`.
   - Data `ci-timeline` menunjukkan waktu eksekusi PHP untuk `/login` saja mencapai **`308.8 ms – 420.6 ms`**.
   - **Lokasi:** `.env` (`CI_ENVIRONMENT = development`), `app/Config/Filters.php` (`toolbar`).

2. **Cache Policy & Kompresi Aset Statis (`Cache TTL: None`) — Hemat `145 KiB`**
   - 8 resource first-party tidak memiliki header `Cache-Control` / `Expires`:
     - `plus-jakarta-sans-{400,500,600,700}.woff2` (4 × `27 KiB`)
     - `logo-200-light.png` (`23 KiB`)
     - `assets/css/app.css` (`9 KiB` transfer / `42.4 KB` raw)
     - `assets/js/app.js` (`4 KiB` transfer / `15.4 KB` raw)
     - `/?debugbar` (`2 KiB`)
   - **Lokasi:** `public/.htaccess`, `docker/php/Dockerfile`.

3. **4 File Font `.woff2` Duplikat Identik (`108 KiB` terbuang ~`81 KiB`) & Tanpa Preload**
   - Keempat file `public/assets/fonts/plus-jakarta-sans-{400,500,600,700}.woff2` memiliki **hash SHA-256 yang sama persis** (`153FC85B70298BEEB1D61A5F723331649E7F23BB77302A66E61CB3E2FBDB5E79`, `27,348 bytes` masing-masing).
   - Browser mengunduh file yang sama 4 kali setelah `app.css` selesai di-parse, menyebabkan critical path `2,861 ms` dan CLS `0.001` di Desktop.
   - **Lokasi:** `resources/css/app.css` (L15–L42), `public/assets/fonts/`, `app/Views/layouts/app.php`, `app/Views/auth/login.php`.

4. **Ukuran & Format Gambar Logo (`Improve image delivery` — Hemat `22 KiB`)**
   - `public/logo-200-light.png` (`22.5 KiB`, `200×200`) terlalu besar untuk ukuran tampil `56×56` (Desktop) & `40×40` / `70×70` DPR (Mobile), serta belum memakai WebP/AVIF.
   - **Lokasi:** `public/logo-200-light.png`, `app/Views/auth/login.php` (L16, L58), `app/Views/layouts/app.php` (L39, L185).

5. **Render-Blocking CSS & Redirect Chain `/` → `302` → `/login`**
   - `assets/css/app.css` (`8.6 KiB`) memblokir render (`150 ms` di Mobile).
   - Akses `/` tanpa sesi di-redirect `302` ke `/login` oleh `AuthFilter` sekaligus menyuntikkan flash error merah *"Silakan login terlebih dahulu."*.
   - **Lokasi:** `app/Config/Routes.php` (L10–L12), `app/Filters/AuthFilter.php` (L11–L16).

6. **SEO & Security Headers**
   - **SEO (`50/100`):**
     1. `x-robots-tag: none` (disuntik oleh `*.trycloudflare.com` quick tunnel — hilang otomatis jika memakai domain produksi sendiri).
     2. `13 uncrawlable links` dari CI4 DebugBar.
     3. Tidak ada `<meta name="description">` di `login.php` dan `layouts/app.php`.
   - **Best Practices (`5 High-Severity Unscored`):** Belum ada header `CSP`, `HSTS`, `COOP`, `X-Frame-Options`, dan `Trusted Types`.

---

### B. Temuan Tester & Korelasi dengan Kode

1. **`"react navbar lambat"` (Respons Klik Navigasi Terasa Lambat)**
   - **Server/PHP lambat:** Tidak ada `OPcache` di `docker/php/Dockerfile` di atas bind-mount Windows (`docker-compose.yml`), `DebugToolbar` aktif, dan di `DashboardController::index()` (L38) ada query mati `$barangModel->getOutOfStock()` (`stok_habis`) yang tidak pernah dipakai di view.
   - **Full-page reload tanpa feedback instan:** Klik menu di Sidebar Desktop & Bottom Nav Mobile (`app/Views/layouts/app.php`) memicu reload penuh melewati tunnel tanpa indikator aktif/loading langsung dan tanpa prefetch.
   - **Animasi menahan tampilan:** `.rs-enter` (`resources/css/app.css` L169–L176) menahan konten `opacity: 0` dengan delay hingga `230 ms` + durasi `380 ms` (~`610 ms`) di setiap pindah halaman.
   - **Reflow berat saat collapse sidebar:** `.rs-sidebar` & `.rs-main-wrap` (`resources/css/app.css` L107–L116) menganimasikan `width` & `padding-left` (`280 ms`), ditambah `backdrop-blur-xs` pada header sticky (`app/Views/layouts/app.php` L157).

2. **`"react kategori lambat"` (Respons Filter Kategori, Kondisi, & Status Lambat)**
   - **Master Barang (`app/Views/barang/index.php` L44–L79):** Dropdown `#barang-kondisi` tidak langsung memfilter (harus klik tombol `Terapkan` → full-page reload) dan **belum ada chip/dropdown khusus Kategori** (hanya ketik manual di search).
   - **Dashboard (`app/Views/dashboard/index.php` L128–L141):** Pill filter status (`Semua` | `Belum (T)` | `Balik (Y)`) melakukan full-page reload dan mengulang animasi `data-count-up` (`360 ms`) + `rs-row-stagger`.
   - **Tab Monitor (`public/assets/js/app.js` L331–L335):** Setiap pindah ke tab `Stok Gudang`, loop `forEach` menjalankan `void bar.offsetWidth` yang memicu **forced synchronous reflow** (layout thrashing).

3. **`"warna header"`**
   - **Tidak konsisten antara Mobile & Desktop:**
     - Header Mobile (`app/Views/layouts/app.php` L183): Charcoal gelap **`bg-[#1E2229]`** dengan teks putih & aksen hijau RajaSewa.
     - Header Desktop & Sidebar (`app/Views/layouts/app.php` L33, L157): Putih **`bg-white/95` & `bg-white`**, menyimpang dari `design.md` (L14, L103), membuat logo putih harus dibungkus kotak hitam `bg-[#1E2229]`, dan breadcrumb `text-slate-500` mepet batas kontras WCAG AA (`~4.55:1`).
   - Belum ada `<meta name="theme-color">`.

---

## 3. Rencana Eksekusi Per Batch

### Batch 1 — Fondasi Server, Docker, & PageSpeed Core ✅ *(Selesai)*
**Target:** Hilangkan DebugBar di publik, turunkan TTFB PHP drastis, perbaiki skor SEO & Best Practices, dan hemat `~100+ KiB` transfer aset.

- [x] **1.1 Aktifkan OPcache & Apache Modules di Docker (`docker/php/Dockerfile`, `docker/php/000-default.conf`)**
  - Tambahkan instalasi/konfigurasi `opcache` PHP (`opcache.enable=1`, `opcache.revalidate_freq=2`, `opcache.validate_timestamps=1`).
  - Aktifkan `a2enmod deflate expires headers` di `Dockerfile`.
- [x] **1.2 Cache Policy, Kompresi, & Security Headers (`public/.htaccess`, `app/Filters/SecurityHeadersFilter.php`, `app/Config/Filters.php`)**
  - Tambahkan aturan `mod_deflate` (kompresi CSS/JS/HTML/SVG) dan `mod_expires` + `Cache-Control: public, max-age=31536000, immutable` untuk `.woff2`, `.css`, `.js`, `.webp`, `.png`, `.ico`.
  - Tambahkan security headers dasar (`X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Cross-Origin-Opener-Policy: same-origin`, conditional `HSTS`, dan strict `CSP` di mode `production` dengan SHA-256 hash untuk script 1-baris sidebar).
- [x] **1.3 Konsolidasi Font Duplikat & Preload (`resources/css/app.css`, `app/Views/layouts/app.php`, `app/Views/auth/login.php`)**
  - Gabungkan 4 file duplikat menjadi 1 file variable font (`public/assets/fonts/plus-jakarta-sans-var.woff2`, `font-weight: 400 700`).
  - Tambahkan `<link rel="preload" href="..." as="font" type="font/woff2" crossorigin>` di `<head>` kedua layout + cache-busting `?v=filemtime`.
- [x] **1.4 Optimasi Logo WebP (`public/logo-112-light.webp`, `public/logo-112-light.png`, `app/Views/auth/login.php`, `app/Views/layouts/app.php`)**
  - Konversi `logo-200-light.png` (`23,008 B`) → `logo-112-light.webp` (`3,146 B`, hemat 86%) & fallback `logo-112-light.png` (`6,683 B`) via `<picture>`.
- [x] **1.5 Perbaiki Redirect `/` → `/login`, Meta Description, & Environment (`app/Config/Routes.php`, `app/Controllers/AuthController.php`, `.env`, `.env.example`)**
  - `GET /` kini langsung merender view login (`HTTP 200`) untuk tamu lewat `AuthController::entry()` tanpa redirect `302` & tanpa flash error merah palsu.
  - Tambahkan `<meta name="description" content="...">` dan `<meta name="theme-color" content="#2F6F2E">` di `login.php` dan `layouts/app.php`.
  - Ubah `.env` & `.env.example` ke `CI_ENVIRONMENT = production`.

---

### Batch 2 — Kecepatan Interaksi Navbar & Filter Kategori/Status ✅ *(Selesai)*
**Target:** Membuat klik menu navbar, filter kategori/kondisi di Master Barang, dan filter status di Dashboard terasa instan (`< 50 ms` feedback).

- [x] **2.1 Instant Filter Kategori, Kondisi, & Search di Master Barang (`app/Models/BarangModel.php`, `app/Controllers/BarangController.php`, `app/Views/barang/index.php`, `public/assets/js/app.js`)**
  - Ditambahkan dropdown + chip cepat **Kategori** dinamis dari daftar kategori unik `$barang_list` beserta live counter (`Menampilkan X dari Y barang`).
  - Dipasang client-side live filtering (`input` search, `change` kategori/kondisi, klik chip kategori, tombol Reset) yang langsung menyaring tabel desktop & kartu mobile secara instan tanpa reload halaman (`history.replaceState` menjaga URL tetap sinkron).
- [x] **2.2 AJAX Partial Swap untuk Filter & Paginasi Dashboard + Live Search Peminjam (`app/Views/dashboard/index.php`, `app/Controllers/PeminjamController.php`, `app/Views/peminjam/index.php`, `public/assets/js/app.js`)**
  - Pill filter status (`Semua` | `Belum (T)` | `Balik (Y)`), KPI banner, link Peminjam Aktif, form pencarian, dan paginasi di `/dashboard` kini memakai `fetch()` partial swap (dengan `AbortController` & optimistic highlight `0 ms`) tanpa reload sidebar/header dan tanpa mengulang animasi `count-up`.
  - Pencarian di `/peminjam` juga ditingkatkan ke client-side live search instan.
- [x] **2.3 Bersihkan Query Mati & Layout Thrashing (`app/Controllers/DashboardController.php`, `public/assets/js/app.js`)**
  - Dihapus query tak terpakai `$barangModel->getOutOfStock()` (`stok_habis`) di `DashboardController::index()`.
  - Dihapus loop `void bar.offsetWidth` pada perpindahan tab `Stok Gudang` di `app.js`.
- [x] **2.4 Optimasi Navbar & Animasi Transisi (`app/Views/layouts/app.php`, `resources/css/app.css`, `public/assets/js/app.js`)**
  - Ditambahkan smart route prefetch (`pointerenter`/`touchstart`/`focusin` pada `[data-nav-link]`), slim top progress bar `#rs-nav-progress`, dan instant visual active highlight saat link navbar diklik.
  - Dipangkas durasi/delay `.rs-enter` (`380ms + 230ms` → `160ms + 0–60ms`), `.rs-row-stagger` (`150ms`), `.rs-bar-fill` (`260ms`), serta transisi collapse sidebar (`280ms` → `180ms` tanpa `will-change: width`).

---

### Batch 3 — Penyeragaman Warna Header & Verifikasi Akhir ✅ *(Selesai)*
**Target:** Konsistensi warna header Desktop & Mobile sesuai keputusan desain, lalu rebuild CSS & uji menyeluruh.

- [x] **3.1 Penyeragaman Warna Header, Badge Logo, & Tombol Cari (`app/Views/layouts/app.php`, `app/Views/auth/login.php`, `app/Views/dashboard/index.php`, `app/Views/barang/index.php`, `app/Views/peminjam/index.php`)**
  - Diseragamkan ke **Hijau Brand RajaSewa (`bg-raja-700` / `#2F6F2E`, hover `bg-raja-800`, border `border-raja-800`)** untuk Header Desktop, Sidebar Brand Header, Header Mobile, Panel Brand & Header Login, serta seluruh tombol **Cari / Terapkan**.
  - Logo `logo-112-light.webp` diberi wadah badge gelap `bg-[#1E2229] border border-white/15` agar detail warna hijau & putih pada logo tetap tegas dan tidak menyatu dengan latar header hijau.
  - Ditambahkan `<meta name="theme-color" content="#2F6F2E">` di `<head>`.
- [x] **3.2 Build & Verifikasi Menyeluruh**
  - [x] `npm run build:css` berhasil (`public/assets/css/app.css` terkompilasi bersih).
  - [x] `docker compose up -d --build` berhasil (`rajasewa_app` + `rajasewa_db` healthy; `opcache.enable=1`, `gzip`, `Cache-Control: public, max-age=31536000, immutable`, dan `Content-Security-Policy` terverifikasi aktif).
  - [x] Uji live browser Desktop (`1366×900`) & Mobile (`390×844`): `/` mengembalikan `HTTP 200` tanpa redirect & tanpa DebugBar, login `/dashboard` AJAX pills (`Belum (T)` / `Balik (Y)` / `Semua`) tanpa reload, `/barang` chip kategori & dropdown kondisi instan (`< 16 ms`), `/peminjam` live search instan, **0 console errors**, **0 CSP errors**, **0 failed requests**, dan **0 overflow mobile**.
