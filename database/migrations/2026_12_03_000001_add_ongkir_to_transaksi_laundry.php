<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
ALTER TABLE public.transaksi_laundry
    ADD COLUMN IF NOT EXISTS jarak_km numeric(10,2) NOT NULL DEFAULT 0 CHECK (jarak_km >= 0),
    ADD COLUMN IF NOT EXISTS biaya_ongkir numeric(12,2) NOT NULL DEFAULT 0 CHECK (biaya_ongkir >= 0);
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
ALTER TABLE public.transaksi_laundry
    DROP COLUMN IF EXISTS biaya_ongkir,
    DROP COLUMN IF EXISTS jarak_km;
SQL);
    }
};
