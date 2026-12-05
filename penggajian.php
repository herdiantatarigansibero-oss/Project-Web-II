<?php
require 'koneksi.php';
$judul = 'Penggajian';
$periode_sekarang = date('Y-m');   // sinkron dengan tanggal server
$p = ambil_pengaturan($conn);

// ---- Proses pengambilan gaji ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    if (($_POST['periode'] ?? '') !== $periode_sekarang) {
        set_pesan('gagal', 'Gaji hanya bisa diambil pada bulan berjalan, yaitu ' . nama_periode($periode_sekarang) . '.');
        header('Location: penggajian.php'); exit;
    }
    if ($aksi === 'ambil' && !empty($_POST['nip'])) {
        if (simpan_gaji($conn, $_POST['nip'], $periode_sekarang, $p)) {
            set_pesan('sukses', 'Gaji berhasil diambil. Slip gaji sudah bisa dicetak.');
        } else {
            set_pesan('gagal', 'Gaji karyawan ini sudah diambil atau karyawan tidak ditemukan.');
        }
    } elseif ($aksi === 'ambil_semua') {
        $q = $conn->prepare('SELECT k.nip FROM karyawan k
                             LEFT JOIN penggajian g ON g.nip = k.nip AND g.periode = ?
                             WHERE g.id IS NULL');
        $q->bind_param('s', $periode_sekarang);
        $q->execute();
        $belum = $q->get_result()->fetch_all(MYSQLI_ASSOC);
        $jumlah = 0;
        foreach ($belum as $b) { if (simpan_gaji($conn, $b['nip'], $periode_sekarang, $p)) $jumlah++; }
        set_pesan('sukses', $jumlah . ' karyawan berhasil mengambil gaji untuk ' . nama_periode($periode_sekarang) . '.');
    }
    header('Location: penggajian.php'); exit;
}

// ---- Pilih periode (tidak boleh melewati bulan ini) ----
$periode = $_GET['periode'] ?? $periode_sekarang;
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode) || $periode > $periode_sekarang) {
    $periode = $periode_sekarang;
}
$bisa_ambil = ($periode === $periode_sekarang);

$q = $conn->prepare('SELECT k.nip, k.nama_karyawan, k.gaji_pokok, k.tunjangan,
        g.id AS gid, g.gaji_pokok AS g_pokok, g.tunjangan AS g_tunj, g.bpjs_kesehatan, g.bpjs_jht, g.bpjs_jp,
        g.total_potongan, g.gaji_bersih, g.tanggal_ambil
    FROM karyawan k LEFT JOIN penggajian g ON g.nip = k.nip AND g.periode = ?
    ORDER BY k.nama_karyawan');
$q->bind_param('s', $periode);
$q->execute();
$baris = $q->get_result()->fetch_all(MYSQLI_ASSOC);

$sudah = 0; $total_bersih = 0; $total_potongan = 0;
foreach ($baris as $b) {
    if ($b['gid']) { $sudah++; $total_bersih += $b['gaji_bersih']; $total_potongan += $b['total_potongan']; }
}
$belum = count($baris) - $sudah;

require 'header.php';
?>
<div class="judul-baris">
  <div>
    <h1>Penggajian <?= e(nama_periode($periode)) ?></h1>
    <p class="sub">
      <?php if ($bisa_ambil): ?>
        <span class="badge hijau">Bulan berjalan</span> Pengambilan gaji dibuka sampai akhir bulan ini.
      <?php else: ?>
        <span class="badge abu">Riwayat</span> Periode lalu hanya bisa dilihat dan dicetak slipnya.
      <?php endif; ?>
    </p>
  </div>
  <form method="get" class="cari">
    <input type="month" name="periode" value="<?= e($periode) ?>" max="<?= e($periode_sekarang) ?>" onchange="this.form.submit()">
  </form>
</div>

<section class="ringkasan tiga">
  <div class="angka"><span>Sudah mengambil gaji</span><strong><?= $sudah ?> dari <?= count($baris) ?></strong></div>
  <div class="angka"><span>Total potongan</span><strong><?= rupiah($total_potongan) ?></strong></div>
  <div class="angka"><span>Total gaji bersih dibayarkan</span><strong><?= rupiah($total_bersih) ?></strong></div>
</section>

<?php if ($bisa_ambil && $belum > 0): ?>
<form method="post" class="bar-aksi" onsubmit="return confirm('Proses gaji <?= $belum ?> karyawan untuk <?= e(nama_periode($periode)) ?>?')">
  <input type="hidden" name="aksi" value="ambil_semua">
  <input type="hidden" name="periode" value="<?= e($periode) ?>">
  <button type="submit" class="tombol">Ambil gaji semua karyawan (<?= $belum ?>)</button>
</form>
<?php endif; ?>

<section class="kotak tabel-wrap">
<?php if (!$baris): ?>
  <p class="kosong">Belum ada karyawan. <a href="tambah_karyawan.php">Tambah karyawan</a> dulu.</p>
<?php else: ?>
  <table>
    <thead>
      <tr><th>NIP</th><th>Nama</th><th class="kanan">Gaji + tunjangan</th><th class="kanan">BPJS Kesehatan</th>
          <th class="kanan">BPJS Ketenagakerjaan</th><th class="kanan">Total potongan</th>
          <th class="kanan">Gaji bersih</th><th>Status</th></tr>
    </thead>
    <tbody>
    <?php foreach ($baris as $b):
        $ambil = !empty($b['gid']);
        $tampil = $ambil || $bisa_ambil;
        if ($ambil) {
            $dasar = $b['g_pokok'] + $b['g_tunj']; $kes = $b['bpjs_kesehatan'];
            $tk = $b['bpjs_jht'] + $b['bpjs_jp']; $bersih = $b['gaji_bersih'];
            $potongan = $b['total_potongan'];
        } elseif ($bisa_ambil) {
            $h = hitung_gaji($b['gaji_pokok'], $b['tunjangan'], $p);
            $dasar = $h['dasar']; $kes = $h['kesehatan']; $tk = $h['jht'] + $h['jp']; $bersih = $h['bersih'];
            $potongan = $h['potongan'];
        }
    ?>
      <tr>
        <td class="mono"><?= e($b['nip']) ?></td>
        <td><?= e($b['nama_karyawan']) ?></td>
        <td class="kanan"><?= $tampil ? rupiah($dasar) : '-' ?></td>
        <td class="kanan"><?= $tampil ? '- ' . rupiah($kes) : '-' ?></td>
        <td class="kanan"><?= $tampil ? '- ' . rupiah($tk) : '-' ?></td>
        <td class="kanan"><?= $tampil ? '- ' . rupiah($potongan) : '-' ?></td>
        <td class="kanan tebal"><?= $tampil ? rupiah($bersih) : '-' ?></td>
        <td>
          <?php if ($ambil): ?>
            <span class="badge hijau">Sudah diambil</span>
            <a class="link" target="_blank" href="slip_gaji.php?nip=<?= urlencode($b['nip']) ?>&periode=<?= e($periode) ?>">Cetak slip</a>
          <?php elseif ($bisa_ambil): ?>
            <form method="post" class="inline" onsubmit="return confirm('Ambil gaji <?= e(addslashes($b['nama_karyawan'])) ?> untuk <?= e(nama_periode($periode)) ?>?')">
              <input type="hidden" name="aksi" value="ambil">
              <input type="hidden" name="nip" value="<?= e($b['nip']) ?>">
              <input type="hidden" name="periode" value="<?= e($periode) ?>">
              <button type="submit" class="tombol kecil">Ambil gaji</button>
            </form>
          <?php else: ?>
            <span class="badge abu">Tidak diambil</span>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
</section>
<p class="catatan">Potongan BPJS memakai tarif di <a href="pengaturan.php">Pengaturan BPJS</a>. Gaji yang telah diambil tersimpan sebagai riwayat dan tidak berubah.</p>
<?php require 'footer.php'; ?>
