<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('receipt_settings', function (Blueprint $table) {
            $table->id();
            $table->string('logo_path', 255)->nullable();
            $table->text('header_text')->nullable();
            $table->text('footer_text')->nullable();
            $table->string('watermark_text', 120)->nullable();
            $table->boolean('show_tax')->default(false);
            $table->boolean('show_payment_method')->default(true);
            $table->boolean('show_notes')->default(true);
            $table->boolean('sequential_numbering')->default(true);
            $table->string('paper_size', 16)->default('58mm');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('receipt_settings');
    }
};
