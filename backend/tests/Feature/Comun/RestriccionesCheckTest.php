<?php

namespace Tests\Feature\Comun;

use App\Models\Tarea;
use App\Models\Usuario;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Las restricciones CHECK de las migraciones solo existen en MySQL. En SQLite se salta; en el
 * trabajo Backend (MySQL) del CI no puede saltarse (--fail-on-skipped).
 */
class RestriccionesCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_mysql_rechaza_una_tarea_que_termina_antes_de_empezar(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Las restricciones CHECK solo existen en MySQL.');
        }

        $tarea = Tarea::factory()->create();

        $this->expectException(QueryException::class);
        /* El nombre de la restricción: así no vale cualquier otro error de la consulta. */
        $this->expectExceptionMessage('chk_tareas_fechas');

        /* Sin pasar por el modelo: la consulta llega tal cual a MySQL. */
        DB::table('tareas')->where('id', $tarea->id)->update(['fin' => $tarea->inicio->copy()->subHour()]);
    }

    public function test_mysql_rechaza_un_tipo_de_accion_desconocido_en_el_historial(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Las restricciones CHECK solo existen en MySQL.');
        }

        $entrada = [
            'admin_id' => Usuario::factory()->administrador()->create()->id,
            'motivo' => 'Vuelve a la cuadrilla.',
        ];

        DB::table('historial_acciones')->insert([...$entrada, 'tipo_accion' => 'reactivar_miembro']);
        $this->assertDatabaseHas('historial_acciones', ['tipo_accion' => 'reactivar_miembro']);

        /* Después del primer insert: si fallara ese, la prueba no debe darlo por bueno. */
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('chk_historial_tipo_accion');

        DB::table('historial_acciones')->insert([...$entrada, 'tipo_accion' => 'desconocido']);
    }
}
