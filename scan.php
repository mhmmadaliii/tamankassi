<?php
// scan.php - halaman scan QR lewat kamera
require __DIR__ . '/config.php';

$title = 'Scan QR';
record_visitor($pdo);
include __DIR__ . '/includes/header.php';
?>
<div class="text-center">
  <h1 class="h3 fw-bold text-success mb-3"><i class="bi bi-qr-code-scan"></i> Scan QR Tanaman</h1>
  <div id="reader" class="mb-3 bg-white"></div>
  <p id="msg" class="text-muted">Mengarahkan kamera... izinkan akses kamera jika diminta.</p>
  <button id="retry" class="btn btn-success rounded-pill mb-3" style="display:none"><i class="bi bi-arrow-repeat"></i> Nyalakan kamera lagi</button>
  <div class="card info-card mx-auto" style="max-width:480px">
    <div class="card-body">
      <h6>Atau ketik kode tanaman</h6>
      <form action="plant.php" method="get" class="input-group">
        <input name="kode" class="form-control" placeholder="contoh: sirih-gading" required>
        <button class="btn btn-success">Buka<\
            /button>
      </form>
    </div>
  </div>
</div>

<?php // Library pembaca QR ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js"></script>
<script>
  // Ambil elemen yang dibutuhkan dari halaman
  var msg = document.getElementById('msg');
  var retry = document.getElementById('retry');

  var scanner = null; // objek scanner kamera
  var done = false;   // sudah berhasil membaca QR atau belum

  // Pindah halaman setelah QR terbaca
  function go(text) {
    text = text.trim();
    if (/^https?:\/\//i.test(text)) {
      // Isi QR berupa alamat website -> langsung buka alamat itu
      location.href = text;
    } else {
      // Isi QR berupa kode tanaman -> buka halaman detail tanaman
      location.href = 'plant.php?kode=' + encodeURIComponent(text);
    }
  }

  // Menentukan ukuran kotak pemindai (70% dari sisi terkecil layar kamera)
  function ukuranKotak(lebar, tinggi) {
    var s = Math.floor(Math.min(lebar, tinggi) * 0.7);
    return {
      width: s,
      height: s
    };
  }

  // ===== [KEAMANAN #11] Tolak QR yang mengarah ke website lain =====
  // Dulu scanner membuka alamat apa pun yang ada di QR (bisa dipakai untuk
  // menipu pengunjung ke situs palsu). Sekarang hanya alamat dari website ini.
  function dariWebsiteIni(text) {
    text = text.trim();
    if (!/^https?:\/\//i.test(text)) {
      return true; // bukan alamat, berarti kode tanaman biasa
    }
    try {
      return new URL(text).host === location.host;
    } catch (e) {
      return false;
    }
  }

  // Dipanggil saat QR berhasil terbaca
  function qrTerbaca(text) {
    if (done) return;
    if (!dariWebsiteIni(text)) {
      msg.textContent = 'QR ini bukan dari website kebun sekolah, jadi tidak dibuka.';
      return;
    }
    msg.textContent = 'Arahkan kamera ke QR code pada tanaman. Otomatis terbaca.'; // hapus pesan penolakan sebelumnya
    done = true;
    scanner.stop().catch(function() {});
    go(text);
  }

  // Menyalakan kamera dan mulai memindai
  function startScan() {
    retry.style.display = 'none';

    // Kamera hanya bisa jalan di HTTPS atau localhost
    if (!window.isSecureContext) {
      msg.innerHTML = 'Kamera live hanya bisa menyala lewat <b>HTTPS</b> (atau localhost). Buka website ini lewat alamat HTTPS, atau ketik kode tanaman di bawah.';
      return;
    }
    // Library QR harus sudah termuat
    if (!window.Html5Qrcode) {
      msg.textContent = 'Library scanner gagal dimuat. Periksa koneksi internet lalu muat ulang.';
      return;
    }

    scanner = new Html5Qrcode('reader');
    scanner.start({
          facingMode: 'environment'
        }, {
          fps: 12,
          qrbox: ukuranKotak
        },
        qrTerbaca,
        function() {}
      ).then(function() {
        // Kamera berhasil menyala
        msg.textContent = 'Arahkan kamera ke QR code pada tanaman. Otomatis terbaca.';
      })
      .catch(function() {
        // Kamera gagal dibuka
        msg.textContent = 'Kamera tidak bisa dibuka. Izinkan akses kamera di browser, lalu coba lagi.';
        retry.style.display = 'inline-block';
      });
  }

  // Tombol "Nyalakan kamera lagi"
  retry.addEventListener('click', startScan);

  // Langsung nyalakan kamera saat halaman dibuka
  startScan();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
