# CAMPUSWELL

CampusWell adalah platform informasi kesehatan dan kesejahteraan mahasiswa berbasis PHP Native, MySQL/PDO, HTML, CSS, dan JavaScript.

## Persyaratan

- Laragon untuk Windows
- PHP 8.3+
- MySQL/MariaDB

## Instalasi di Laragon

1. Letakkan project pada `C:/laragon/www/Project-Web-TIKES/`.
2. Impor `database/campuswell_db.sql` untuk instalasi baru melalui HeidiSQL atau phpMyAdmin.
3. Pada instalasi yang sudah ada, jalankan `database/upgrade_campuswell_quests.sql` lalu `database/upgrade_wellness_targets.sql`.
4. Pastikan database bernama `campuswell_db`.
5. Buka `http://localhost/Project-Web-TIKES/`.

Jika MySQL menggunakan kredensial selain root tanpa password, ubah nilai default pada `config/database.native.php` atau set variabel lingkungan `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, dan `DB_PASS`.

## Akun demo

- Admin: `admin@campuswell.id`
- Mahasiswa: `student@campuswell.id`
- Kata sandi: `Password123!`

## Struktur

- `index.php`, `login.php`, `register.php`, `logout.php`: entry point publik dan autentikasi.
- `includes/`: bootstrap, autentikasi, CSRF, dan helper keamanan.
- `student/`: modul dashboard mahasiswa.
- `admin/`: dashboard dan modul administrator.
- `assets/`: CSS dan JavaScript.
- `database/campuswell_db.sql`: schema dan seed data.
- `database/upgrade_*.sql`: upgrade schema untuk instalasi lama.
- `storage/app/private/reports/`: foto laporan privat, disajikan melalui endpoint berotorisasi.

## Antarmuka

Antarmuka menggunakan sistem visual soft pastel wellness yang didefinisikan bersama di `assets/css/app.css`. Sidebar dashboard mahasiswa dan admin memakai komponen yang sama dari `includes/dashboard-sidebar.php`; landing, autentikasi, tracker, tabel, form, empty state, dan layout responsif menggunakan token dan komponen CSS bersama.

Three.js memuat scene sphere/orbit interaktif dari CDN; fallback pastel muncul saat WebGL/library tidak tersedia dan animasi menghormati reduced-motion. Peta memakai Leaflet/OpenStreetMap. Keduanya memerlukan koneksi internet untuk library/tile.

Student Wellness Index memakai rata-rata setara lima indikator, masing-masing dinormalisasi terhadap target personal. Minimum data: tidur 4 catatan/7 hari; aktivitas 3 hari/7 hari; makan 5 hari/7 hari; digital 4 catatan/7 hari; mood 4 catatan/7 hari. Nutrition Habit hanya mengukur konsistensi pencatatan, bukan kualitas nutrisi. Skor tidak klinis dan total tidak ditampilkan sampai semua indikator memenuhi minimum.

## Keamanan dan batas penggunaan

Gunakan PDO prepared statements, password hashing PHP, session regeneration, CSRF token, dan pembatasan role. Jurnal pribadi dan detail kesehatan individual tidak diberikan kepada administrator.

CampusWell adalah platform edukasi dan pemantauan kebiasaan; skor wellness tidak dimaksudkan sebagai diagnosis klinis.
