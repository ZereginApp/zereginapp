<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Añade reactivar_miembro a los tipos de acción que admite la restricción CHECK del historial
 * (RF02.10). MySQL no permite modificar una restricción CHECK, así que se borra y se vuelve a
 * crear con el mismo nombre.
 */
return new class extends Migration
{
    public function up(): void
    {
        /* SQLite no admite ALTER TABLE ... ADD CONSTRAINT: los CHECK solo existen en MySQL. */
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        DB::statement('ALTER TABLE historial_acciones DROP CHECK chk_historial_tipo_accion');
        DB::statement("ALTER TABLE historial_acciones ADD CONSTRAINT chk_historial_tipo_accion CHECK (tipo_accion IN ('anadir', 'mover', 'baja', 'cancelar_tarea', 'baja_miembro', 'reactivar_miembro'))");
    }

    /**
     * Vuelve a los cinco tipos originales. Si ya hay entradas reactivar_miembro, MySQL rechaza la
     * restricción y la migración falla: es lo correcto, porque esas filas la incumplirían. Habría
     * que decidir antes qué hacer con ellas; el historial no se modifica nunca.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        if (DB::table('historial_acciones')->where('tipo_accion', 'reactivar_miembro')->exists()) {
            throw new RuntimeException('Hay entradas reactivar_miembro en el historial y la restricción anterior no las admite.');
        }

        DB::statement('ALTER TABLE historial_acciones DROP CHECK chk_historial_tipo_accion');
        DB::statement("ALTER TABLE historial_acciones ADD CONSTRAINT chk_historial_tipo_accion CHECK (tipo_accion IN ('anadir', 'mover', 'baja', 'cancelar_tarea', 'baja_miembro'))");
    }
};
