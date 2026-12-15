<?php
// plant.php - halaman detail satu tanaman (yang terbuka setelah scan QR)
require __DIR__ . '/config.php';

$visitorCount = record_visitor($pdo);

// Ambil kode tanaman dari alamat (?kode=...)
$kode = '';
// [KEAMANAN #8] Hanya terima teks biasa (bukan data aneh seperti array)
if (isset($_GET['kode']) && is_string($_GET['kode'])) {
  $kode = $_GET['kode'];
}

// Cari tanaman di database
$st = $pdo->prepare("SELECT * FROM plants WHERE kode = ?");
$st->execute([$kode]);
$p = $st->fetch();

// Judul tab browser
if ($p) {
  $title = $p['nama'];
} else {
  $title = 'Tidak ditemukan';
}

include __DIR__ . '/includes/header.php';

// Bagian informasi yang ditampilkan: [nama kolom, judul, ikon]
$bagian = [
  ['ciri', 'Ciri-ciri', 'bi-search'],
  ['manfaat', 'Manfaat', 'bi-lightbulb'],
  ['rawat', 'Cara merawat', 'bi-droplet'],
  ['fakta', 'Fakta menarik', 'bi-stars'],
];

if (!$p): ?>
  <div class="alert alert-warning">Tanaman tidak ditemukan. <a href="index.php">Lihat daftar tanaman</a> atau <a href="scan.php">scan lagi</a>.</div>
<?php else: ?>
<div class="plant-detail mx-auto">
  <div class="plant-detail-actions">
    <a href="index.php" class="btn btn-outline-success rounded-pill"><i class="bi bi-arrow-left"></i> Daftar tanaman</a>
    <a href="scan.php" class="btn btn-success rounded-pill"><i class="bi bi-qr-code-scan"></i> Scan tanaman lain</a>
  </div>

  <?php // Bagian atas: nama + foto ?>
  <header class="plant-hero mb-4">
    <div class="plant-hero-copy">
      <span class="plant-eyebrow"><i class="bi bi-flower1"></i> Kebun sekolah</span>
      <h1><?= e($p['nama']) ?></h1>
      <?php if (trim($p['ilmiah'])): ?><p class="plant-scientific"><?= e($p['ilmiah']) ?></p><?php endif; ?>
      <p class="plant-hero-note mb-0">Yuk, kenali lebih dekat tanaman yang tumbuh di sekitar kita.</p>
    </div>
    <div class="plant-hero-visual">
      <?php if (!empty($p['foto'])): ?>
        <img class="plant-detail-photo" src="uploads/<?= e($p['foto']) ?>" alt="Foto tanaman <?= e($p['nama']) ?>">
      <?php else: ?>
        <div class="plant-photo-placeholder" aria-label="Foto belum tersedia"><i class="bi bi-flower2"></i></div>
      <?php endif; ?>
    </div>
  </header>

  <?php if (!empty($p['cek'])): ?><div class="alert alert-warning py-2 small"><i class="bi bi-info-circle"></i> Informasi ini dibuat otomatis dan sedang diperiksa oleh guru.</div><?php endif; ?>

  <div class="plant-info-grid">

    <?php // Kotak Deskripsi ?>
    <?php if (trim((string)$p['deskripsi'])): ?>
    <section class="plant-info-card">
      <div class="plant-info-heading">
        <div class="plant-info-icon"><i class="bi bi-card-text"></i></div>
        <h2>Deskripsi</h2>
      </div>
      <div class="plant-info-content">
        <p class="mb-0"><?= nl2br(e($p['deskripsi'])) ?></p>
      </div>
    </section>
    <?php endif; ?>

    <?php // Kotak Ciri-ciri, Manfaat, Cara merawat, Fakta menarik ?>
    <?php foreach ($bagian as $b):
      $kolom = $b[0];
      $judul = $b[1];
      $ikon = $b[2];
      if (trim($p[$kolom])): ?>
    <section class="plant-info-card">
      <div class="plant-info-heading">
        <div class="plant-info-icon"><i class="bi <?= $ikon ?>"></i></div>
        <h2><?= $judul ?></h2>
      </div>
      <div class="plant-info-content">
        <?php if ($kolom === 'manfaat'): ?>
          <?php // Manfaat: daftar berpoin, satu baris = satu poin ?>
          <ul class="plant-points">
            <?php foreach (preg_split('/\r\n|\r|\n/', trim($p[$kolom])) as $poin): ?>
              <?php if (trim($poin) !== ''): ?><li><?= e(trim($poin)) ?></li><?php endif; ?>
            <?php endforeach; ?>
          </ul>
        <?php elseif ($kolom === 'rawat'): ?>
          <?php // Cara merawat: daftar bernomor, satu baris = satu langkah ?>
          <ol class="plant-points">
            <?php foreach (preg_split('/\r\n|\r|\n/', trim($p[$kolom])) as $poin): ?>
              <?php if (trim($poin) !== ''): ?><li><?= e(trim($poin)) ?></li><?php endif; ?>
            <?php endforeach; ?>
          </ol>
        <?php else: ?>
          <p class="mb-0"><?= nl2br(e($p[$kolom])) ?></p>
        <?php endif; ?>
      </div>
    </section>
    <?php endif; endforeach; ?>

  </div>

  <?php // Tombol video YouTube (hanya tampil kalau ada link yang valid) ?>
  <?php if (!empty($p['youtube_url']) && is_youtube_url($p['youtube_url'])): ?>
    <section class="card video-card mt-4">
      <div class="card-body p-4 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
        <div><h2 class="h5 mb-1"><i class="bi bi-play-btn-fill text-danger"></i> Video cara menanam</h2>
          <p class="text-muted mb-0">Tonton panduan menanam tanaman ini di YouTube.</p></div>
        <a class="btn btn-danger rounded-pill flex-shrink-0" href="<?= e($p['youtube_url']) ?>" target="_blank" rel="noopener noreferrer">
          <i class="bi bi-youtube"></i> Tonton di YouTube
        </a>
      </div>
    </section>
  <?php endif; ?>
</div>
<?php endif;
include __DIR__ . '/includes/footer.php'; ?>
