<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();
            // Resuelto si existe enrollment; null si el marcaje aún no está mapeado.
            $table->foreignId('employee_id')->nullable()->constrained()->nullOnDelete();

            $table->string('biometric_id', 32);          // "id" de usuario en el equipo
            $table->dateTime('punched_at');              // timestamp del marcaje
            $table->unsignedTinyInteger('verify_state')->nullable(); // 1=huella, 4=tarjeta...
            $table->unsignedSmallInteger('punch_type')->nullable();  // 0=in,1=out... 255=undef
            $table->timestamps();

            // Idempotencia: re-leer el equipo no crea duplicados.
            $table->unique(['device_id', 'biometric_id', 'punched_at'], 'att_unique_punch');

            $table->index(['employee_id', 'punched_at']);
            $table->index('punched_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_logs');
    }
};
