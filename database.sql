-- Database sistem penggajian karyawan — instalasi BARU
-- PERINGATAN: baris DROP di bawah menghapus database lama beserta isinya.
DROP DATABASE IF EXISTS db_penggajian;
CREATE DATABASE db_penggajian CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_penggajian;

CREATE TABLE jabatan (
  id_jabatan    INT           NOT NULL AUTO_INCREMENT,
  nama_jabatan  VARCHAR(100)  NOT NULL,
  gaji_pokok    DECIMAL(15,2) NOT NULL DEFAULT 0,
  tunjangan     DECIMAL(15,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (id_jabatan),
  UNIQUE KEY uq_nama_jabatan (nama_jabatan)
) ENGINE=InnoDB;

CREATE TABLE karyawan (
  nip            VARCHAR(20)   NOT NULL,
  nama_karyawan  VARCHAR(100)  NOT NULL,
  id_jabatan     INT           NULL,
  gaji_pokok     DECIMAL(15,2) NOT NULL DEFAULT 0,
  tunjangan      DECIMAL(15,2) NOT NULL DEFAULT 0,
  created_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (nip),
  CONSTRAINT fk_karyawan_jabatan FOREIGN KEY (id_jabatan)
    REFERENCES jabatan (id_jabatan) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE pengaturan (
  kunci  VARCHAR(50)  NOT NULL,
  nilai  VARCHAR(100) NOT NULL,
  PRIMARY KEY (kunci)
) ENGINE=InnoDB;

CREATE TABLE penggajian (
  id                INT           NOT NULL AUTO_INCREMENT,
  nip               VARCHAR(20)   NOT NULL,
  periode           CHAR(7)       NOT NULL,
  gaji_pokok        DECIMAL(15,2) NOT NULL,
  tunjangan         DECIMAL(15,2) NOT NULL,
  bpjs_kesehatan    DECIMAL(15,2) NOT NULL DEFAULT 0,
  bpjs_jht          DECIMAL(15,2) NOT NULL DEFAULT 0,
  bpjs_jp           DECIMAL(15,2) NOT NULL DEFAULT 0,
  total_potongan    DECIMAL(15,2) NOT NULL DEFAULT 0,
  gaji_bersih       DECIMAL(15,2) NOT NULL,
  tanggal_ambil     DATETIME      NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_nip_periode (nip, periode),
  CONSTRAINT fk_gaji_karyawan FOREIGN KEY (nip)
    REFERENCES karyawan (nip) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

INSERT INTO pengaturan (kunci, nilai) VALUES
('nama_perusahaan', 'PT Contoh Sejahtera'),
('kes_persen', '1'), ('kes_batas', '12000000'), ('kes_batas_min', '0'),
('jht_persen', '2'), ('jp_persen', '1'), ('jp_batas', '11086300');

INSERT INTO jabatan (nama_jabatan, gaji_pokok, tunjangan) VALUES
('Staf Administrasi', 5000000,  750000),
('Staf Keuangan',     5500000,  900000),
('Supervisor',        6500000, 1200000),
('Manajer',           8200000, 2000000);

INSERT INTO karyawan (nip, nama_karyawan, gaji_pokok, tunjangan) VALUES
('198501012010011001', 'Budi Santoso',   7500000, 1500000),
('199003152015022002', 'Siti Aminah',    6500000, 1200000),
('199207202018031003', 'Rizky Pratama',  5500000,  900000),
('199511102020042004', 'Dewi Lestari',   5000000,  750000),
('198812052012051005', 'Ahmad Fauzi',    8200000, 2000000);
