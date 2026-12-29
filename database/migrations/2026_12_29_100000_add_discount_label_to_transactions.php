<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['transactions', 'transaction_items'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('discount_label', 80)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['transactions', 'transaction_items'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn('discount_label');
            });
        }
    }
};
