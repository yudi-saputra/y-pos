<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('device_id');
            $table->string('device_type', 20);
            $table->string('device_model', 80)->nullable();
            $table->string('os', 40);
            $table->string('browser', 40);
            $table->boolean('is_app')->default(false);
            $table->string('screen', 20)->nullable();
            $table->string('ip', 45)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('accuracy')->nullable();
            $table->timestamp('located_at')->nullable();
            $table->timestamp('last_seen_at')->index();
            $table->timestamps();
            $table->unique(['user_id', 'device_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_sessions');
    }
};
