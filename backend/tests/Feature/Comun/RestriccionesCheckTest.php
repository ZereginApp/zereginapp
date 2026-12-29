<?php

namespace Tests\Feature\Comun;

use App\Models\Tarea;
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
}
