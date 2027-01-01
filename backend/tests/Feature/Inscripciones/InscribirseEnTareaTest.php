<?php

namespace Tests\Feature\Inscripciones;

use App\Models\Categoria;
use App\Models\Inscripcion;
use App\Models\Tarea;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * POST /api/tareas/{tarea}/inscripcion (inscribirseEnTarea): alta, lista de espera, reactivación,
 * motivos, visibilidad y acceso. Los límites de cada regla se prueban en tests/Unit/Reglas, y las
 * peticiones simultáneas, en InscripcionesSimultaneasTest.
 */
class InscribirseEnTareaTest extends TestCase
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
        $this->miembro = Usuario::factory()->create(['anio_ingreso' => 2020]);
        $this->tarea = $this->publicada(['titulo' => 'Barra de la txosna']);
    }

    public function test_con_plazas_queda_confirmada_y_devuelve_el_esquema_inscripcion_propia(): void
    {
        $this->tarea->categoriasPermitidas()->attach($this->miembro->categoria_id);

        $respuesta = $this->inscribirse()->assertCreated();

        $inscripcion = Inscripcion::sole();
        $respuesta->assertExactJson(['data' => [
            'id' => $inscripcion->id,
            'tarea' => [
                'id' => $this->tarea->id,
                'titulo' => 'Barra de la txosna',
                'tipo_tarea' => ['id' => $this->tarea->tipoTarea->id, 'nombre' => $this->tarea->tipoTarea->nombre],
                'estado' => 'publicada',
                'inicio' => '2027-08-05T22:30:00+02:00',
                'fin' => '2027-08-06T01:30:00+02:00',
                'plazas_minimas' => 1,
                'plazas_maximas' => 2,
                /* Ya cuenta la suya. */
                'plazas_ocupadas' => 1,
                'plazas_disponibles' => 1,
                'admite_lista_espera' => true,
                'antiguedad_minima' => null,
                'categorias_permitidas' => [
                    ['id' => $this->miembro->categoria->id, 'nombre' => $this->miembro->categoria->nombre],
                ],
                'mi_inscripcion' => ['estado' => 'confirmada', 'posicion_espera' => null],
            ],
            'estado' => 'confirmada',
            'posicion_espera' => null,
            'limite_cancelacion' => '2027-08-05T12:00:00+02:00',
            'puede_cancelar' => true,
            'cancelada_at' => null,
            'es_responsable' => false,
        ]]);
        $this->assertDatabaseHas('inscripciones', [
            'tarea_id' => $this->tarea->id,
            'usuario_id' => $this->miembro->id,
            'estado' => 'confirmada',
            'origen' => 'usuario',
            'creada_por_id' => null,
            'en_espera_desde' => null,
            'cancelada_at' => null,
        ]);
    }

    public function test_sin_plazas_y_con_lista_de_espera_queda_la_ultima_de_la_lista(): void
    {
        $this->llenar();
        Inscripcion::factory()->for($this->tarea)->enEspera()->create(['en_espera_desde' => now()->subDay()]);

        $this->inscribirse()
            ->assertCreated()
            ->assertJsonPath('data.estado', 'en_espera')
            ->assertJsonPath('data.posicion_espera', 2)
            ->assertJsonPath('data.puede_cancelar', true)
            ->assertJsonPath('data.tarea.plazas_ocupadas', 2)
            ->assertJsonPath('data.tarea.mi_inscripcion', ['estado' => 'en_espera', 'posicion_espera' => 2]);

        $this->assertDatabaseHas('inscripciones', [
            'usuario_id' => $this->miembro->id,
            'estado' => 'en_espera',
            'origen' => 'usuario',
            'en_espera_desde' => '2027-07-01 12:00:00',
        ]);
    }

    public function test_nunca_hay_mas_confirmados_que_plazas(): void
    {
        $estados = [];
        foreach (Usuario::factory()->count(4)->create() as $miembro) {
            $estados[] = $this->inscribirse($miembro)->assertCreated()->json('data.estado');
        }

        $this->assertSame(['confirmada', 'confirmada', 'en_espera', 'en_espera'], $estados);
        $this->assertSame(2, $this->tarea->inscripciones()->where('estado', 'confirmada')->count());
    }

    /** La anterior la creó un administrador: al reactivarla no debe quedar nada de ella. */
    #[DataProvider('reactivaciones')]
    public function test_reactiva_la_inscripcion_cancelada_en_lugar_de_crear_otra(bool $llena, string $estado, ?int $posicion, ?string $enEsperaDesde): void
    {
        $anterior = Inscripcion::factory()
            ->para($this->tarea, $this->miembro)
            ->creadaPorAdmin(Usuario::factory()->administrador()->create())
            ->cancelada()
            ->create();
        if ($llena) {
            $this->llenar();
            Inscripcion::factory()->for($this->tarea)->enEspera()->create();
        }
        $this->travelTo(Carbon::parse('2027-07-02 12:00:00'));

        $this->inscribirse()
            ->assertCreated()
            ->assertJsonPath('data.id', $anterior->id)
            ->assertJsonPath('data.estado', $estado)
            ->assertJsonPath('data.posicion_espera', $posicion)
            ->assertJsonPath('data.cancelada_at', null);

        $this->assertSame(1, $this->miembro->inscripciones()->count());
        $this->assertDatabaseHas('inscripciones', [
            'id' => $anterior->id,
            'estado' => $estado,
            'origen' => 'usuario',
            'creada_por_id' => null,
            'en_espera_desde' => $enEsperaDesde,
            'cancelada_at' => null,
            'created_at' => '2027-07-02 12:00:00',
        ]);
    }

    /** @return array<string, array{bool, string, int|null, string|null}> */
    public static function reactivaciones(): array
    {
        return [
            'con plazas' => [false, 'confirmada', null, null],
            'sin plazas, al final de la lista' => [true, 'en_espera', 2, '2027-07-02 12:00:00'],
        ];
    }

    public function test_el_422_lleva_el_codigo_y_el_mensaje_de_cada_regla(): void
    {
        $this->tarea->update(['antiguedad_minima' => 20, 'admite_lista_espera' => false]);
        $this->llenar();

        $this->inscribirse()->assertUnprocessable()->assertExactJson([
            'message' => 'No puedes inscribirte en esta tarea.',
            'motivos' => [
                ['codigo' => 'antiguedad_insuficiente', 'mensaje' => 'La tarea exige una antigüedad mínima de 20 años.', 'usuario_id' => null],
                ['codigo' => 'sin_plazas', 'mensaje' => 'No quedan plazas y la tarea no admite lista de espera.', 'usuario_id' => null],
            ],
        ]);
        $this->assertSame(0, $this->miembro->inscripciones()->count());
    }

    /**
     * El detalle y la inscripción no pueden decir cosas distintas.
     *
     * @param  list<string>  $codigos
     */
    #[DataProvider('rechazos')]
    public function test_los_motivos_son_los_mismos_que_en_el_detalle_y_no_cambia_nada(string $caso, array $codigos): void
    {
        $this->preparar($caso);
        $antes = Inscripcion::query()->orderBy('id')->get()->toArray();

        $detalle = $this->actingAs($this->miembro)->getJson("/api/tareas/{$this->tarea->id}")->assertOk();
        $rechazo = $this->inscribirse()->assertUnprocessable();

        $this->assertSame($codigos, $detalle->json('data.motivos'));
        $this->assertSame($codigos, $rechazo->json('motivos.*.codigo'));
        $this->assertSame($antes, Inscripcion::query()->orderBy('id')->get()->toArray());
    }

    /** @return array<string, array{string, list<string>}> */
    public static function rechazos(): array
    {
        return [
            'cancelada en la que estuvo' => ['cancelada', ['tarea_no_publicada']],
            'fuera de plazo' => ['fuera de plazo', ['fuera_de_plazo']],
            'antigüedad' => ['antigüedad', ['antiguedad_insuficiente']],
            'categoría' => ['categoría', ['categoria_no_permitida']],
            'solapamiento' => ['solapamiento', ['solapamiento']],
            'sin plazas' => ['sin plazas', ['sin_plazas']],
            'ya confirmado' => ['ya confirmado', ['ya_inscrito']],
            'ya en espera' => ['ya en espera', ['ya_inscrito']],
            'todas a la vez' => ['todas', ['fuera_de_plazo', 'antiguedad_insuficiente', 'categoria_no_permitida', 'solapamiento', 'sin_plazas']],
        ];
    }

    /** El límite de cancelación puede ser anterior al de inscripción. */
    public function test_con_el_plazo_de_cancelacion_vencido_se_inscribe_pero_no_puede_cancelar(): void
    {
        $this->tarea->update(['limite_cancelacion' => '2027-07-01 11:59:59']);

        $this->inscribirse()->assertCreated()->assertJsonPath('data.puede_cancelar', false);
    }

    public function test_un_administrador_cumple_las_mismas_reglas(): void
    {
        $administrador = Usuario::factory()->administrador()->create(['anio_ingreso' => 2026]);
        $this->tarea->update(['antiguedad_minima' => 5]);

        $this->inscribirse($administrador)->assertUnprocessable()->assertJsonPath('motivos.0.codigo', 'antiguedad_insuficiente');

        $this->tarea->update(['antiguedad_minima' => null]);

        $this->inscribirse($administrador)->assertCreated();
        $this->assertDatabaseHas('inscripciones', ['usuario_id' => $administrador->id, 'origen' => 'usuario', 'creada_por_id' => null]);
    }

    #[DataProvider('noVisibles')]
    public function test_una_tarea_que_no_puede_ver_responde_404(string $caso): void
    {
        match ($caso) {
            'borrador' => $this->tarea->update(['estado' => 'borrador']),
            'cancelada' => $this->tarea->update(['estado' => 'cancelada']),
            'eliminada' => $this->tarea->delete(),
        };

        $this->assert404($this->inscribirse());
        $this->assertDatabaseEmpty('inscripciones');
    }

    /** @return array<string, array{string}> */
    public static function noVisibles(): array
    {
        return ['borrador' => ['borrador'], 'cancelada' => ['cancelada'], 'eliminada' => ['eliminada']];
    }

    public function test_un_id_que_no_existe_o_no_es_un_numero_responde_404(): void
    {
        $this->actingAs($this->miembro);

        $this->assert404($this->postJson('/api/tareas/9999/inscripcion'));
        /* MySQL leería "12abc" como 12. */
        $this->assert404($this->postJson("/api/tareas/{$this->tarea->id}abc/inscripcion"));
        $this->assertDatabaseEmpty('inscripciones');
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->postJson("/api/tareas/{$this->tarea->id}/inscripcion")->assertUnauthorized();

        $this->assertDatabaseEmpty('inscripciones');
    }

    private function inscribirse(?Usuario $usuario = null): TestResponse
    {
        return $this->actingAs($usuario ?? $this->miembro)->postJson("/api/tareas/{$this->tarea->id}/inscripcion");
    }

    private function assert404(TestResponse $respuesta): void
    {
        $respuesta->assertNotFound()->assertExactJson(['message' => 'No se ha encontrado el recurso.']);
    }

    private function preparar(string $caso): void
    {
        $propia = fn (?Tarea $tarea = null) => Inscripcion::factory()->para($tarea ?? $this->tarea, $this->miembro);

        switch ($caso) {
            case 'cancelada':
                $propia()->cancelada()->create();
                $this->tarea->update(['estado' => 'cancelada']);
                break;
            case 'fuera de plazo':
                $this->travelTo(Carbon::parse('2027-08-04 20:00:01'));
                break;
            case 'antigüedad':
                $this->tarea->update(['antiguedad_minima' => 20]);
                break;
            case 'categoría':
                $this->tarea->categoriasPermitidas()->attach(Categoria::factory()->create());
                break;
            case 'solapamiento':
                $propia($this->publicada())->create();
                break;
            case 'sin plazas':
                $this->tarea->update(['admite_lista_espera' => false]);
                $this->llenar();
                break;
            case 'ya confirmado':
                $propia()->create();
                break;
            case 'ya en espera':
                $this->llenar();
                $propia()->enEspera()->create();
                break;
            case 'todas':
                foreach (['fuera de plazo', 'antigüedad', 'categoría', 'solapamiento', 'sin plazas'] as $otro) {
                    $this->preparar($otro);
                }
        }
    }

    /** Ocupa las dos plazas con otros miembros. */
    private function llenar(): void
    {
        Inscripcion::factory()->count(2)->for($this->tarea)->create();
    }

    /**
     * Publicada, del 5 de agosto a las 22:30 a la 01:30, con dos plazas y lista de espera.
     *
     * @param  array<string, mixed>  $datos
     */
    private function publicada(array $datos = []): Tarea
    {
        return Tarea::factory()->create([
            'estado' => 'publicada',
            'inicio' => '2027-08-05 22:30:00',
            'fin' => '2027-08-06 01:30:00',
            'limite_inscripcion' => '2027-08-04 20:00:00',
            'limite_cancelacion' => '2027-08-05 12:00:00',
            'plazas_minimas' => 1,
            'plazas_maximas' => 2,
            ...$datos,
        ]);
    }
}
