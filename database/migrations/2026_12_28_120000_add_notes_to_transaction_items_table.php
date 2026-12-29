<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catatan per item transaksi (tombol "Tambah Catatan" di keranjang).
 * Ditambahkan ke `transaction_items` agar catatan ikut ter-sync + tercetak di struk.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaction_items', function (Blueprint $table) {
            $table->text('notes')->nullable()->after('variant_label');
        });
    }

    public function down(): void
    {
        Schema::table('transaction_items', function (Blueprint $table) {
            $table->dropColumn('notes');
        });
    }
};
