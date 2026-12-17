# Panduan Deploy 24/7 ke Railway — Manajemen RajaSewa

Panduan ini menyiapkan aplikasi **Manajemen RajaSewa** agar tetap aktif 24/7 di **Railway** (bersama database MySQL Railway), sehingga Pak Ahyar dan tim bisa mengaksesnya kapan saja walaupun laptop Anda mati.

---

## Yang Sudah Disiapkan di Repo
- [`railway.toml`](../railway.toml): Mengarahkan Railway build memakai `docker/php/Dockerfile` dengan healthcheck `/`.
- [`docker/php/Dockerfile`](../docker/php/Dockerfile) & [`docker/php/entrypoint.sh`](../docker/php/entrypoint.sh):
  - Menginstal dependency PHP produksi (`composer install --no-dev`), mengaktifkan `opcache`, `deflate`, `expires`, `headers`.
  - Otomatis bind Apache ke `$PORT` dari Railway.
  - Saat startup di Railway, otomatis menjalankan `php spark migrate --all` dan `php spark db:seed DatabaseSeeder` (aman: `DatabaseSeeder` tidak akan menimpa data jika tabel `users` sudah terisi).
- [`.dockerignore`](../.dockerignore): Mengecualikan `.env` lokal, `node_modules/`, `vendor/`, dan log/session lokal.
- [`app/Config/Database.php`](../app/Config/Database.php): Otomatis membaca `MYSQL_URL` / `MYSQL_PRIVATE_URL` / `DATABASE_URL` atau `MYSQLHOST`, `MYSQLPORT`, `MYSQLDATABASE`, `MYSQLUSER`, `MYSQLPASSWORD` dari Railway.

---

## Langkah Deploy di Railway

1. **Commit & Push ke GitHub**
   Pastikan seluruh perubahan sudah di-commit dan di-push ke repository GitHub:
   ```powershell
   git add .
   git commit -m "chore: prepare Railway 24/7 deployment"
   git push origin main
   ```

2. **Buat Project Baru di Railway**
   - Buka [https://railway.com](https://railway.com) dan login (disarankan pakai akun GitHub).
   - Klik **New Project** → **Deploy from GitHub repo** → pilih **`RafaOde2709/Manajemen_RajaSewa`**.

3. **Tambahkan Database MySQL**
   - Di dalam canvas project Railway yang sama, klik **+ New** → **Database** → **Add MySQL**.
   - Tunggu beberapa detik sampai service MySQL berstatus **Online**.

4. **Hubungkan Environment Variables ke Web App**
   - Klik service **Manajemen_RajaSewa** (Web App) → buka tab **Variables** → klik **New Variable** / **Add Reference**:
     - `MYSQL_URL` = `${{MySQL.MYSQL_URL}}` *(atau tambahkan referensi `MYSQLHOST`, `MYSQLPORT`, `MYSQLDATABASE`, `MYSQLUSER`, `MYSQLPASSWORD` dari service MySQL)*
     - `CI_ENVIRONMENT` = `production`
   - Railway akan otomatis re-deploy setelah variabel disimpan, lalu menjalankan migrasi tabel dan seeding awal.

5. **Aktifkan Domain Publik Permanen**
   - Di service Web App, buka **Settings** → **Networking** → **Public Networking** → klik **Generate Domain**.
   - Anda akan mendapatkan URL permanen `https://<nama-app>.up.railway.app` yang aktif 24/7.
   - Kirimkan URL tersebut ke Pak Ahyar.

---

## Akun Login Awal (Seed Pertama Kali)
- **Username:** `ahyar` (role `owner`) atau `admin` (role `admin`)
- **Cara Seed Pertama Kali:** Set sementara environment variable `AUTO_SEED=true`, `SEED_OWNER_PASSWORD`, dan `SEED_ADMIN_PASSWORD` di Railway untuk deploy pertama. Setelah akun terbuat, segera hapus `SEED_*_PASSWORD` dan ubah `AUTO_SEED=false`.

> **Catatan Lokal:** Setup lokal (`docker compose up -d` di `http://localhost:8080/`) tetap berjalan normal seperti biasa tanpa terpengaruh konfigurasi Railway.
