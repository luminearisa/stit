# Panduan Deploy ke Domain Utama (alwafi.ac.id)

Susunan yang direkomendasikan:

```
public_html/                 -> landing page Next.js (root domain)
public_html/organizer/       -> aplikasi PHP: event, pendaftaran, sertifikat, admin
```

Dengan susunan ini situs utama tetap berjalan, dan panel admin dapat diakses di
`https://alwafi.ac.id/organizer/admin`.

## 1. Build di komputer lokal

```bash
npm install
npm run build:static     # menghasilkan folder out/
npm run deploy:prepare   # menyusun folder deploy/
```

Hasilnya:

- `deploy/web/` — isi untuk `public_html/`
- `deploy/organizer/` — isi untuk `public_html/organizer/`

## 2. Upload ke cPanel

1. Buka **File Manager** cPanel.
2. Upload isi `deploy/web/` ke `public_html/` (timpa file lama bila diminta).
3. Buat folder `public_html/organizer/`, lalu upload isi `deploy/organizer/` ke dalamnya.
4. Pastikan `.htaccess` ikut ter-upload (aktifkan **Show Hidden Files** di File Manager).

> `deploy/web/` tidak berisi `.htaccess` versi PHP. File `.htaccess` PHP berada di
> dalam `organizer/`, jadi tidak mengganggu landing page di root.

### Migrasi: aplikasi PHP sebelumnya di root

Jika dulu `index.php`, `admin.php`, `event.php`, `sertifikat.php`, `api/`, `lib/`,
dan `.htaccess` PHP berada langsung di `public_html/`, pindahkan/hapus file-file itu
dari root setelah meng-upload versi baru ke `organizer/`. Kalau tidak, root domain
masih bisa menyajikan aplikasi PHP lama alih-alih landing page.

## 3. Database MySQL

1. Di cPanel buka **MySQL Databases**, buat database + user, dan beri user akses penuh.
2. Catat nama database, username, dan password.

## 4. Buat config.php di server

Di `public_html/organizer/`:

1. Salin `config.example.php` menjadi `config.php`.
2. Isi bagian `db`:

```php
'db' => [
    'driver'      => 'mysql',
    'host'        => 'localhost',
    'name'        => 'cpaneluser_namadb',
    'user'        => 'cpaneluser_user',
    'pass'        => 'password-database',
    'charset'     => 'utf8mb4',
    'sqlite_path' => __DIR__ . '/data.db',
],
```

3. Set `base_path` ke subfolder:

```php
'base_path' => '/organizer',
```

4. Ganti kredensial admin:

```php
'admin_user' => 'admin',
'admin_pass' => 'password-baru-yang-kuat',
```

5. Isi konfigurasi `mail` bila fitur kirim invoice dipakai.

`config.php` tidak pernah ikut ter-commit ke Git, jadi harus dibuat manual di server.

## 5. Izin folder tulis

Folder berikut harus bisa ditulis oleh PHP (biasanya 755, atau 775 di sebagian hosting):

```
organizer/data/
organizer/assets/flyers/
organizer/assets/certificates/
organizer/assets/invoices/
organizer/assets/payment-proofs/
```

Di File Manager: klik kanan folder → **Change Permissions** → 755 (centang *Recurse into subdirectories* bila diminta).

## 6. Akses

- Landing page: `https://alwafi.ac.id/`
- Daftar event: `https://alwafi.ac.id/organizer/` (menu **Event** di navbar mengarah ke sini; URL lama `/event/` dialihkan otomatis)
- E-Sertifikat: `https://alwafi.ac.id/organizer/sertifikat`
- Admin: `https://alwafi.ac.id/organizer/admin`

Tabel database dibuat otomatis saat halaman pertama diakses.

## Uji lokal

Di root projek:

```bash
php -S 127.0.0.1:8099 router.php
```

- Dengan `base_path` kosong: buka `http://127.0.0.1:8099/`
- Untuk meniru subfolder: set `'base_path' => '/organizer'` di `config.php`,
  lalu buka `http://127.0.0.1:8099/organizer/`

## Troubleshooting

| Gejala | Penyebab umum |
|---|---|
| 404 di `/organizer/admin` | `.htaccess` belum ter-upload atau `mod_rewrite` belum aktif |
| 500 Internal Server Error | `config.php` salah / database gagal konek; cek `error_log` di cPanel |
| Gambar & CSS tidak muncul | `base_path` di `config.php` tidak sesuai nama subfolder |
| Upload flyer/invoice gagal | Izin folder `assets/...` belum bisa ditulis PHP |
| Login admin gagal | `admin_user`/`admin_pass` di `config.php` server berbeda dari lokal |
| Email invoice gagal | Konfigurasi `mail` (SMTP) belum benar |
