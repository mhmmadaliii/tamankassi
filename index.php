<?php
// index.php - halaman utama: daftar tanaman + pencarian + filter jenis
require __DIR__ . '/config.php';

$title = 'Daftar Tanaman';
$visitorCount = record_visitor($pdo);

// Ambil kata pencarian dan jenis tanaman dari alamat (?q=...&kategori=...)
$q = '';
// [KEAMANAN #8] Hanya terima teks biasa (bukan data aneh seperti array)
if (isset($_GET['q']) && is_string($_GET['q'])) {
  $q = trim($_GET['q']);
}
$kategori = '';
if (isset($_GET['kategori']) && is_string($_GET['kategori'])) {
  $kategori = trim($_GET['kategori']);
}

// Susun perintah SQL sesuai pencarian / filter
$sql = "SELECT * FROM plants WHERE 1=1";
$params = [];
if ($q !== '') {
  $sql .= " AND (nama LIKE ? OR ilmiah LIKE ?)";
  $params[] = "%$q%";
  $params[] = "%$q%";
}
if ($kategori !== '') {
  $sql .= " AND kategori = ?";
  $params[] = $kategori;
}
$sql .= " ORDER BY nama";

$st = $pdo->prepare($sql);
$st->execute($params);
$plants = $st->fetchAll();

// Daftar jenis tanaman untuk tombol filter
$categories = $pdo->query("SELECT DISTINCT kategori FROM plants WHERE kategori IS NOT NULL AND kategori<>'' ORDER BY kategori")->fetchAll(PDO::FETCH_COLUMN);

include __DIR__ . '/includes/header.php';
?>
<div class="text-center mb-4">
  <h1 class="h3 fw-bold text-success">🌿 Kenali Tanaman di Sekolah Kita</h1>
  <div class="visitor-counter" aria-label="Jumlah pengunjung website">
    <span class="visitor-counter-icon"><i class="bi bi-people-fill"></i></span>
    <div>
      <strong><?= number_format($visitorCount, 0, ',', '.') ?></strong>
      <span>pengunjung telah mengakses</span>
    </div>
  </div>
</div>

<?php // Form pencarian ?>
<form class="plant-search mb-3" method="get">
  <div class="plant-searchbar">
    <i class="bi bi-search" aria-hidden="true"></i>
    <input id="plant-search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari nama tanaman..." aria-label="Cari nama tanaman">
    <?php if ($kategori !== ''): ?><input type="hidden" name="kategori" value="<?= e($kategori) ?>"><?php endif; ?>
    <button class="btn btn-success" type="submit">Cari</button>
  </div>
</form>

<?php // Tombol filter jenis tanaman ?>
<nav class="plant-category-filters mb-4" aria-label="Filter jenis tanaman">
  <a class="plant-category-chip <?= $kategori === '' ? 'active' : '' ?>" href="?q=<?= urlencode($q) ?>" <?= $kategori === '' ? 'aria-current="true"' : '' ?>>Semua</a>
  <?php foreach ($categories as $category): ?>
    <a class="plant-category-chip <?= $kategori === $category ? 'active' : '' ?>" href="?q=<?= urlencode($q) ?>&amp;kategori=<?= urlencode($category) ?>" <?= $kategori === $category ? 'aria-current="true"' : '' ?>><?= e($category) ?></a>
  <?php endforeach; ?>
</nav>

<?php // Daftar tanaman ?>
<?php if (!$plants): ?>
  <div class="alert alert-light text-center">Belum ada tanaman<?= ($q || $kategori) ? ' yang cocok' : '' ?>.</div>
<?php else: ?>
  <div class="row g-3">
    <?php foreach ($plants as $p): ?>
      <div class="col-6 col-md-4 col-lg-3">
        <a href="plant.php?kode=<?= urlencode($p['kode']) ?>" class="text-decoration-none text-dark">
          <div class="card plant-card h-100 shadow-sm">
            <?php if ($p['foto']): ?><img class="plant-thumb" src="uploads/<?= e($p['foto']) ?>" alt="<?= e($p['nama']) ?>" loading="lazy">
            <?php else: ?><div class="thumb-ph">🌿</div><?php endif; ?>
            <div class="card-body p-2 text-center">
              <div class="fw-bold"><?= e($p['nama']) ?></div>
              <div class="small fst-italic text-muted"><?= e($p['ilmiah']) ?></div>
            </div>
          </div>
        </a>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
