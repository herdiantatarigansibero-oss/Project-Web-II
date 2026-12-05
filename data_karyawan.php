<?php
require 'koneksi.php';
$judul = 'Data karyawan';

$cari = trim($_GET['cari'] ?? '');
$sql = 'SELECT k.*, j.nama_jabatan FROM karyawan k LEFT JOIN jabatan j ON j.id_jabatan = k.id_jabatan';
if ($cari !== '') {
    $like = '%' . $cari . '%';
    $stmt = $conn->prepare($sql . ' WHERE k.nip LIKE ? OR k.nama_karyawan LIKE ? OR j.nama_jabatan LIKE ? ORDER BY k.nama_karyawan');
    $stmt->bind_param('sss', $like, $like, $like);
    $stmt->execute();
    $hasil = $stmt->get_result();
} else {
    $hasil = $conn->query($sql . ' ORDER BY k.nama_karyawan');
}
require 'header.php';
?>
<div class="judul-baris">
  <div>
    <h1>Data karyawan</h1>
    <p class="sub"><?= $hasil->num_rows ?> karyawan<?= $cari !== '' ? ' cocok dengan "' . e($cari) . '"' : ' terdaftar' ?>.</p>
  </div>
  <a href="tambah_karyawan.php" class="tombol">Tambah karyawan</a>
</div>

<form method="get" class="cari">
  <input type="search" name="cari" placeholder="Cari NIP, nama, atau jabatan" value="<?= e($cari) ?>">
  <button type="submit" class="tombol-pelan">Cari</button>
  <?php if ($cari !== ''): ?><a href="data_karyawan.php" class="tombol-pelan">Hapus pencarian</a><?php endif; ?>
</form>

<section class="kotak tabel-wrap">
<?php if ($hasil->num_rows === 0): ?>
  <p class="kosong"><?= $cari !== '' ? 'Tidak ada karyawan yang cocok. Coba kata kunci lain.' : 'Belum ada karyawan. Klik "Tambah karyawan" untuk memulai.' ?></p>
<?php else: ?>
  <table>
    <thead>
      <tr>
        <th>NIP</th><th>Nama karyawan</th><th>Jabatan</th>
        <th class="kanan">Gaji pokok</th><th class="kanan">Tunjangan</th><th class="kanan">Total gaji</th><th></th>
      </tr>
    </thead>
    <tbody>
    <?php while ($k = $hasil->fetch_assoc()): ?>
      <tr>
        <td class="mono"><?= e($k['nip']) ?></td>
        <td><?= e($k['nama_karyawan']) ?></td>
        <td><?= $k['nama_jabatan'] !== null ? e($k['nama_jabatan']) : '-' ?></td>
        <td class="kanan"><?= rupiah($k['gaji_pokok']) ?></td>
        <td class="kanan"><?= rupiah($k['tunjangan']) ?></td>
        <td class="kanan tebal"><?= rupiah($k['gaji_pokok'] + $k['tunjangan']) ?></td>
        <td class="kanan">
          <a href="edit_karyawan.php?nip=<?= urlencode($k['nip']) ?>" class="link">Ubah</a>
          <form method="post" action="hapus_karyawan.php" class="inline"
                onsubmit="return confirm('Hapus <?= e(addslashes($k['nama_karyawan'])) ?>? Data tidak bisa dikembalikan.')">
            <input type="hidden" name="nip" value="<?= e($k['nip']) ?>">
            <button type="submit" class="link bahaya">Hapus</button>
          </form>
        </td>
      </tr>
    <?php endwhile; ?>
    </tbody>
  </table>
<?php endif; ?>
</section>
<?php require 'footer.php'; ?>
