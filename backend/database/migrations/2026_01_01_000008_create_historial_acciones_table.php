<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historial_acciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('usuarios')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('tarea_id')->nullable()->constrained('tareas')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('tarea_destino_id')->nullable()->constrained('tareas')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('tipo_accion', 50);
            $table->text('motivo');
            $table->dateTime('created_at')->useCurrent();
            $table->index(['admin_id', 'created_at']);
            $table->index(['tarea_id', 'created_at']);
        });
        // SQLite no admite ALTER TABLE ... ADD CONSTRAINT: los CHECK solo se crean en MySQL.
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE historial_acciones ADD CONSTRAINT chk_historial_tipo_accion CHECK (tipo_accion IN ('anadir', 'mover', 'baja', 'cancelar_tarea', 'baja_miembro'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('historial_acciones');
    }
};
