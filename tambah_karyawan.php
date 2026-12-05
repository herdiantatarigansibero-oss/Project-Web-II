<?php
require 'koneksi.php';
$judul = 'Tambah karyawan';
$error = '';
$nilai = ['nip' => '', 'nama_karyawan' => '', 'id_jabatan' => '', 'gaji_pokok' => '', 'tunjangan' => '0'];
$daftar_jabatan = $conn->query('SELECT * FROM jabatan ORDER BY nama_jabatan')->fetch_all(MYSQLI_ASSOC);
$id_valid = array_map('strval', array_column($daftar_jabatan, 'id_jabatan'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($nilai as $k => $v) { $nilai[$k] = trim($_POST[$k] ?? ($k === 'tunjangan' ? '0' : '')); }

    if ($nilai['nip'] === '' || $nilai['nama_karyawan'] === '' || $nilai['gaji_pokok'] === '') {
        $error = 'NIP, nama karyawan, dan gaji pokok wajib diisi.';
    } elseif (!preg_match('/^[0-9]{1,20}$/', $nilai['nip'])) {
        $error = 'NIP hanya boleh berisi angka (maksimal 20 digit).';
    } elseif (!is_numeric($nilai['gaji_pokok']) || $nilai['gaji_pokok'] < 0 ||
              !is_numeric($nilai['tunjangan']) || $nilai['tunjangan'] < 0) {
        $error = 'Gaji pokok dan tunjangan harus berupa angka, tidak boleh negatif.';
    } elseif ($nilai['id_jabatan'] !== '' && !in_array($nilai['id_jabatan'], $id_valid, true)) {
        $error = 'Jabatan yang dipilih tidak valid.';
    } else {
        $cek = $conn->prepare('SELECT 1 FROM karyawan WHERE nip = ?');
        $cek->bind_param('s', $nilai['nip']);
        $cek->execute();
        if ($cek->get_result()->num_rows > 0) {
            $error = 'NIP ' . $nilai['nip'] . ' sudah terdaftar. Gunakan NIP lain.';
        } else {
            $id_jab = ($nilai['id_jabatan'] === '') ? null : (int)$nilai['id_jabatan'];
            $stmt = $conn->prepare('INSERT INTO karyawan (nip, nama_karyawan, id_jabatan, gaji_pokok, tunjangan) VALUES (?, ?, ?, ?, ?)');
            $stmt->bind_param('ssidd', $nilai['nip'], $nilai['nama_karyawan'], $id_jab, $nilai['gaji_pokok'], $nilai['tunjangan']);
            $stmt->execute();
            set_pesan('sukses', $nilai['nama_karyawan'] . ' berhasil ditambahkan.');
            header('Location: data_karyawan.php');
            exit;
        }
    }
}
require 'header.php';
?>
<h1>Tambah karyawan</h1>
<p class="sub">Isi data karyawan baru. NIP tidak bisa diubah setelah disimpan.</p>

<?php if ($error): ?><div class="pesan gagal"><?= e($error) ?></div><?php endif; ?>

<form method="post" class="form kotak">
  <label>NIP
    <input type="text" name="nip" inputmode="numeric" maxlength="20" value="<?= e($nilai['nip']) ?>" required>
  </label>
  <label>Nama karyawan
    <input type="text" name="nama_karyawan" maxlength="100" value="<?= e($nilai['nama_karyawan']) ?>" required>
  </label>
  <label>Jabatan
    <select name="id_jabatan" id="jabatan">
      <option value="">Tanpa jabatan</option>
      <?php foreach ($daftar_jabatan as $j): ?>
        <option value="<?= (int)$j['id_jabatan'] ?>"
                data-gaji="<?= (int)$j['gaji_pokok'] ?>" data-tunjangan="<?= (int)$j['tunjangan'] ?>"
                <?= (string)$nilai['id_jabatan'] === (string)$j['id_jabatan'] ? 'selected' : '' ?>>
          <?= e($j['nama_jabatan']) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <span class="petunjuk">
      <?= $daftar_jabatan ? 'Memilih jabatan mengisi gaji pokok dan tunjangan otomatis, tetap bisa diubah.'
                          : 'Belum ada jabatan. <a href="jabatan.php">Buat jabatan</a> dulu bila diperlukan.' ?>
    </span>
  </label>
  <div class="baris">
    <label>Gaji pokok (Rp)
      <input type="number" name="gaji_pokok" id="gaji_pokok" min="0" step="1000" value="<?= e($nilai['gaji_pokok']) ?>" required>
    </label>
    <label>Tunjangan (Rp)
      <input type="number" name="tunjangan" id="tunjangan" min="0" step="1000" value="<?= e($nilai['tunjangan']) ?>">
    </label>
  </div>
  <div class="aksi">
    <button type="submit" class="tombol">Simpan karyawan</button>
    <a href="data_karyawan.php" class="tombol-pelan">Batal</a>
  </div>
</form>
<script>
document.getElementById('jabatan').addEventListener('change', function () {
  var o = this.options[this.selectedIndex];
  if (!o.value) return;
  document.getElementById('gaji_pokok').value = o.dataset.gaji;
  document.getElementById('tunjangan').value = o.dataset.tunjangan;
});
</script>
<?php require 'footer.php'; ?>
