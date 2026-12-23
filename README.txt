PEMASANGAN
1. Butuh hosting PHP 7.4+ dengan SQLite (cPanel / Apache / LiteSpeed).
2. Upload zip ke folder website lalu ekstrak. Pastikan .htaccess di folder data dan uploads ikut.
3. Folder data dan uploads harus bisa ditulis (755 atau 775).
4. Ubah nama website di site.php.
5. SEGERA buka /login.php dan buat akun admin (orang pertama yang membukanya bisa membuat akun).
6. Aktifkan HTTPS. Pastikan /data/site.sqlite TIDAK bisa diunduh (Nginx: blokir folder data di konfigurasi).
7. Backup rutin folder data dan uploads.
Pasang di folder kosong, jangan menimpa website lain.
