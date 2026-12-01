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
        Schema::create('ordenes_reparacion', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            // Código aleatorio OR-XXXXXX como clave primaria.
            $table->string('codigo', 20)->primary();

            // Clave foránea a la tabla citas. UNIQUE porque una cita genera como mucho una orden.
            // ON DELETE CASCADE: si se borra la cita, la orden se borra con ella.
            $table->unsignedBigInteger('cita_id');
            $table->foreign('cita_id')
                  ->references('id')
                  ->on('citas')
                  ->onDelete('cascade');
            $table->unique('cita_id');

            $table->text('descripcion');

            $table->enum('estado', [
                'RECIBIDO',
                'REPARANDO',
                'LISTO',
            ])->default('RECIBIDO');

            $table->timestamps();

            // Índice para la consulta "trabajos pendientes por estado"
            $table->index('estado');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ordenes_reparacion');
    }
};
