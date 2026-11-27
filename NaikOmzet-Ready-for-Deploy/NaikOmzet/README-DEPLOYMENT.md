# NaikOmzet — Panduan Deployment Gratis (Render + Neon)

Paket ini menambahkan konfigurasi deployment ke proyek Laravel 13 + Vue 3 + Inertia.
Database produksi menggunakan Neon PostgreSQL agar data tidak tersimpan di filesystem Render yang sementara.

## Isi yang ditambahkan

- `config/`: konfigurasi Laravel 13 yang dipulihkan dari paket framework yang sudah terkunci di `composer.lock` (Laravel Framework v13.43.0), ditambah konfigurasi Inertia dan Sanctum.
- `Dockerfile`: build asset Vite dan runtime PHP 8.4 + Apache.
- `render.yaml`: Blueprint Render Free dengan variabel rahasia yang wajib diisi.
- `deploy/start.sh`: migrasi database dan seed awal satu kali.
- `.dockerignore`: mengecualikan `.env`, SQLite lokal, `vendor`, dan `node_modules` dari image.
- `.env.production.example`: contoh konfigurasi; jangan isi rahasia lalu commit.

## Penting sebelum deploy

1. Jangan commit atau mengunggah `.env`.
2. Buat `APP_KEY` baru khusus produksi.
3. Gunakan password admin dan kasir yang berbeda, panjang, dan unik.
4. Jangan gunakan database SQLite lokal di Render. Filesystem Render Free bersifat ephemeral.
5. Seeder hanya berjalan ketika tabel `users` masih kosong. Restart berikutnya tidak akan mengubah password pengguna.
6. ZIP awal berisi `database/database.sqlite` dengan data demo lokal (2 user, 5 kategori, 12 produk, 7 transaksi). File SQLite ini sengaja tidak disertakan dalam paket deploy aman. Jika data lokal tersebut harus dipertahankan persis, lakukan proses migrasi data terpisah sebelum menghapus/menimpa file lokal.

## 1. Buat database Neon

1. Daftar di https://neon.com/ dan buat project PostgreSQL.
2. Pilih region terdekat yang tersedia.
3. Salin connection string pooled atau direct dari dashboard Neon.
4. Pastikan connection string memuat `sslmode=require`.
5. Jangan kirim connection string atau password database ke chat atau commit Git.

## 2. Siapkan GitHub

1. Buat repository **Private** bernama `naikomzet`.
2. Upload seluruh isi folder proyek ini.
3. Pastikan `.env`, `vendor/`, `node_modules/`, `database/*.sqlite`, dan kredensial lain tidak terunggah.
4. Commit `Dockerfile`, `render.yaml`, `.dockerignore`, `deploy/`, dan folder `config/`.

## 3. Siapkan rahasia Render

Buat APP_KEY baru secara lokal:

```bash
php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
```

Di https://dashboard.render.com/ pilih **New → Blueprint** lalu hubungkan repository.
Isi secret yang diminta Blueprint:

- `APP_KEY`: hasil perintah di atas.
- `DB_URL`: connection string Neon dengan `sslmode=require`.
- `NAIKOMZET_ADMIN_PASSWORD`: password awal admin yang kuat.
- `NAIKOMZET_KASIR_PASSWORD`: password awal kasir yang berbeda.

`APP_URL` diisi otomatis dari `RENDER_EXTERNAL_URL` saat container mulai.

## 4. Deploy dan uji

Render membangun image Docker, menjalankan `php artisan migrate --force`, lalu menjalankan seeder awal. Seeder membuat akun demo hanya jika belum ada pengguna; password berasal dari secret Render.

Setelah deploy sukses, buka URL `https://<nama-service>.onrender.com` dan uji:

- halaman login dan autentikasi role admin/kasir;
- dashboard;
- tambah, ubah, hapus produk;
- transaksi POS dan pengurangan stok;
- riwayat transaksi dan laporan.

Lakukan transaksi uji, restart/redeploy service, lalu pastikan data masih ada. Data relasional disimpan di Neon, bukan di disk container.

## Batasan paket gratis

- Render Free menidurkan web service setelah 15 menit tanpa trafik; request pertama setelah tidur dapat memerlukan sekitar satu menit untuk bangun.
- Filesystem Render Free sementara; jangan menyimpan database SQLite atau file penting di sana.
- Neon Free memiliki kuota komputasi dan penyimpanan; ketika kuota komputasi habis, database dapat ditangguhkan sampai kuota reset. Data tersimpan tidak dihapus oleh penangguhan kuota.
- Paket gratis cocok untuk demo/tugas kuliah, bukan sistem kasir produksi yang memerlukan uptime, backup, dan dukungan terjamin.

## Data SQLite lokal

File SQLite lokal tidak dimasukkan ke repository atau image untuk mencegah kebocoran data akun/transaksi dan hilangnya data saat container restart. Jika ingin menyalin data demo lokal persis ke Neon, lakukan ekspor/impor terpisah setelah database Neon dibuat. Jangan menghapus salinan SQLite lokal sebelum proses migrasi diverifikasi.
