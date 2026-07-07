<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auditorias', function (Blueprint $table) {
            $table->increments('id_auditoria');
            $table->integer('id_usuario')->nullable();
            $table->string('usuario_nombre', 150)->nullable();
            $table->string('accion', 50);
            $table->string('modelo', 100)->nullable();
            $table->integer('modelo_id')->nullable();
            $table->jsonb('valores_anteriores')->nullable();
            $table->jsonb('valores_nuevos')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index('id_usuario', 'idx_auditorias_usuario');
            $table->index('accion', 'idx_auditorias_accion');
            $table->index(['modelo', 'modelo_id'], 'idx_auditorias_modelo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditorias');
    }
};