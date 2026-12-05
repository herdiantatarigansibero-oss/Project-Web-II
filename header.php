<?php
$halaman = basename($_SERVER['PHP_SELF']);
function aktif($file) {
    global $halaman;
    return $halaman === $file ? 'aktif' : '';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul ?? 'Penggajian') ?> — Sistem Penggajian</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600&family=IBM+Plex+Mono:wght@500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<aside class="sidebar">
  <div class="brand">Gajiku<small>Sistem penggajian karyawan</small></div>
  <nav>
    <a class="<?= aktif('index.php') ?>" href="index.php">Dashboard</a>
    <a class="<?= aktif('data_karyawan.php') ?> <?= aktif('edit_karyawan.php') ?>" href="data_karyawan.php">Data karyawan</a>
    <a class="<?= aktif('tambah_karyawan.php') ?>" href="tambah_karyawan.php">Tambah karyawan</a>
    <a class="<?= aktif('jabatan.php') ?>" href="jabatan.php">Jabatan</a>
    <a class="<?= aktif('penggajian.php') ?>" href="penggajian.php">Penggajian</a>
    <a class="<?= aktif('pengaturan.php') ?>" href="pengaturan.php">Pengaturan BPJS</a>
  </nav>
</aside>
<main class="konten">
<?php if (!empty($_SESSION['pesan'])): $flash = $_SESSION['pesan']; unset($_SESSION['pesan']); ?>
  <div class="pesan <?= e($flash['jenis']) ?>"><?= e($flash['teks']) ?></div>
<?php endif; ?>
