<?php

namespace Tests\Feature\Tareas;

use App\Enums\TipoAccion;
use App\Models\Categoria;
use App\Models\HistorialAccion;
use App\Models\Inscripcion;
use App\Models\Tarea;
use App\Models\Usuario;
use App\Services\Historial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * DELETE /api/admin/tareas/{tarea} (eliminarTarea): estados, participantes, eliminación lógica y
 * acceso.
 */
class EliminarTareaTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $administrador;

    protected function setUp(): void
    {
        parent::setUp();

        /* Sin un Origin de SANCTUM_STATEFUL_DOMAINS, Sanctum no abre la sesión. */
        $this->withHeader('Origin', 'http://localhost:4200');

        $this->administrador = Usuario::factory()->administrador()->create();
    }

    #[DataProvider('estadosEliminables')]
    public function test_elimina_de_forma_logica(string $estado): void
    {
        $tarea = Tarea::factory()->create(['estado' => $estado]);

        $this->eliminar($tarea)->assertNoContent();

        $this->assertSoftDeleted($tarea);
        $this->assertSame($estado, $tarea->fresh()->estado->value);
        $this->assertDatabaseCount('historial_acciones', 0);
    }

    /** @return array<string, array{string}> */
    public static function estadosEliminables(): array
    {
        return ['borrador' => ['borrador'], 'cancelada' => ['cancelada']];
    }

    public function test_una_publicada_no_se_elimina(): void
    {
        $tarea = Tarea::factory()->create(['estado' => 'publicada']);
        /* Con participantes, el código sigue siendo el de publicada. */
        Inscripcion::factory()->create(['tarea_id' => $tarea->id]);

        $this->eliminar($tarea)->assertUnprocessable()->assertExactJson([
            'message' => 'Una tarea publicada no se puede eliminar. Cancélala antes.',
            'codigo' => 'tarea_publicada',
        ]);

        $this->assertNotSoftDeleted($tarea);
    }

    #[DataProvider('inscripcionesActivas')]
    public function test_un_borrador_con_participantes_no_se_elimina(string $estado): void
    {
        $tarea = Tarea::factory()->create();
        $inscripcion = Inscripcion::factory()->state(['tarea_id' => $tarea->id]);
        $estado === 'en_espera' ? $inscripcion->enEspera()->create() : $inscripcion->create();

        $this->eliminar($tarea)->assertUnprocessable()->assertExactJson([
            'message' => 'El borrador tiene participantes, así que no se puede eliminar. Cancélalo antes.',
            'codigo' => 'tarea_con_participantes',
        ]);

        $this->assertNotSoftDeleted($tarea);
        $this->assertSame($estado, Inscripcion::sole()->estado->value);
    }

    /** @return array<string, array{string}> */
    public static function inscripcionesActivas(): array
    {
        return ['confirmada' => ['confirmada'], 'en espera' => ['en_espera']];
    }

    /** Las inscripciones activas de otra tarea no cuentan. */
    public function test_un_borrador_con_inscripciones_solo_canceladas_se_elimina(): void
    {
        $tarea = Tarea::factory()->create();
        Inscripcion::factory()->cancelada()->create(['tarea_id' => $tarea->id]);
        Inscripcion::factory()->create();

        $this->eliminar($tarea)->assertNoContent();

        $this->assertSoftDeleted($tarea);
    }

    public function test_conserva_las_inscripciones_las_categorias_y_el_historial(): void
    {
        $tarea = Tarea::factory()->create(['estado' => 'cancelada']);
        $tarea->categoriasPermitidas()->attach(Categoria::factory()->create());
        $inscripcion = Inscripcion::factory()->cancelada()->create(['tarea_id' => $tarea->id]);
        app(Historial::class)->registrar($this->administrador, TipoAccion::CancelarTarea, 'Lluvia', [$inscripcion->usuario], $tarea);

        $this->eliminar($tarea)->assertNoContent();

        $this->assertDatabaseHas('inscripciones', ['id' => $inscripcion->id, 'tarea_id' => $tarea->id]);
        $this->assertDatabaseHas('categoria_tarea', ['tarea_id' => $tarea->id]);
        $this->assertTrue(HistorialAccion::sole()->tareaOrigen->is($tarea));
    }

    public function test_una_tarea_eliminada_no_aparece_en_el_listado(): void
    {
        $tarea = Tarea::factory()->create();
        $this->actingAs($this->administrador)->getJson('/api/admin/tareas')->assertJsonCount(1, 'data');

        $this->eliminar($tarea)->assertNoContent();

        $this->getJson('/api/admin/tareas')->assertOk()->assertJsonCount(0, 'data');
    }

    #[DataProvider('rutasDeUnaTarea')]
    public function test_una_tarea_eliminada_responde_404_en_todas_las_rutas(string $metodo, string $ruta): void
    {
        $tarea = Tarea::factory()->create();
        $this->eliminar($tarea)->assertNoContent();

        $this->json($metodo, "/api/admin/tareas/{$tarea->id}{$ruta}")
            ->assertNotFound()
            ->assertExactJson(['message' => 'No se ha encontrado el recurso.']);
    }

    /** @return array<string, array{string, string}> */
    public static function rutasDeUnaTarea(): array
    {
        return [
            'ver' => ['GET', ''],
            'modificar' => ['PATCH', ''],
            'eliminar otra vez' => ['DELETE', ''],
            'publicar' => ['POST', '/publicar'],
            'cancelar' => ['POST', '/cancelar'],
        ];
    }

    public function test_un_id_que_no_existe_responde_404(): void
    {
        $this->actingAs($this->administrador)->deleteJson('/api/admin/tareas/9999')->assertNotFound();
    }

    public function test_un_miembro_recibe_403(): void
    {
        $tarea = Tarea::factory()->create();

        $this->actingAs(Usuario::factory()->create())->deleteJson("/api/admin/tareas/{$tarea->id}")->assertForbidden();

        $this->assertNotSoftDeleted($tarea);
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->deleteJson('/api/admin/tareas/'.Tarea::factory()->create()->id)->assertUnauthorized();
    }

    private function eliminar(Tarea $tarea): TestResponse
    {
        return $this->actingAs($this->administrador)->deleteJson("/api/admin/tareas/{$tarea->id}");
    }
}
