<?php
require 'koneksi.php';
$judul = 'Jabatan';
$error = '';
$edit = ['id_jabatan' => '', 'nama_jabatan' => '', 'gaji_pokok' => '', 'tunjangan' => '0'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'hapus' && !empty($_POST['id_jabatan'])) {
        $id = (int)$_POST['id_jabatan'];
        $stmt = $conn->prepare('DELETE FROM jabatan WHERE id_jabatan = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        set_pesan('sukses', 'Jabatan dihapus. Karyawan yang memakainya menjadi tanpa jabatan.');
        header('Location: jabatan.php'); exit;
    }

    if ($aksi === 'simpan') {
        $edit = [
            'id_jabatan'   => trim($_POST['id_jabatan'] ?? ''),
            'nama_jabatan' => trim($_POST['nama_jabatan'] ?? ''),
            'gaji_pokok'   => trim($_POST['gaji_pokok'] ?? ''),
            'tunjangan'    => trim($_POST['tunjangan'] ?? '0'),
        ];
        if ($edit['nama_jabatan'] === '' || $edit['gaji_pokok'] === '') {
            $error = 'Nama jabatan dan gaji pokok wajib diisi.';
        } elseif (!is_numeric($edit['gaji_pokok']) || $edit['gaji_pokok'] < 0 ||
                  !is_numeric($edit['tunjangan']) || $edit['tunjangan'] < 0) {
            $error = 'Gaji pokok dan tunjangan harus berupa angka, tidak boleh negatif.';
        } else {
            try {
                if ($edit['id_jabatan'] !== '') {
                    $id = (int)$edit['id_jabatan'];
                    $stmt = $conn->prepare('UPDATE jabatan SET nama_jabatan = ?, gaji_pokok = ?, tunjangan = ? WHERE id_jabatan = ?');
                    $stmt->bind_param('sddi', $edit['nama_jabatan'], $edit['gaji_pokok'], $edit['tunjangan'], $id);
                    $pesan = 'Jabatan ' . $edit['nama_jabatan'] . ' berhasil diperbarui.';
                } else {
                    $stmt = $conn->prepare('INSERT INTO jabatan (nama_jabatan, gaji_pokok, tunjangan) VALUES (?, ?, ?)');
                    $stmt->bind_param('sdd', $edit['nama_jabatan'], $edit['gaji_pokok'], $edit['tunjangan']);
                    $pesan = 'Jabatan ' . $edit['nama_jabatan'] . ' berhasil dibuat.';
                }
                $stmt->execute();
                set_pesan('sukses', $pesan);
                header('Location: jabatan.php'); exit;
            } catch (mysqli_sql_exception $ex) {
                $error = ((int)$ex->getCode() === 1062)
                    ? 'Nama jabatan "' . $edit['nama_jabatan'] . '" sudah ada. Gunakan nama lain.'
                    : 'Jabatan gagal disimpan. Coba lagi.';
            }
        }
    }
} elseif (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $conn->prepare('SELECT * FROM jabatan WHERE id_jabatan = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if ($row) $edit = $row;
}

$daftar = $conn->query('SELECT j.*, COUNT(k.nip) AS jumlah
                        FROM jabatan j LEFT JOIN karyawan k ON k.id_jabatan = j.id_jabatan
                        GROUP BY j.id_jabatan ORDER BY j.nama_jabatan')->fetch_all(MYSQLI_ASSOC);
$mode_ubah = ($edit['id_jabatan'] !== '');

require 'header.php';
?>
<h1>Jabatan</h1>
<p class="sub">Buat daftar jabatan beserta gaji pokok dan tunjangan standarnya. Saat menambah karyawan, pilih jabatan dan nominalnya terisi otomatis.</p>

<?php if ($error): ?><div class="pesan gagal"><?= e($error) ?></div><?php endif; ?>

<div class="dua-kolom">
  <section class="kotak tabel-wrap">
    <?php if (!$daftar): ?>
      <p class="kosong">Belum ada jabatan. Isi form di samping untuk membuat jabatan pertama.</p>
    <?php else: ?>
    <table>
      <thead>
        <tr><th>Jabatan</th><th class="kanan">Gaji pokok</th><th class="kanan">Tunjangan</th><th class="kanan">Karyawan</th><th></th></tr>
      </thead>
      <tbody>
      <?php foreach ($daftar as $j): ?>
        <tr>
          <td><?= e($j['nama_jabatan']) ?></td>
          <td class="kanan"><?= rupiah($j['gaji_pokok']) ?></td>
          <td class="kanan"><?= rupiah($j['tunjangan']) ?></td>
          <td class="kanan"><?= (int)$j['jumlah'] ?></td>
          <td class="kanan">
            <a href="jabatan.php?edit=<?= (int)$j['id_jabatan'] ?>" class="link">Ubah</a>
            <form method="post" class="inline"
                  onsubmit="return confirm('Hapus jabatan <?= e(addslashes($j['nama_jabatan'])) ?>? <?= (int)$j['jumlah'] ?> karyawan akan menjadi tanpa jabatan.')">
              <input type="hidden" name="aksi" value="hapus">
              <input type="hidden" name="id_jabatan" value="<?= (int)$j['id_jabatan'] ?>">
              <button type="submit" class="link bahaya">Hapus</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </section>

  <form method="post" class="form kotak">
    <h2><?= $mode_ubah ? 'Ubah jabatan' : 'Buat jabatan baru' ?></h2>
    <input type="hidden" name="aksi" value="simpan">
    <input type="hidden" name="id_jabatan" value="<?= e($edit['id_jabatan']) ?>">
    <label>Nama jabatan
      <input type="text" name="nama_jabatan" maxlength="100" value="<?= e($edit['nama_jabatan']) ?>" required>
    </label>
    <label>Gaji pokok standar (Rp)
      <input type="number" name="gaji_pokok" min="0" step="1000" value="<?= e($edit['gaji_pokok'] !== '' ? $edit['gaji_pokok'] + 0 : '') ?>" required>
    </label>
    <label>Tunjangan standar (Rp)
      <input type="number" name="tunjangan" min="0" step="1000" value="<?= e($edit['tunjangan'] !== '' ? $edit['tunjangan'] + 0 : 0) ?>">
    </label>
    <div class="aksi">
      <button type="submit" class="tombol"><?= $mode_ubah ? 'Simpan perubahan' : 'Simpan jabatan' ?></button>
      <?php if ($mode_ubah): ?><a href="jabatan.php" class="tombol-pelan">Batal</a><?php endif; ?>
    </div>
    <p class="catatan">Mengubah nominal jabatan tidak mengubah gaji karyawan yang sudah ada. Nominal hanya dipakai sebagai isian awal.</p>
  </form>
</div>
<?php require 'footer.php'; ?>
