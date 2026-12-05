<?php
require 'koneksi.php';
$judul = 'Dashboard';

$ringkas = $conn->query("SELECT COUNT(*) AS jumlah,
        COALESCE(SUM(gaji_pokok),0) AS total_pokok,
        COALESCE(SUM(tunjangan),0)  AS total_tunjangan,
        COALESCE(AVG(gaji_pokok + tunjangan),0) AS rata_rata
    FROM karyawan")->fetch_assoc();
$total_gaji = $ringkas['total_pokok'] + $ringkas['total_tunjangan'];

$terbaru = $conn->query("SELECT * FROM karyawan ORDER BY created_at DESC, nip DESC LIMIT 5");
$tertinggi = $conn->query("SELECT nama_karyawan, (gaji_pokok + tunjangan) AS total FROM karyawan ORDER BY total DESC LIMIT 5");
$maks = 0; $daftar_tertinggi = [];
while ($r = $tertinggi->fetch_assoc()) { $daftar_tertinggi[] = $r; $maks = max($maks, $r['total']); }

$bulan_ini = date('Y-m');
$st = $conn->prepare('SELECT COUNT(*) AS sudah, COALESCE(SUM(total_potongan),0) AS potongan, COALESCE(SUM(gaji_bersih),0) AS bersih
                      FROM penggajian WHERE periode = ?');
$st->bind_param('s', $bulan_ini);
$st->execute();
$bln = $st->get_result()->fetch_assoc();

require 'header.php';
?>
<h1>Dashboard</h1>
<p class="sub">Ringkasan penggajian seluruh karyawan.</p>

<section class="ringkasan">
  <div class="utama">
    <span>Total pengeluaran gaji per bulan</span>
    <strong><?= rupiah($total_gaji) ?></strong>
    <em>untuk <?= (int)$ringkas['jumlah'] ?> karyawan, rata-rata <?= rupiah($ringkas['rata_rata']) ?> per orang</em>
  </div>
  <div class="angka"><span>Karyawan</span><strong><?= (int)$ringkas['jumlah'] ?></strong></div>
  <div class="angka"><span>Gaji pokok</span><strong><?= rupiah($ringkas['total_pokok']) ?></strong></div>
  <div class="angka"><span>Tunjangan</span><strong><?= rupiah($ringkas['total_tunjangan']) ?></strong></div>
</section>

<section class="kotak bulan-ini">
  <div>
    <h2>Gaji <?= e(nama_periode($bulan_ini)) ?></h2>
    <p><?= (int)$bln['sudah'] ?> dari <?= (int)$ringkas['jumlah'] ?> karyawan sudah mengambil gaji.
       Total potongan <?= rupiah($bln['potongan']) ?>, gaji bersih dibayarkan <?= rupiah($bln['bersih']) ?>.</p>
  </div>
  <a href="penggajian.php" class="tombol">Buka penggajian</a>
</section>

<div class="dua-kolom">
  <section class="kotak">
    <h2>Karyawan terbaru</h2>
    <?php if ($terbaru->num_rows === 0): ?>
      <p class="kosong">Belum ada karyawan. <a href="tambah_karyawan.php">Tambah karyawan pertama</a>.</p>
    <?php else: ?>
    <table>
      <thead><tr><th>NIP</th><th>Nama</th><th class="kanan">Total gaji</th></tr></thead>
      <tbody>
      <?php while ($k = $terbaru->fetch_assoc()): ?>
        <tr>
          <td class="mono"><?= e($k['nip']) ?></td>
          <td><?= e($k['nama_karyawan']) ?></td>
          <td class="kanan"><?= rupiah($k['gaji_pokok'] + $k['tunjangan']) ?></td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </section>

  <section class="kotak">
    <h2>Gaji tertinggi</h2>
    <?php foreach ($daftar_tertinggi as $r): $lebar = $maks > 0 ? round($r['total'] / $maks * 100) : 0; ?>
      <div class="batang">
        <div class="batang-info"><span><?= e($r['nama_karyawan']) ?></span><span><?= rupiah($r['total']) ?></span></div>
        <div class="batang-bg"><div style="width: <?= $lebar ?>%"></div></div>
      </div>
    <?php endforeach; ?>
    <?php if (!$daftar_tertinggi): ?><p class="kosong">Belum ada data.</p><?php endif; ?>
  </section>
</div>
<?php require 'footer.php'; ?>
