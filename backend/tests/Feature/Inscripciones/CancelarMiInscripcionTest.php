<?php

namespace Tests\Feature\Inscripciones;

use App\Models\Inscripcion;
use App\Models\Tarea;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/**
 * DELETE /api/tareas/{tarea}/inscripcion (cancelarMiInscripcion): cancelación, plazo, promoción,
 * visibilidad y acceso. A quién se promociona se prueba en tests/Unit/Inscripciones/PromocionarTest.
 */
class CancelarMiInscripcionTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $miembro;

    private Tarea $tarea;

    protected function setUp(): void
    {
        parent::setUp();

        /* Sin un Origin de SANCTUM_STATEFUL_DOMAINS, Sanctum no abre la sesión. */
        $this->withHeader('Origin', 'http://localhost:4200');

        $this->travelTo(Carbon::parse('2027-07-01 12:00:00'));
        $this->miembro = Usuario::factory()->create();
        $this->tarea = Tarea::factory()->create([
            'titulo' => 'Barra de la txosna',
            'estado' => 'publicada',
            'inicio' => '2027-08-05 22:30:00',
            'fin' => '2027-08-06 01:30:00',
            'limite_inscripcion' => '2027-08-04 20:00:00',
            'limite_cancelacion' => '2027-08-05 12:00:00',
            'plazas_minimas' => 1,
            'plazas_maximas' => 1,
        ]);
    }

    public function test_cancela_la_confirmada_y_devuelve_el_esquema_inscripcion_propia(): void
    {
        $inscripcion = $this->inscribir();

        $this->cancelar()->assertOk()->assertExactJson(['data' => [
            'id' => $inscripcion->id,
            'tarea' => [
                'id' => $this->tarea->id,
                'titulo' => 'Barra de la txosna',
                'tipo_tarea' => ['id' => $this->tarea->tipoTarea->id, 'nombre' => $this->tarea->tipoTarea->nombre],
                'estado' => 'publicada',
                'inicio' => '2027-08-05T22:30:00+02:00',
                'fin' => '2027-08-06T01:30:00+02:00',
                'plazas_minimas' => 1,
                'plazas_maximas' => 1,
                'plazas_ocupadas' => 0,
                'plazas_disponibles' => 1,
                'admite_lista_espera' => true,
                'antiguedad_minima' => null,
                'categorias_permitidas' => [],
                'mi_inscripcion' => ['estado' => 'cancelada', 'posicion_espera' => null],
            ],
            'estado' => 'cancelada',
            'posicion_espera' => null,
            'limite_cancelacion' => '2027-08-05T12:00:00+02:00',
            'puede_cancelar' => false,
            'cancelada_at' => '2027-07-01T12:00:00+02:00',
            'es_responsable' => false,
        ]]);
        $this->assertDatabaseHas('inscripciones', ['id' => $inscripcion->id, 'estado' => 'cancelada', 'cancelada_at' => '2027-07-01 12:00:00']);
        /* El historial es solo de las acciones de los administradores. */
        $this->assertDatabaseEmpty('historial_acciones');
    }

    public function test_al_liberar_una_plaza_confirmada_promociona_al_primero_de_la_lista(): void
    {
        $this->inscribir();
        $primero = $this->enEspera('2027-06-01 10:00:00');
        $segundo = $this->enEspera('2027-06-02 10:00:00');

        $this->cancelar()->assertOk()->assertJsonPath('data.tarea.plazas_ocupadas', 1);

        $this->assertDatabaseHas('inscripciones', ['id' => $primero->id, 'estado' => 'confirmada', 'en_espera_desde' => null]);
        $this->assertDatabaseHas('inscripciones', ['id' => $segundo->id, 'estado' => 'en_espera']);
        /* Al salir el primero, el segundo pasa a ser el siguiente (RF06.4). */
        $this->actingAs($segundo->usuario)->getJson("/api/tareas/{$this->tarea->id}")->assertJsonPath('data.mi_inscripcion.posicion_espera', 1);
        $this->assertDatabaseEmpty('historial_acciones');
    }

    /** Aunque haya una plaza libre: quien se saltó por un solapamiento espera a la siguiente promoción. */
    public function test_salir_de_la_lista_de_espera_no_promociona_a_nadie(): void
    {
        $propia = $this->inscribir('en_espera');
        $otro = $this->enEspera('2027-06-01 10:00:00');

        $this->cancelar()->assertOk()->assertJsonPath('data.estado', 'cancelada')->assertJsonPath('data.posicion_espera', null);

        $this->assertDatabaseHas('inscripciones', ['id' => $propia->id, 'estado' => 'cancelada', 'en_espera_desde' => null]);
        $this->assertDatabaseHas('inscripciones', ['id' => $otro->id, 'estado' => 'en_espera']);
    }

    /** puede_cancelar y el 422 salen de la misma regla. */
    #[DataProvider('limites')]
    public function test_el_plazo_de_cancelacion_coincide_con_puede_cancelar(string $ahora, bool $puede): void
    {
        $this->tarea->update(['limite_inscripcion' => '2027-08-05 22:00:00']);
        $this->travelTo(Carbon::parse($ahora));
        $this->actingAs($this->miembro)
            ->postJson("/api/tareas/{$this->tarea->id}/inscripcion")
            ->assertCreated()
            ->assertJsonPath('data.puede_cancelar', $puede);

        $respuesta = $this->cancelar();

        if ($puede) {
            $respuesta->assertOk();
        } else {
            $this->assertRechazo($respuesta, 'fuera_de_plazo_cancelacion', 'Ha vencido el plazo de cancelación. Contacta con la junta.');
        }
        $this->assertDatabaseHas('inscripciones', ['usuario_id' => $this->miembro->id, 'estado' => $puede ? 'cancelada' : 'confirmada']);
    }

    /** @return array<string, array{string, bool}> */
    public static function limites(): array
    {
        return [
            'en el instante exacto' => ['2027-08-05 12:00:00', true],
            'un segundo después' => ['2027-08-05 12:00:01', false],
        ];
    }

    public function test_el_plazo_tambien_vale_para_la_lista_de_espera(): void
    {
        $propia = $this->inscribir('en_espera');
        $this->travelTo(Carbon::parse('2027-08-05 12:00:01'));

        $this->cancelar()->assertUnprocessable()->assertJsonPath('motivos.0.codigo', 'fuera_de_plazo_cancelacion');

        $this->assertDatabaseHas('inscripciones', ['id' => $propia->id, 'estado' => 'en_espera']);
    }

    /** También con el plazo vencido: sin inscripción, el plazo no importa. */
    #[DataProvider('sinInscripcionActiva')]
    public function test_sin_inscripcion_activa_responde_422_no_inscrito(string $caso): void
    {
        Inscripcion::factory()->for($this->tarea)->create();
        if ($caso !== 'nunca se inscribió') {
            $this->inscribir('cancelada');
        }
        if ($caso === 'tarea cancelada') {
            $this->tarea->update(['estado' => 'cancelada']);
        }
        $antes = Inscripcion::query()->orderBy('id')->get()->toArray();
        $this->travelTo(Carbon::parse('2027-08-05 12:00:01'));

        $this->assertRechazo($this->cancelar(), 'no_inscrito', 'No hay una inscripción activa en la tarea.');

        $this->assertSame($antes, Inscripcion::query()->orderBy('id')->get()->toArray());
    }

    /** @return array<string, array{string}> */
    public static function sinInscripcionActiva(): array
    {
        return [
            'nunca se inscribió' => ['nunca se inscribió'],
            'ya la había cancelado' => ['ya la había cancelado'],
            'tarea cancelada' => ['tarea cancelada'],
        ];
    }

    public function test_solo_cancela_la_suya_y_la_de_esa_tarea(): void
    {
        $this->inscribir();
        $deOtro = Inscripcion::factory()->for($this->tarea)->create();
        $enOtraTarea = Inscripcion::factory()->for($this->miembro)->create();

        $this->cancelar()->assertOk();

        foreach ([$deOtro, $enOtraTarea] as $inscripcion) {
            $this->assertDatabaseHas('inscripciones', ['id' => $inscripcion->id, 'estado' => 'confirmada']);
        }
    }

    /** Falla el último paso, cuando ya se ha cancelado la inscripción. */
    public function test_si_falla_la_promocion_tampoco_se_cancela(): void
    {
        $propia = $this->inscribir();
        $enEspera = $this->enEspera('2027-06-01 10:00:00');
        Inscripcion::updated(function (Inscripcion $inscripcion) use ($enEspera): void {
            if ($inscripcion->is($enEspera)) {
                throw new RuntimeException('Fallo simulado de la promoción.');
            }
        });

        $this->cancelar()->assertInternalServerError();

        $this->assertDatabaseHas('inscripciones', ['id' => $propia->id, 'estado' => 'confirmada', 'cancelada_at' => null]);
        $this->assertDatabaseHas('inscripciones', ['id' => $enEspera->id, 'estado' => 'en_espera']);
    }

    /** En un borrador puede participar si lo añade un administrador, pero no lo ve. */
    #[DataProvider('noVisibles')]
    public function test_una_tarea_que_no_puede_ver_responde_404(string $caso): void
    {
        if ($caso === 'cancelada') {
            $this->tarea->update(['estado' => 'cancelada']);
        } else {
            $this->inscribir();
            $caso === 'borrador' ? $this->tarea->update(['estado' => 'borrador']) : $this->tarea->delete();
        }

        $this->assert404($this->cancelar());
        $this->assertDatabaseMissing('inscripciones', ['estado' => 'cancelada']);
    }

    /** @return array<string, array{string}> */
    public static function noVisibles(): array
    {
        return ['borrador' => ['borrador'], 'cancelada sin inscripción' => ['cancelada'], 'eliminada' => ['eliminada']];
    }

    public function test_un_id_que_no_existe_o_no_es_un_numero_responde_404(): void
    {
        $this->inscribir();
        $this->actingAs($this->miembro);

        $this->assert404($this->deleteJson('/api/tareas/9999/inscripcion'));
        $this->assert404($this->deleteJson("/api/tareas/{$this->tarea->id}abc/inscripcion"));
        $this->assertDatabaseMissing('inscripciones', ['estado' => 'cancelada']);
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->inscribir();

        $this->deleteJson("/api/tareas/{$this->tarea->id}/inscripcion")->assertUnauthorized();

        $this->assertDatabaseMissing('inscripciones', ['estado' => 'cancelada']);
    }

    private function cancelar(): TestResponse
    {
        return $this->actingAs($this->miembro)->deleteJson("/api/tareas/{$this->tarea->id}/inscripcion");
    }

    private function inscribir(string $estado = 'confirmada'): Inscripcion
    {
        $inscripcion = Inscripcion::factory()->para($this->tarea, $this->miembro);

        return match ($estado) {
            'confirmada' => $inscripcion->create(),
            'en_espera' => $inscripcion->enEspera()->create(),
            'cancelada' => $inscripcion->cancelada()->create(),
        };
    }

    private function enEspera(string $desde): Inscripcion
    {
        return Inscripcion::factory()->for($this->tarea)->enEspera()->create(['en_espera_desde' => $desde]);
    }

    private function assertRechazo(TestResponse $respuesta, string $codigo, string $mensaje): void
    {
        $respuesta->assertUnprocessable()->assertExactJson([
            'message' => 'No puedes cancelar la inscripción en esta tarea.',
            'motivos' => [['codigo' => $codigo, 'mensaje' => $mensaje, 'usuario_id' => null]],
        ]);
    }

    private function assert404(TestResponse $respuesta): void
    {
        $respuesta->assertNotFound()->assertExactJson(['message' => 'No se ha encontrado el recurso.']);
    }
}
