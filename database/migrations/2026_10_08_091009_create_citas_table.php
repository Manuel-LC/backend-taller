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
        Schema::create('citas', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            // id autoincremental
            $table->id();

            // usuario_id y vehiculo_id son nullable y ON DELETE SET NULL porque si se
            // borra el usuario o el vehículo, la cita se cancela, no se elimina.
            $table->char('dni_usuario', 9)->nullable();
            $table->foreign('dni_usuario')
                  ->references('dni')
                  ->on('usuarios')
                  ->onDelete('set null');

            $table->string('matricula_vehiculo', 7)->nullable();
            $table->foreign('matricula_vehiculo')
                  ->references('matricula')
                  ->on('vehiculos')
                  ->onDelete('set null');

            // servicio_id no es nullable y ON DELETE RESTRICT porque no se puede borrar un
            // servicio que ya tiene citas.
            $table->unsignedBigInteger('servicio_id');
            $table->foreign('servicio_id')
                  ->references('id')
                  ->on('servicios')
                  ->onDelete('restrict');

            // mecanico_id es nullable y ON DELETE SET NULL porque una cita PENDIENTE no tiene
            // mecánico asignado todavía. Se asigna al confirmar.
            $table->char('nif_mecanico', 9)->nullable();
            $table->foreign('nif_mecanico')
                  ->references('nif')
                  ->on('mecanicos')
                  ->onDelete('set null');

            $table->dateTime('fecha_hora');

            $table->enum('estado', [
                'PENDIENTE',
                'CONFIRMADA',
                'EN_CURSO',
                'COMPLETADA',
                'CANCELADA',
            ])->default('PENDIENTE');

            $table->text('comentario')->nullable();

            $table->timestamps();

            // Índice compuesto. La fecha y hora, y el estado de la cita son consultas habituales
            $table->index(['fecha_hora', 'estado']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('citas');
    }
};
