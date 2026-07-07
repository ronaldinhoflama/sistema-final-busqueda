<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('correspondencia', function (Blueprint $table) {
            $table->increments('id_correspondencia');
            $table->date('fecha');
            $table->time('hora');
            $table->string('codigo', 50)->unique();
            
            // Columna agregada del bloque 1
            $table->string('estado', 20)->default('recibido'); 

            $table->text('detalle');
            $table->text('providencia')->nullable();
            $table->string('ruta_destino', 150)->nullable();

            $table->integer('id_usuario_recibido')->nullable();
            $table->string('recibido_por', 150)->nullable();
            
            // Columnas agregadas del bloque 1
            $table->integer('id_usuario_asignado')->nullable();
            $table->timestampTz('fecha_asignacion')->nullable();
            $table->timestampTz('fecha_finalizado')->nullable();

            $table->text('documento_img')->nullable();
            $table->string('documento_nombre', 255)->nullable();
            $table->string('documento_mime', 100)->nullable();

            $table->integer('horas')->nullable();

            $table->integer('id_tipo')->nullable();
            $table->integer('id_archivador')->nullable();
            $table->integer('id_usuario')->nullable();
            $table->integer('id_departamento')->nullable();
            $table->integer('id_facultad')->nullable();
            $table->integer('id_programa')->nullable();

            // Índices unificados
            $table->index('id_facultad', 'idx_correspondencia_facultad');
            $table->index('id_programa', 'idx_correspondencia_programa');
            $table->index('id_departamento', 'idx_correspondencia_departamento');
            $table->index('id_tipo', 'idx_correspondencia_tipo');
            $table->index('id_archivador', 'idx_correspondencia_archivador');
            $table->index('id_usuario_recibido', 'idx_correspondencia_usuario_recibido');
            $table->index('id_usuario_asignado', 'idx_correspondencia_usuario_asignado');
            $table->index('estado', 'idx_correspondencia_estado');

            // Timestamps agregados del bloque 1
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();
        });

        // Restricción de procedencia
        DB::statement('
            ALTER TABLE correspondencia
            ADD CONSTRAINT ck_correspondencia_procedencia_obligatoria
            CHECK (
                id_departamento IS NOT NULL
                OR id_facultad IS NOT NULL
                OR id_programa IS NOT NULL
            )
        ');

        // Restricción de estados válidos
        DB::statement("
            ALTER TABLE correspondencia
            ADD CONSTRAINT ck_correspondencia_estado_valido
            CHECK (estado IN ('recibido', 'en_progreso', 'finalizado'))
        ");
        
        // Nota: Quitamos el UPDATE del bloque 1 porque al ser una tabla nueva, no habrá registros viejos que actualizar.
    }

    public function down(): void
    {
        Schema::dropIfExists('correspondencia');
    }
};