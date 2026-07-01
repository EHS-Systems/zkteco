<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('code', 32)->unique();        // identificador lógico del equipo
            $table->string('name')->nullable();
            $table->string('model')->default('K40');
            $table->string('ip', 45);                    // IP local del equipo en su LAN
            $table->unsignedSmallInteger('port')->default(4370);
            $table->unsignedInteger('comm_password')->nullable(); // CMD key si está configurada
            $table->string('serial_number')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
