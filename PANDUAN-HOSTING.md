# Panduan Hosting

Proyek ini dijalankan langsung oleh PHP dan tidak memerlukan proses build frontend.
Jangan jalankan `npm install` atau `npm run build`.

## Upload

Upload source proyek ke document root domain dan pertahankan struktur foldernya,
termasuk:

- File PHP di root proyek, seperti `index.php`, `koneksi.php`, dan `auth.php`
- Folder `assets/`, `includes/`, `views/`, dan `public/`
- File `.htaccess` dan `logo.jpeg`
- Folder penyimpanan yang dipakai aplikasi, seperti `private_uploads/`

Jangan gunakan folder `dist/` atau `node_modules/` sebagai source hosting. File CSS
yang dipakai halaman sudah tersedia di `assets/css/`.

## Persyaratan server

- PHP 8.0 atau lebih baru dengan ekstensi PDO MySQL
- MySQL/MariaDB dengan database aplikasi yang sudah disiapkan
- Apache dengan `mod_rewrite` aktif dan izin `.htaccess` (`AllowOverride All`)

Atur variabel lingkungan `DB_HOST`, `DB_NAME`, `DB_USER`, dan `DB_PASSWORD` melalui
panel hosting. Pastikan document root menunjuk ke folder yang berisi `index.php`
dan `.htaccess`, bukan ke folder `public/`.

Bootstrap dan Bootstrap Icons dimuat dari CDN; keduanya tidak membutuhkan npm atau
proses build, tetapi browser perlu akses internet untuk memuatnya.
