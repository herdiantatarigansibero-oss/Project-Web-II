CREATE DATABASE IF NOT EXISTS db_minimarket
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE db_minimarket;

CREATE TABLE IF NOT EXISTS barang (
    id_barang INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kode_barang VARCHAR(50) NOT NULL,
    nama_barang VARCHAR(150) NOT NULL,
    harga INT UNSIGNED NOT NULL,
    stok INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_barang),
    UNIQUE KEY uq_barang_kode (kode_barang),
    CONSTRAINT chk_barang_harga CHECK (harga > 0),
    CONSTRAINT chk_barang_stok CHECK (stok >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS penjualan (
    id_penjualan INT UNSIGNED NOT NULL AUTO_INCREMENT,
    total INT UNSIGNED NOT NULL,
    bayar INT UNSIGNED NOT NULL,
    kembalian INT UNSIGNED NOT NULL,
    tanggal_penjualan TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_penjualan),
    CONSTRAINT chk_penjualan_total CHECK (total >= 0),
    CONSTRAINT chk_penjualan_bayar CHECK (bayar >= 0),
    CONSTRAINT chk_penjualan_kembalian CHECK (kembalian >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS detail_penjualan (
    id_detail INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_penjualan INT UNSIGNED NOT NULL,
    id_barang INT UNSIGNED NOT NULL,
    jumlah INT UNSIGNED NOT NULL,
    harga INT UNSIGNED NOT NULL,
    subtotal INT UNSIGNED NOT NULL,
    PRIMARY KEY (id_detail),
    CONSTRAINT chk_detail_jumlah CHECK (jumlah > 0),
    CONSTRAINT chk_detail_harga CHECK (harga >= 0),
    CONSTRAINT chk_detail_subtotal CHECK (subtotal >= 0),
    CONSTRAINT fk_detail_penjualan
        FOREIGN KEY (id_penjualan) REFERENCES penjualan (id_penjualan)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_detail_barang
        FOREIGN KEY (id_barang) REFERENCES barang (id_barang)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    UNIQUE KEY uq_detail_penjualan_barang (id_penjualan, id_barang)
) ENGINE=InnoDB;