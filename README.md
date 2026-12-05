# Sistem Penggajian Karyawan

Aplikasi web penggajian karyawan berbasis PHP dan MySQL.

## Alamat aplikasi

Saat Apache dan MySQL XAMPP berjalan, buka:

**http://localhost/Gaji_karyawan/**

## Menjalankan aplikasi

1. Letakkan folder proyek `Gaji_karyawan` di `D:\xampp2\htdocs\`.
2. Jalankan **Apache** dan **MySQL** melalui XAMPP.
3. Pastikan pengaturan database pada `koneksi.php` sesuai dengan instalasi lokal. Nilai bawaan memakai host `localhost`, pengguna `root`, tanpa kata sandi, dan database `db_penggajian`.
4. Untuk instalasi baru saja, impor `database.sql` melalui phpMyAdmin. **Perhatian:** skrip ini menghapus lalu membuat ulang database `db_penggajian`; jangan jalankan pada database yang berisi data penting.
5. Buka alamat aplikasi di atas melalui browser.

## Fitur

- Ringkasan dashboard
- Data karyawan dan jabatan
- Penggajian dengan perhitungan potongan BPJS
- Pengaturan BPJS dan cetak slip gaji

Fitur absensi dan potongan berdasarkan absensi sudah dihapus.

Pengambilan gaji hanya tersedia untuk **bulan berjalan**. Bulan sebelumnya hanya dapat dilihat sebagai riwayat, dan bulan mendatang tidak dapat dipilih.

## Bukti aplikasi berjalan

Screenshot dashboard setelah aplikasi dibuka di browser:

![Bukti screenshot dashboard aplikasi](./Dashbord.png)

Screenshot halaman penggajian memperlihatkan periode bulan berjalan, status pengambilan dibuka, dan tombol untuk mengambil gaji:

![Bukti pengambilan gaji hanya pada bulan berjalan](./Pengambilan_gaji.png)

Pada screenshot, periode berjalan adalah **Desember 2026**. Pilihan periode maksimal juga dibatasi ke bulan tersebut.
