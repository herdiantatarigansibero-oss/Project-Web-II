<?php
require 'koneksi.php';
$judul = 'Pengaturan BPJS';
$error = '';
$p = ambil_pengaturan($conn);
$kunci_angka = ['kes_persen','kes_batas','kes_batas_min','jht_persen','jp_persen','jp_batas'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $baru = ['nama_perusahaan' => trim($_POST['nama_perusahaan'] ?? '')];
    foreach ($kunci_angka as $k) { $baru[$k] = trim($_POST[$k] ?? ''); }
    $p = array_merge($p, $baru);

    $angka_ok = true;
    foreach ($kunci_angka as $k) {
        if (!is_numeric($baru[$k]) || $baru[$k] < 0) $angka_ok = false;
    }
    if ($baru['nama_perusahaan'] === '') {
        $error = 'Nama perusahaan wajib diisi.';
    } elseif (!$angka_ok) {
        $error = 'Persentase dan batas upah harus berupa angka, tidak boleh negatif.';
    } elseif ($baru['kes_persen'] > 100 || $baru['jht_persen'] > 100 || $baru['jp_persen'] > 100) {
        $error = 'Persentase tidak boleh lebih dari 100.';
    } elseif ($baru['kes_batas_min'] > $baru['kes_batas']) {
        $error = 'Batas upah minimal BPJS Kesehatan tidak boleh lebih besar dari batas maksimal.';
    } else {
        $stmt = $conn->prepare('INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?)
                                ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)');
        foreach ($baru as $kunci => $nilai) {
            $stmt->bind_param('ss', $kunci, $nilai);
            $stmt->execute();
        }
        set_pesan('sukses', 'Pengaturan disimpan. Berlaku untuk gaji yang diambil setelah ini.');
        header('Location: pengaturan.php'); exit;
    }
}
require 'header.php';
?>
<h1>Pengaturan BPJS</h1>
<p class="sub">Tarif bagian karyawan yang dipotong otomatis dari gaji. Cek tarif dan batas upah terbaru di BPJS sebelum dipakai.</p>

<?php if ($error): ?><div class="pesan gagal"><?= e($error) ?></div><?php endif; ?>

<form method="post" class="form kotak">
  <label>Nama perusahaan (tampil di slip gaji)
    <input type="text" name="nama_perusahaan" maxlength="100" value="<?= e($p['nama_perusahaan']) ?>" required>
  </label>

  <h2>BPJS Kesehatan</h2>
  <div class="baris">
    <label>Potongan karyawan (%)
      <input type="number" name="kes_persen" min="0" max="100" step="0.01" value="<?= e($p['kes_persen']) ?>" required>
    </label>
    <label>Batas upah maksimal (Rp)
      <input type="number" name="kes_batas" min="0" step="1" value="<?= e($p['kes_batas']) ?>" required>
    </label>
  </div>
  <label>Batas upah minimal (Rp) — isi UMK/UMP lokasi usaha, 0 bila tidak dipakai
    <input type="number" name="kes_batas_min" min="0" step="1" value="<?= e($p['kes_batas_min']) ?>" required>
  </label>

  <h2>BPJS Ketenagakerjaan</h2>
  <div class="baris">
    <label>JHT — potongan karyawan (%)
      <input type="number" name="jht_persen" min="0" max="100" step="0.01" value="<?= e($p['jht_persen']) ?>" required>
    </label>
    <label>JP — potongan karyawan (%)
      <input type="number" name="jp_persen" min="0" max="100" step="0.01" value="<?= e($p['jp_persen']) ?>" required>
    </label>
  </div>
  <label>Batas upah maksimal JP (Rp)
    <input type="number" name="jp_batas" min="0" step="1" value="<?= e($p['jp_batas']) ?>" required>
  </label>

  <div class="aksi"><button type="submit" class="tombol">Simpan pengaturan</button></div>
</form>
<?php require 'footer.php'; ?>
