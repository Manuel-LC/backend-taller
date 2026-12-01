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
        Schema::create('vehiculos', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            // Matrícula como PK
            $table->string('matricula', 7)->primary();

            // Clave foránea a USUARIOS.dni.
            // ON DELETE CASCADE para que al borrar un usuario se borren también sus vehículos.
            $table->char('usuario_dni', 9);
            $table->foreign('usuario_dni')
                  ->references('dni')
                  ->on('usuarios')
                  ->onDelete('cascade');

            $table->string('marca_modelo', 50);
            $table->unsignedSmallInteger('anio_matriculacion')->nullable();
            $table->enum('tipo_combustible', [
                'GASOLINA',
                'DIESEL',
                'HIBRIDO',
                'ELECTRICO',
                'OTRO',
            ])->nullable();
            $table->unsignedInteger('kilometraje')->default(0);
            $table->date('fecha_proxima_revision')->nullable();
            $table->text('observaciones')->nullable();

            $table->timestamps();

            // Índice para facilitar la consulta de los vehículos de un usuario
            $table->index('usuario_dni');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehiculos');
    }
};
