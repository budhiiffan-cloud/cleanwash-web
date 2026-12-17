<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS petugas (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nama text NOT NULL,
    username text NOT NULL UNIQUE,
    password text NOT NULL,
    peran text NOT NULL CHECK (peran IN ('PENERIMAAN', 'PRODUKSI', 'KURIR', 'ADMIN')),
    aktif boolean NOT NULL DEFAULT true,
    remember_token varchar(100) NULL,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS pelanggan (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    kode_uuid uuid NOT NULL DEFAULT gen_random_uuid() UNIQUE,
    nama text NOT NULL,
    telepon text NOT NULL,
    alamat text NOT NULL,
    kredit_diizinkan boolean NOT NULL DEFAULT false,
    batas_kredit numeric(12,2) NOT NULL DEFAULT 0,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS layanan (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nama text NOT NULL,
    basis_harga text NOT NULL CHECK (basis_harga IN ('KG', 'ITEM')),
    kecepatan text NOT NULL CHECK (kecepatan IN ('REGULER', 'EXPRESS')),
    tahapan jsonb NOT NULL DEFAULT '["DITERIMA","DICUCI","DIKERINGKAN","DISETRIKA","SELESAI"]'::jsonb,
    aktif boolean NOT NULL DEFAULT true,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS tarif_layanan (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_layanan bigint NOT NULL REFERENCES layanan(id) ON DELETE CASCADE,
    berlaku_mulai timestamptz NOT NULL DEFAULT now(),
    berlaku_sampai timestamptz NULL,
    harga_satuan numeric(12,2) NOT NULL CHECK (harga_satuan > 0),
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS tarif_layanan_id_layanan_idx ON tarif_layanan (id_layanan);

CREATE TABLE IF NOT EXISTS voucher (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nomor_voucher text NOT NULL UNIQUE,
    nilai numeric(12,2) NOT NULL CHECK (nilai > 0),
    berlaku_mulai timestamptz NOT NULL,
    berlaku_sampai timestamptz NOT NULL,
    status text NOT NULL DEFAULT 'AKTIF' CHECK (status IN ('AKTIF', 'DIGUNAKAN')),
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS transaksi_laundry (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nomor_nota text NOT NULL UNIQUE,
    id_pelanggan bigint NOT NULL REFERENCES pelanggan(id) ON DELETE RESTRICT,
    id_petugas_terima bigint NULL REFERENCES petugas(id) ON DELETE SET NULL,
    cara_penerimaan text NOT NULL DEFAULT 'LANGSUNG' CHECK (cara_penerimaan IN ('LANGSUNG', 'ANTAR_JEMPUT')),
    tanggal_terima timestamptz NOT NULL DEFAULT now(),
    status_transaksi text NOT NULL DEFAULT 'AKTIF' CHECK (status_transaksi IN ('AKTIF', 'SELESAI', 'DIBATALKAN')),
    subtotal numeric(12,2) NOT NULL DEFAULT 0,
    potongan numeric(12,2) NOT NULL DEFAULT 0,
    total_tagihan numeric(12,2) NOT NULL DEFAULT 0,
    status_pembayaran text NOT NULL DEFAULT 'BELUM_BAYAR' CHECK (status_pembayaran IN ('BELUM_BAYAR', 'SEBAGIAN', 'LUNAS')),
    diserahkan_pada timestamptz NULL,
    diambil_dengan_kredit boolean NOT NULL DEFAULT false,
    catatan_pembatalan text NULL,
    biaya_pembatalan numeric(12,2) NULL,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS transaksi_laundry_id_pelanggan_idx ON transaksi_laundry (id_pelanggan);
CREATE INDEX IF NOT EXISTS transaksi_laundry_id_petugas_terima_idx ON transaksi_laundry (id_petugas_terima);

CREATE TABLE IF NOT EXISTS detail_pakaian (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_transaksi bigint NOT NULL REFERENCES transaksi_laundry(id) ON DELETE CASCADE,
    id_layanan bigint NOT NULL REFERENCES layanan(id) ON DELETE RESTRICT,
    jenis_pakaian text NOT NULL,
    catatan text NULL,
    berat_awal numeric(10,2) NULL,
    berat_final numeric(10,2) NULL,
    alasan_timbang_ulang text NULL,
    jumlah integer NULL,
    satuan_snapshot text NOT NULL CHECK (satuan_snapshot IN ('KG', 'ITEM')),
    tarif_snapshot numeric(12,2) NOT NULL,
    biaya_tambahan_perubahan numeric(12,2) NOT NULL DEFAULT 0,
    subtotal numeric(12,2) NOT NULL,
    status_proses text NOT NULL DEFAULT 'DITERIMA' CHECK (status_proses IN ('DITERIMA', 'DICUCI', 'DIKERINGKAN', 'DISETRIKA', 'SELESAI', 'HILANG')),
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS detail_pakaian_id_transaksi_idx ON detail_pakaian (id_transaksi);
CREATE INDEX IF NOT EXISTS detail_pakaian_id_layanan_idx ON detail_pakaian (id_layanan);

CREATE TABLE IF NOT EXISTS riwayat_proses (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_detail bigint NOT NULL REFERENCES detail_pakaian(id) ON DELETE CASCADE,
    waktu timestamptz NOT NULL DEFAULT now(),
    id_petugas bigint NULL REFERENCES petugas(id) ON DELETE SET NULL,
    status_lama text NULL,
    status_baru text NOT NULL,
    catatan_perubahan text NULL,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS riwayat_proses_id_detail_idx ON riwayat_proses (id_detail);
CREATE INDEX IF NOT EXISTS riwayat_proses_id_petugas_idx ON riwayat_proses (id_petugas);

CREATE TABLE IF NOT EXISTS pembayaran (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_transaksi bigint NOT NULL REFERENCES transaksi_laundry(id) ON DELETE CASCADE,
    id_petugas bigint NULL REFERENCES petugas(id) ON DELETE SET NULL,
    tanggal timestamptz NOT NULL DEFAULT now(),
    jenis text NOT NULL CHECK (jenis IN ('DP', 'PELUNASAN', 'PENGEMBALIAN')),
    metode text NOT NULL DEFAULT 'TUNAI',
    nominal numeric(12,2) NOT NULL CHECK (nominal > 0),
    keterangan text NULL,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS pembayaran_id_transaksi_idx ON pembayaran (id_transaksi);
CREATE INDEX IF NOT EXISTS pembayaran_id_petugas_idx ON pembayaran (id_petugas);

CREATE TABLE IF NOT EXISTS penggunaan_voucher (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_transaksi bigint NOT NULL UNIQUE REFERENCES transaksi_laundry(id) ON DELETE CASCADE,
    nomor_voucher text NOT NULL UNIQUE REFERENCES voucher(nomor_voucher) ON DELETE RESTRICT,
    digunakan_pada timestamptz NOT NULL DEFAULT now(),
    potongan_diterapkan numeric(12,2) NOT NULL,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS laporan_insiden (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_detail bigint NOT NULL REFERENCES detail_pakaian(id) ON DELETE CASCADE,
    id_petugas bigint NULL REFERENCES petugas(id) ON DELETE SET NULL,
    jenis text NOT NULL CHECK (jenis IN ('RUSAK', 'HILANG')),
    keterangan text NOT NULL,
    usulan_nominal numeric(12,2) NOT NULL DEFAULT 0,
    tanggal timestamptz NOT NULL DEFAULT now(),
    status text NOT NULL DEFAULT 'DIAJUKAN' CHECK (status IN ('DIAJUKAN', 'DISETUJUI', 'DITOLAK')),
    id_penyetuju bigint NULL REFERENCES petugas(id) ON DELETE SET NULL,
    waktu_persetujuan timestamptz NULL,
    catatan_admin text NULL,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS laporan_insiden_id_detail_idx ON laporan_insiden (id_detail);
CREATE INDEX IF NOT EXISTS laporan_insiden_id_petugas_idx ON laporan_insiden (id_petugas);
CREATE INDEX IF NOT EXISTS laporan_insiden_id_penyetuju_idx ON laporan_insiden (id_penyetuju);

CREATE TABLE IF NOT EXISTS kompensasi (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_laporan bigint NOT NULL UNIQUE REFERENCES laporan_insiden(id) ON DELETE CASCADE,
    nominal numeric(12,2) NOT NULL CHECK (nominal >= 0),
    jenis_pakaian text NOT NULL,
    kebijakan_snapshot text NOT NULL,
    penyelesaian text NOT NULL CHECK (penyelesaian IN ('POTONG_TAGIHAN', 'TUNAI')),
    tanggal_selesai timestamptz NULL DEFAULT now(),
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS pengantaran (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_kurir bigint NOT NULL REFERENCES petugas(id) ON DELETE RESTRICT,
    jadwal timestamptz NOT NULL,
    status text NOT NULL DEFAULT 'MENUNGGU' CHECK (status IN ('MENUNGGU', 'DIAMBIL', 'DALAM_PERJALANAN', 'DITERIMA', 'GAGAL', 'SELESAI_SEBAGIAN')),
    catatan text NULL,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS pengantaran_id_kurir_idx ON pengantaran (id_kurir);

CREATE TABLE IF NOT EXISTS detail_pengantaran (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_pengantaran bigint NOT NULL REFERENCES pengantaran(id) ON DELETE CASCADE,
    id_transaksi bigint NOT NULL REFERENCES transaksi_laundry(id) ON DELETE CASCADE,
    alamat_snapshot text NOT NULL,
    status_item text NOT NULL DEFAULT 'MENUNGGU' CHECK (status_item IN ('MENUNGGU', 'DIAMBIL', 'DALAM_PERJALANAN', 'DITERIMA', 'GAGAL')),
    alasan_gagal text NULL,
    diterima_pada timestamptz NULL,
    id_upaya_sebelumnya bigint NULL REFERENCES detail_pengantaran(id) ON DELETE SET NULL,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS detail_pengantaran_id_pengantaran_idx ON detail_pengantaran (id_pengantaran);
CREATE INDEX IF NOT EXISTS detail_pengantaran_id_transaksi_idx ON detail_pengantaran (id_transaksi);
CREATE INDEX IF NOT EXISTS detail_pengantaran_id_upaya_sebelumnya_idx ON detail_pengantaran (id_upaya_sebelumnya);
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
DROP TABLE IF EXISTS detail_pengantaran CASCADE;
DROP TABLE IF EXISTS pengantaran CASCADE;
DROP TABLE IF EXISTS kompensasi CASCADE;
DROP TABLE IF EXISTS laporan_insiden CASCADE;
DROP TABLE IF EXISTS penggunaan_voucher CASCADE;
DROP TABLE IF EXISTS pembayaran CASCADE;
DROP TABLE IF EXISTS riwayat_proses CASCADE;
DROP TABLE IF EXISTS detail_pakaian CASCADE;
DROP TABLE IF EXISTS transaksi_laundry CASCADE;
DROP TABLE IF EXISTS voucher CASCADE;
DROP TABLE IF EXISTS tarif_layanan CASCADE;
DROP TABLE IF EXISTS layanan CASCADE;
DROP TABLE IF EXISTS pelanggan CASCADE;
DROP TABLE IF EXISTS petugas CASCADE;
SQL);
    }
};
