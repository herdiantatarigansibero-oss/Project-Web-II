<?php
require 'koneksi.php';
$judul = 'Ubah karyawan';
$error = '';

$nip = $_GET['nip'] ?? ($_POST['nip'] ?? '');
$stmt = $conn->prepare('SELECT * FROM karyawan WHERE nip = ?');
$stmt->bind_param('s', $nip);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
if (!$data) {
    set_pesan('gagal', 'Karyawan tidak ditemukan.');
    header('Location: data_karyawan.php');
    exit;
}
$daftar_jabatan = $conn->query('SELECT * FROM jabatan ORDER BY nama_jabatan')->fetch_all(MYSQLI_ASSOC);
$id_valid = array_map('strval', array_column($daftar_jabatan, 'id_jabatan'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data['nama_karyawan'] = trim($_POST['nama_karyawan'] ?? '');
    $data['id_jabatan']    = trim($_POST['id_jabatan'] ?? '');
    $data['gaji_pokok']    = trim($_POST['gaji_pokok'] ?? '');
    $data['tunjangan']     = trim($_POST['tunjangan'] ?? '0');

    if ($data['nama_karyawan'] === '' || $data['gaji_pokok'] === '') {
        $error = 'Nama karyawan dan gaji pokok wajib diisi.';
    } elseif (!is_numeric($data['gaji_pokok']) || $data['gaji_pokok'] < 0 ||
              !is_numeric($data['tunjangan']) || $data['tunjangan'] < 0) {
        $error = 'Gaji pokok dan tunjangan harus berupa angka, tidak boleh negatif.';
    } elseif ($data['id_jabatan'] !== '' && !in_array($data['id_jabatan'], $id_valid, true)) {
        $error = 'Jabatan yang dipilih tidak valid.';
    } else {
        $id_jab = ($data['id_jabatan'] === '') ? null : (int)$data['id_jabatan'];
        $up = $conn->prepare('UPDATE karyawan SET nama_karyawan = ?, id_jabatan = ?, gaji_pokok = ?, tunjangan = ? WHERE nip = ?');
        $up->bind_param('sidds', $data['nama_karyawan'], $id_jab, $data['gaji_pokok'], $data['tunjangan'], $nip);
        $up->execute();
        set_pesan('sukses', 'Data ' . $data['nama_karyawan'] . ' berhasil diperbarui.');
        header('Location: data_karyawan.php');
        exit;
    }
}
require 'header.php';
?>
<h1>Ubah karyawan</h1>
<p class="sub">Perbarui nama, jabatan, gaji pokok, atau tunjangan.</p>

<?php if ($error): ?><div class="pesan gagal"><?= e($error) ?></div><?php endif; ?>

<form method="post" class="form kotak">
  <input type="hidden" name="nip" value="<?= e($nip) ?>">
  <label>NIP
    <input type="text" value="<?= e($nip) ?>" disabled>
  </label>
  <label>Nama karyawan
    <input type="text" name="nama_karyawan" maxlength="100" value="<?= e($data['nama_karyawan']) ?>" required>
  </label>
  <label>Jabatan
    <select name="id_jabatan" id="jabatan">
      <option value="">Tanpa jabatan</option>
      <?php foreach ($daftar_jabatan as $j): ?>
        <option value="<?= (int)$j['id_jabatan'] ?>"
                data-gaji="<?= (int)$j['gaji_pokok'] ?>" data-tunjangan="<?= (int)$j['tunjangan'] ?>"
                <?= (string)$data['id_jabatan'] === (string)$j['id_jabatan'] ? 'selected' : '' ?>>
          <?= e($j['nama_jabatan']) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <span class="petunjuk">Mengganti jabatan mengisi ulang gaji pokok dan tunjangan, tetap bisa diubah sebelum disimpan.</span>
  </label>
  <div class="baris">
    <label>Gaji pokok (Rp)
      <input type="number" name="gaji_pokok" id="gaji_pokok" min="0" step="1000" value="<?= e($data['gaji_pokok'] + 0) ?>" required>
    </label>
    <label>Tunjangan (Rp)
      <input type="number" name="tunjangan" id="tunjangan" min="0" step="1000" value="<?= e($data['tunjangan'] + 0) ?>">
    </label>
  </div>
  <div class="aksi">
    <button type="submit" class="tombol">Simpan perubahan</button>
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
