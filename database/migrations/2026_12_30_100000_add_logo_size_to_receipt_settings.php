<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('receipt_settings', function (Blueprint $table) {
            // Lebar logo dalam persen lebar kertas, supaya sama proporsinya di 58mm dan 80mm.
            $table->unsignedTinyInteger('logo_size')->default(40)->after('logo_path');
        });
    }

    public function down(): void
    {
        Schema::table('receipt_settings', function (Blueprint $table) {
            $table->dropColumn('logo_size');
        });
    }
};
