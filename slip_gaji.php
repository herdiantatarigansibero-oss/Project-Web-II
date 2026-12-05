<?php
require 'koneksi.php';
$nip = $_GET['nip'] ?? '';
$periode = $_GET['periode'] ?? '';

$q = $conn->prepare('SELECT g.*, k.nama_karyawan, j.nama_jabatan FROM penggajian g
                     JOIN karyawan k ON k.nip = g.nip
                     LEFT JOIN jabatan j ON j.id_jabatan = k.id_jabatan WHERE g.nip = ? AND g.periode = ?');
$q->bind_param('ss', $nip, $periode);
$q->execute();
$s = $q->get_result()->fetch_assoc();
if (!$s) {
    set_pesan('gagal', 'Slip belum tersedia. Gaji periode tersebut belum diambil.');
    header('Location: penggajian.php'); exit;
}
$p = ambil_pengaturan($conn);
$pendapatan = $s['gaji_pokok'] + $s['tunjangan'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Slip Gaji <?= e($s['nama_karyawan']) ?> — <?= e(nama_periode($periode)) ?></title>
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600&family=IBM+Plex+Mono:wght@500&display=swap" rel="stylesheet">
<style>
  *{box-sizing:border-box}
  body{margin:0;background:#e9ece9;font-family:'IBM Plex Sans',system-ui,sans-serif;color:#1d2a26;font-size:14px;line-height:1.5}
  .alat{max-width:720px;margin:20px auto 0;display:flex;gap:10px;padding:0 12px}
  .alat button,.alat a{padding:10px 18px;border-radius:6px;border:1px solid #1f6f54;background:#1f6f54;color:#fff;
    font:inherit;cursor:pointer;text-decoration:none}
  .alat a{background:#fff;color:#14503c;border-color:#c9d1cc}
  .slip{max-width:720px;margin:14px auto 30px;background:#fff;padding:36px 40px;border:1px solid #d5dbd7}
  .kop{display:flex;justify-content:space-between;align-items:flex-end;border-bottom:2px solid #14503c;padding-bottom:12px;margin-bottom:18px}
  .kop h1{margin:0;font-size:20px}.kop p{margin:0;color:#66736e}
  .kop .judul{text-align:right;font-weight:600;font-size:16px}
  .identitas{display:grid;grid-template-columns:1fr 1fr;gap:4px 24px;margin-bottom:22px}
  .identitas div{display:flex;gap:8px}.identitas span{color:#66736e;min-width:86px}
  table{width:100%;border-collapse:collapse;margin-bottom:18px}
  th{text-align:left;font-weight:600;padding:8px 10px;background:#eef3f0;border-bottom:1px solid #d5dbd7}
  td{padding:8px 10px;border-bottom:1px solid #eef1ee}
  .kanan{text-align:right;font-family:'IBM Plex Mono',monospace;font-size:13px}
  .jumlah td{font-weight:600;border-top:1px solid #1d2a26;border-bottom:0}
  .bersih{display:flex;justify-content:space-between;align-items:center;background:#14503c;color:#fff;padding:14px 18px;border-radius:4px;margin:6px 0 26px}
  .bersih strong{font-size:22px;font-family:'IBM Plex Mono',monospace}
  .ttd{display:flex;justify-content:space-between;margin-top:10px;text-align:center}
  .ttd div{width:200px}.ttd .garis{height:64px;border-bottom:1px solid #1d2a26;margin-bottom:6px}
  .foot{margin-top:22px;color:#66736e;font-size:12px}
  @media print{
    @page{size:A4;margin:14mm}
    body{background:#fff}.alat{display:none}
    .slip{border:0;margin:0;padding:0;max-width:none}
    .bersih{-webkit-print-color-adjust:exact;print-color-adjust:exact}
    th{-webkit-print-color-adjust:exact;print-color-adjust:exact}
  }
</style>
</head>
<body>
<div class="alat">
  <button onclick="window.print()">Cetak slip gaji</button>
  <a href="penggajian.php?periode=<?= e($periode) ?>">Kembali</a>
</div>
<div class="slip">
  <div class="kop">
    <div><h1><?= e($p['nama_perusahaan']) ?></h1><p>Slip gaji karyawan</p></div>
    <div class="judul">Periode <?= e(nama_periode($periode)) ?></div>
  </div>

  <div class="identitas">
    <div><span>NIP</span><b><?= e($s['nip']) ?></b></div>
    <div><span>Tanggal ambil</span><b><?= e(date('d-m-Y H:i', strtotime($s['tanggal_ambil']))) ?> WIB</b></div>
    <div><span>Nama</span><b><?= e($s['nama_karyawan']) ?></b></div>
    <div><span>Jabatan</span><b><?= $s['nama_jabatan'] !== null ? e($s['nama_jabatan']) : '-' ?></b></div>
  </div>
  <table>
    <thead><tr><th>Pendapatan</th><th class="kanan">Jumlah</th></tr></thead>
    <tbody>
      <tr><td>Gaji pokok</td><td class="kanan"><?= rupiah($s['gaji_pokok']) ?></td></tr>
      <tr><td>Tunjangan</td><td class="kanan"><?= rupiah($s['tunjangan']) ?></td></tr>
      <tr class="jumlah"><td>Total pendapatan</td><td class="kanan"><?= rupiah($pendapatan) ?></td></tr>
    </tbody>
  </table>

  <table>
    <thead><tr><th>Potongan</th><th class="kanan">Jumlah</th></tr></thead>
    <tbody>
      <tr><td>BPJS Kesehatan</td><td class="kanan"><?= rupiah($s['bpjs_kesehatan']) ?></td></tr>
      <tr><td>BPJS Ketenagakerjaan — Jaminan Hari Tua (JHT)</td><td class="kanan"><?= rupiah($s['bpjs_jht']) ?></td></tr>
      <tr><td>BPJS Ketenagakerjaan — Jaminan Pensiun (JP)</td><td class="kanan"><?= rupiah($s['bpjs_jp']) ?></td></tr>
      <?php $potongan_bpjs = $s['bpjs_kesehatan'] + $s['bpjs_jht'] + $s['bpjs_jp']; ?>
      <?php if ($s['total_potongan'] > $potongan_bpjs): ?>
        <tr><td>Potongan lainnya</td><td class="kanan"><?= rupiah($s['total_potongan'] - $potongan_bpjs) ?></td></tr>
      <?php endif; ?>
      <tr class="jumlah"><td>Total potongan</td><td class="kanan"><?= rupiah($s['total_potongan']) ?></td></tr>
    </tbody>
  </table>

  <div class="bersih"><span>Gaji bersih diterima</span><strong><?= rupiah($s['gaji_bersih']) ?></strong></div>

  <div class="ttd">
    <div><div class="garis"></div>Bagian Keuangan</div>
    <div><div class="garis"></div><?= e($s['nama_karyawan']) ?></div>
  </div>
  <p class="foot">Slip ini dibuat otomatis oleh sistem penggajian. Potongan BPJS adalah bagian yang ditanggung karyawan.</p>
</div>
</body>
</html>
