<?php
// Konfigurasi koneksi database — sesuaikan dengan server Anda
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'db_penggajian';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    die('Koneksi database gagal. Pastikan MySQL berjalan dan database.sql sudah diimpor.');
}

date_default_timezone_set('Asia/Jakarta'); // WIB — dipakai untuk menentukan bulan berjalan
session_start();

function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}
function e($teks) {
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}
function set_pesan($jenis, $teks) {
    $_SESSION['pesan'] = ['jenis' => $jenis, 'teks' => $teks];
}

function nama_periode($periode) {
    $bulan = ['01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April','05'=>'Mei','06'=>'Juni',
              '07'=>'Juli','08'=>'Agustus','09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'];
    [$tahun, $bln] = explode('-', $periode);
    return $bulan[$bln] . ' ' . $tahun;
}

// Ambil pengaturan tarif BPJS dengan nilai bawaan jika belum ada di database
function ambil_pengaturan($conn) {
    $p = ['nama_perusahaan'=>'PT Contoh Sejahtera','kes_persen'=>1,'kes_batas'=>12000000,'kes_batas_min'=>0,
          'jht_persen'=>2,'jp_persen'=>1,'jp_batas'=>11086300];
    $r = $conn->query('SELECT kunci, nilai FROM pengaturan');
    while ($row = $r->fetch_assoc()) { $p[$row['kunci']] = $row['nilai']; }
    return $p;
}

// Hitung potongan BPJS bagian karyawan. Dasar upah = gaji pokok + tunjangan (tetap).
function hitung_gaji($gaji_pokok, $tunjangan, $p) {
    $dasar = $gaji_pokok + $tunjangan;
    // Dasar iuran Kesehatan: tidak kurang dari UMK/UMP (bila diisi) dan tidak lebih dari batas maksimal
    $dasar_kes = min(max($dasar, (float)($p['kes_batas_min'] ?? 0)), (float)$p['kes_batas']);
    $kes = round($dasar_kes * (float)$p['kes_persen'] / 100);
    $jht = round($dasar * (float)$p['jht_persen'] / 100);
    $jp  = round(min($dasar, (float)$p['jp_batas']) * (float)$p['jp_persen'] / 100);
    $bpjs = $kes + $jht + $jp;
    $potongan = $bpjs;
    return ['dasar'=>$dasar,'kesehatan'=>$kes,'jht'=>$jht,'jp'=>$jp,'bpjs'=>$bpjs,
            'potongan'=>$potongan,'bersih'=>max(0, $dasar - $potongan)];
}

// Simpan pengambilan gaji (nilai di-snapshot). Return true bila baru tersimpan.
function simpan_gaji($conn, $nip, $periode, $p) {
    $q = $conn->prepare('SELECT gaji_pokok, tunjangan FROM karyawan WHERE nip = ?');
    $q->bind_param('s', $nip);
    $q->execute();
    $k = $q->get_result()->fetch_assoc();
    if (!$k) return false;

    $h = hitung_gaji($k['gaji_pokok'], $k['tunjangan'], $p);
    $waktu = date('Y-m-d H:i:s');
    $stmt = $conn->prepare('INSERT IGNORE INTO penggajian
        (nip, periode, gaji_pokok, tunjangan, bpjs_kesehatan, bpjs_jht, bpjs_jp, total_potongan, gaji_bersih, tanggal_ambil)
        VALUES (?,?,?,?,?,?,?,?,?,?)');
    $stmt->bind_param('ss' . str_repeat('d', 7) . 's', $nip, $periode, $k['gaji_pokok'], $k['tunjangan'],
        $h['kesehatan'], $h['jht'], $h['jp'], $h['potongan'], $h['bersih'], $waktu);
    $stmt->execute();
    return $stmt->affected_rows > 0;
}
