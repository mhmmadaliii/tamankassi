<?php
// ============================================================
// config.php  -  Pengaturan utama + fungsi bantu (dipakai semua halaman)
// Setiap halaman memanggil file ini dengan:  require 'config.php';
// ============================================================

// ===== [KEAMANAN #7] Sembunyikan pesan error PHP dari pengunjung =====
// Pesan error bisa membocorkan lokasi folder dan isi kode ke orang asing.
// Saat sedang belajar / mencari kesalahan, ubah menjadi true.
define('TAMPILKAN_ERROR', false);
ini_set('display_errors', TAMPILKAN_ERROR ? '1' : '0');

// ===== [KEAMANAN #6] Header pengaman untuk browser =====
header('X-Content-Type-Options: nosniff');                    // browser tidak boleh menebak jenis file
header('X-Frame-Options: SAMEORIGIN');                        // website tidak bisa dimasukkan ke iframe situs lain
header('Referrer-Policy: strict-origin-when-cross-origin');   // batasi info alamat yang dikirim ke situs lain

// ===== [KEAMANAN #3] Cookie session yang lebih aman =====
$pakaiHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
ini_set('session.use_strict_mode', '1');   // tolak ID session buatan orang lain
session_set_cookie_params([
  'lifetime' => 0,
  'path' => '/',
  'secure' => $pakaiHttps,   // hanya dikirim lewat HTTPS (kalau situs memakai HTTPS)
  'httponly' => true,        // tidak bisa dibaca JavaScript (melindungi dari pencurian lewat XSS)
  'samesite' => 'Lax'        // tidak dikirim dari situs lain (melindungi dari CSRF)
]);

// Mulai session (dipakai untuk login admin, pesan notifikasi, dan token keamanan)
session_start();

// Zona waktu
date_default_timezone_set('Asia/Makassar');

// ----- Pengaturan situs -----
define('SITE_NAME', 'UPTD SPF SD Negeri Kassi');
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('MAX_UPLOAD', 8 * 1024 * 1024); // batas ukuran foto: 8 MB

// Alamat website untuk isi QR code.
// Kosongkan ('') agar alamat dicari otomatis.
define('BASE_URL', 'http://10.156.72.174/kebun2');


// ============================================================
// KONEKSI DATABASE (SQLite)
// ============================================================
// ===== [KEAMANAN #4] Lokasi file database =====
// Sekarang database ada di dalam folder website (dilindungi .htaccess).
// Lebih aman lagi kalau dipindah KELUAR dari folder website, misalnya:
//   C:/xampp/kebun-data/kebun.db   (Windows)  lalu ubah baris di bawah menjadi:
//   define('DB_FILE', 'C:/xampp/kebun-data/kebun.db');
// Pastikan folder tujuannya sudah dibuat dan bisa ditulis.
define('DB_FILE', __DIR__ . '/data/kebun.db');

$pdo = new PDO('sqlite:' . DB_FILE);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

// Buat tabel kalau belum ada (tabel tanaman, admin, dan pengunjung)
$pdo->exec("CREATE TABLE IF NOT EXISTS plants(
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  kode TEXT UNIQUE NOT NULL,
  nama TEXT NOT NULL,
  ilmiah TEXT,
  ciri TEXT,
  manfaat TEXT,
  rawat TEXT,
  fakta TEXT,
  foto TEXT,
  created_at TEXT DEFAULT CURRENT_TIMESTAMP,
  cek INTEGER DEFAULT 0,
  youtube_url TEXT,
  deskripsi TEXT,
  kategori TEXT)");

$pdo->exec("CREATE TABLE IF NOT EXISTS admins(
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  username TEXT UNIQUE NOT NULL,
  password TEXT NOT NULL)");

$pdo->exec("CREATE TABLE IF NOT EXISTS visitor_sessions(
  session_key TEXT PRIMARY KEY,
  first_seen_at TEXT DEFAULT CURRENT_TIMESTAMP,
  last_seen_at TEXT DEFAULT CURRENT_TIMESTAMP)");

// ===== [KEAMANAN #2] Tabel pencatat login yang gagal =====
$pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts(
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  ip TEXT NOT NULL,
  waktu INTEGER NOT NULL)");

// Kalau belum ada admin sama sekali, buat admin bawaan: admin / admin123
$jumlahAdmin = $pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();
if ($jumlahAdmin == 0) {
  $st = $pdo->prepare("INSERT INTO admins(username, password) VALUES(?, ?)");
  $st->execute(['admin', password_hash('admin123', PASSWORD_DEFAULT)]);
}


// ============================================================
// FUNGSI BANTU
// ============================================================

// Mengamankan teks sebelum ditampilkan di HTML (mencegah serangan XSS)
function e($teks)
{
  return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

// Mencatat pengunjung, lalu mengembalikan total pengunjung
function record_visitor($pdo)
{
  // Setiap pengunjung diberi kunci unik berdasarkan session-nya
  if (empty($_SESSION['visitor_session_key'])) {
    $_SESSION['visitor_session_key'] = hash('sha256', session_id());
  }
  $kunci = $_SESSION['visitor_session_key'];

  // Simpan kalau belum ada, lalu perbarui waktu kunjungan terakhir
  $st = $pdo->prepare("INSERT OR IGNORE INTO visitor_sessions(session_key) VALUES(?)");
  $st->execute([$kunci]);
  $st = $pdo->prepare("UPDATE visitor_sessions SET last_seen_at=CURRENT_TIMESTAMP WHERE session_key=?");
  $st->execute([$kunci]);

  // Hitung total pengunjung
  return (int)$pdo->query("SELECT COUNT(*) FROM visitor_sessions")->fetchColumn();
}

// Mengecek apakah sebuah link adalah link YouTube yang valid (harus https)
function is_youtube_url($url)
{
  if (!filter_var($url, FILTER_VALIDATE_URL)) return false;

  $bagian = parse_url($url);
  if (!$bagian) return false;

  $skema = isset($bagian['scheme']) ? strtolower($bagian['scheme']) : '';
  $host = isset($bagian['host']) ? strtolower($bagian['host']) : '';

  if ($skema !== 'https') return false;
  if (isset($bagian['user']) || isset($bagian['pass']) || isset($bagian['port'])) return false;

  $hostYoutube = ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtu.be'];
  return in_array($host, $hostYoutube, true);
}

// ===== [KEAMANAN #2] Pembatasan percobaan login =====
// Maksimal 5 kali salah dalam 15 menit dari alamat IP yang sama.
define('LOGIN_MAKS_GAGAL', 5);
define('LOGIN_KUNCI_MENIT', 15);

function ip_pengunjung()
{
  return isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'tidak-diketahui';
}

// Apakah IP ini sedang dikunci karena terlalu sering salah?
function login_terkunci($pdo)
{
  // Hapus catatan lama (lebih dari 15 menit)
  $st = $pdo->prepare("DELETE FROM login_attempts WHERE waktu < ?");
  $st->execute([time() - LOGIN_KUNCI_MENIT * 60]);

  $st = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE ip = ?");
  $st->execute([ip_pengunjung()]);
  return $st->fetchColumn() >= LOGIN_MAKS_GAGAL;
}

// Catat satu kali login gagal
function login_gagal($pdo)
{
  $st = $pdo->prepare("INSERT INTO login_attempts(ip, waktu) VALUES(?, ?)");
  $st->execute([ip_pengunjung(), time()]);
}

// Hapus catatan gagal setelah berhasil login
function login_bersih($pdo)
{
  $st = $pdo->prepare("DELETE FROM login_attempts WHERE ip = ?");
  $st->execute([ip_pengunjung()]);
}

// Apakah pengunjung sedang login sebagai admin?
function is_admin()
{
  return !empty($_SESSION['admin']);
}

// Dipasang di halaman admin: kalau belum login, lempar ke halaman login
function require_admin()
{
  if (!is_admin()) {
    header('Location: login.php');
    exit;
  }
}

// ----- Token keamanan CSRF (supaya form tidak bisa dikirim dari website lain) -----
function csrf()
{
  if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
  }
  return $_SESSION['csrf'];
}

// Membuat input tersembunyi berisi token, dipasang di dalam <form>
function csrf_field()
{
  return '<input type="hidden" name="csrf" value="' . csrf() . '">';
}

// Mengecek token saat form dikirim
function check_csrf()
{
  $tokenSession = isset($_SESSION['csrf']) ? $_SESSION['csrf'] : '';
  $tokenForm = isset($_POST['csrf']) ? $_POST['csrf'] : '';
  if (!hash_equals($tokenSession, $tokenForm)) {
    http_response_code(400);
    exit('Permintaan tidak valid.');
  }
}

// Mengubah teks jadi kode URL. Contoh: "Sirih Gading" -> "sirih-gading"
function slugify($teks)
{
  $teks = strtolower(trim($teks));
  $teks = preg_replace('/[^a-z0-9]+/', '-', $teks);
  $teks = trim($teks, '-');
  if ($teks == '') {
    $teks = 'tanaman';
  }
  return $teks;
}

// Alamat dasar website (tanpa garis miring di akhir)
function app_base()
{
  // Kalau BASE_URL diisi di atas, pakai itu
  if (BASE_URL !== '') {
    return rtrim(BASE_URL, '/');
  }

  // Kalau kosong, cari otomatis dari alamat yang sedang dibuka
  if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    $awal = 'https://';
  } else {
    $awal = 'http://';
  }
  $folder = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
  if (basename($folder) === 'admin') {
    $folder = dirname($folder);
  }
  return $awal . $_SERVER['HTTP_HOST'] . rtrim($folder, '/');
}

// Alamat lengkap halaman detail tanaman (isi QR code)
function plant_url($kode)
{
  return app_base() . '/plant.php?kode=' . urlencode($kode);
}

// Membuat kode unik dari nama tanaman. Kalau sudah dipakai, ditambah -2, -3, dst.
function unique_kode($pdo, $nama)
{
  $dasar = slugify($nama);
  $kode = $dasar;
  $nomor = 2;

  $st = $pdo->prepare("SELECT 1 FROM plants WHERE kode = ?");
  while (true) {
    $st->execute([$kode]);
    if (!$st->fetch()) break; // kode belum dipakai, selesai
    $kode = $dasar . '-' . $nomor;
    $nomor++;
  }
  return $kode;
}


// ============================================================
// FUNGSI FOTO
// ============================================================

// Memperkecil foto kalau sisi terpanjangnya lebih dari 1200 piksel.
// Mengembalikan true kalau berhasil disimpan di $tujuan.
function resize_photo($asal, $tujuan, $mime)
{
  // Fitur pengolah gambar (GD) harus aktif
  if (!function_exists('imagecreatefromstring')) return false;

  $info = @getimagesize($asal);
  if (!$info) return false;
  if (max($info[0], $info[1]) <= 1200) return false; // sudah kecil, tidak perlu diperkecil

  $gambar = imagecreatefromstring(file_get_contents($asal));
  if (!$gambar) return false;

  // Foto dari HP kadang miring, luruskan sesuai data EXIF
  if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
    $exif = @exif_read_data($asal);
    $arah = isset($exif['Orientation']) ? $exif['Orientation'] : 1;
    if ($arah == 3) $gambar = imagerotate($gambar, 180, 0);
    if ($arah == 6) $gambar = imagerotate($gambar, -90, 0);
    if ($arah == 8) $gambar = imagerotate($gambar, 90, 0);
  }

  // Hitung ukuran baru (sisi terpanjang jadi 1200 piksel)
  $skala = 1200 / max(imagesx($gambar), imagesy($gambar));
  $lebarBaru = (int)(imagesx($gambar) * $skala);
  $tinggiBaru = (int)(imagesy($gambar) * $skala);
  $kecil = imagescale($gambar, $lebarBaru, $tinggiBaru);

  // Simpan sesuai jenis file
  if ($mime === 'image/png') {
    return imagepng($kecil, $tujuan);
  } elseif ($mime === 'image/webp') {
    return imagewebp($kecil, $tujuan, 85);
  } else {
    return imagejpeg($kecil, $tujuan, 85);
  }
}

// Menyimpan foto yang diupload.
// Mengembalikan nama file, atau null kalau tidak ada foto yang diupload.
// Kalau ada masalah, akan melempar Exception berisi pesan error.
function save_photo($f)
{
  // Tidak ada file yang dipilih
  if (empty($f) || $f['error'] === UPLOAD_ERR_NO_FILE) return null;

  // Upload gagal
  if ($f['error'] !== UPLOAD_ERR_OK) {
    throw new Exception('Upload gagal (kode ' . $f['error'] . '). Ukuran foto mungkin melebihi batas server.');
  }

  // Ukuran terlalu besar
  if ($f['size'] > MAX_UPLOAD) {
    throw new Exception('Foto maksimal 8 MB.');
  }

  // Cek jenis file asli (bukan sekadar dari nama file)
  $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
  if ($mime === 'image/jpeg') {
    $ekstensi = 'jpg';
  } elseif ($mime === 'image/png') {
    $ekstensi = 'png';
  } elseif ($mime === 'image/webp') {
    $ekstensi = 'webp';
  } else {
    throw new Exception('Format foto harus JPG, PNG, atau WEBP.');
  }

  // Nama file acak supaya tidak bentrok
  $nama = bin2hex(random_bytes(8)) . '.' . $ekstensi;
  $tujuan = UPLOAD_DIR . $nama;

  // Coba perkecil dulu. Kalau tidak perlu / gagal, simpan apa adanya.
  if (resize_photo($f['tmp_name'], $tujuan, $mime)) {
    return $nama;
  }
  if (!move_uploaded_file($f['tmp_name'], $tujuan)) {
    throw new Exception('Gagal menyimpan foto. Periksa izin folder uploads/.');
  }
  return $nama;
}

// Menghapus file foto dari folder uploads
function delete_photo($nama)
{
  if ($nama && preg_match('/^[a-f0-9]+\.(jpg|png|webp)$/', $nama)) {
    @unlink(UPLOAD_DIR . $nama);
  }
}
