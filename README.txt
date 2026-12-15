KEBUN SEKOLAH - SD INPRES KASSI
Website tanaman sekolah dengan QR code (PHP + SQLite + Bootstrap 5)

=== CARA PASANG DI KOMPUTER (XAMPP) ===
1. Pasang XAMPP, jalankan Apache.
2. Ekstrak folder "kebun-sekolah" ke  C:\xampp\htdocs\
3. Buka  http://localhost/kebun-sekolah/
4. Login admin: http://localhost/kebun-sekolah/admin/login.php
   Username: admin   Password: admin123   (SEGERA GANTI lewat menu "Ganti Password")
5. Di halaman admin, klik "Muat 19 tanaman contoh" atau "Tambah Tanaman".
   Isi informasi tanaman, unggah foto, dan tambahkan link video YouTube.
Tidak perlu MySQL. Database SQLite dibuat otomatis di folder data/.
Butuh PHP 7.4+ dengan ekstensi pdo_sqlite (sudah aktif di XAMPP).

=== AKSES DARI HP (JARINGAN LOKAL) ===
1. Pastikan komputer dan HP tersambung ke jaringan Wi-Fi yang sama.
2. Pastikan XAMPP Apache tetap berjalan.
3. Buka dari browser HP: http://10.156.72.174/kebun2/
4. QR yang dicetak akan menggunakan alamat ini sehingga bisa dibuka dari HP.
   Jika alamat IP komputer berubah, ganti BASE_URL di config.php.
5. Scanner QR bawaan melalui kamera HP akan bekerja saat membuka alamat dari QR.
   Pemindaian kamera langsung di menu Scan QR membutuhkan HTTPS; pada jaringan
   lokal HTTP, gunakan kamera bawaan HP atau ketik kode tanaman sebagai alternatif.

=== CARA PASANG DI HOSTING ===
Unggah semua isi folder ke public_html (atau subfolder). Pastikan folder
data/ dan uploads/ bisa ditulis (permission 755 atau 775). Pakai HTTPS
supaya kamera scanner bisa dibuka di HP.

=== MEMBUAT & MENEMPEL QR ===
Admin > ikon QR pada tanaman (atau "Cetak Semua QR") > Cetak > laminasi > tempel.
PENTING: QR berisi alamat website. Jika masih localhost, HP lain tidak bisa
membukanya. Ubah BASE_URL di config.php ke alamat sebenarnya, contoh:
   define('BASE_URL', 'https://kebun.sekolahku.sch.id');
atau alamat IP komputer di jaringan sekolah, contoh 'http://192.168.1.10/kebun-sekolah'
lalu cetak ulang QR.

=== SCAN ===
- Kamera HP biasa langsung bisa membuka alamat dari QR.
- Atau buka menu "Scan QR" di website (butuh HTTPS atau localhost).
- Alternatif: ketik kode tanaman (mis. sirih-gading).

=== STRUKTUR FOLDER ===
index.php      daftar tanaman + pencarian
plant.php      halaman detail tanaman (hasil scan)
scan.php       scanner QR lewat kamera
admin/         login, kelola tanaman, cetak QR, ganti password
includes/      header, footer, data contoh
assets/css/    tampilan tambahan
data/          database SQLite (otomatis)
uploads/       foto tanaman
config.php     pengaturan (BASE_URL, nama situs, batas foto)

Catatan: Bootstrap dan library QR dimuat dari CDN, jadi perlu internet.
