<?php
require 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['nip'])) {
    try {
        $stmt = $conn->prepare('DELETE FROM karyawan WHERE nip = ?');
        $stmt->bind_param('s', $_POST['nip']);
        $stmt->execute();
        set_pesan('sukses', 'Karyawan berhasil dihapus.');
    } catch (mysqli_sql_exception $e) {
        set_pesan('gagal', 'Karyawan tidak bisa dihapus karena sudah punya riwayat penggajian.');
    }
}
header('Location: data_karyawan.php');
exit;
