<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Mapea el "id de usuario" que vive DENTRO de cada checador (biometric_id)
     * con el empleado real. Es por equipo porque el mismo id (ej. "1") puede
     * pertenecer a personas distintas en sucursales distintas.
     */
    public function up(): void
    {
        Schema::create('biometric_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('biometric_id', 32); // el "id" que devuelve el equipo
            $table->timestamps();

            $table->unique(['device_id', 'biometric_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('biometric_enrollments');
    }
};
