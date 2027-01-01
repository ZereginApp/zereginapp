<?php

namespace Tests\Feature\Tareas;

use App\Models\Categoria;
use App\Models\Tarea;
use App\Models\TipoTarea;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * POST /api/admin/tareas (crearTarea): borrador, fechas, plazas, categorías y acceso.
 */
class CrearTareaTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $administrador;

    private TipoTarea $tipo;

    protected function setUp(): void
    {
        parent::setUp();

        /* Sin un Origin de SANCTUM_STATEFUL_DOMAINS, Sanctum no abre la sesión. */
        $this->withHeader('Origin', 'http://localhost:4200');

        $this->travelTo(Carbon::parse('2027-07-01 12:00:00'));
        $this->administrador = Usuario::factory()->administrador()->create();
        $this->tipo = TipoTarea::factory()->create(['nombre' => 'Barra']);
    }

    public function test_crea_la_tarea_en_borrador_y_devuelve_el_esquema_tarea_detalle(): void
    {
        $respuesta = $this->crear()->assertCreated();

        $tarea = Tarea::sole();
        /* Exacta: comprueba los tipos (false no es null) y que no sobra ningún campo. */
        $respuesta->assertExactJson(['data' => [
            'id' => $tarea->id,
            'titulo' => 'Barra de la txosna',
            'tipo_tarea' => ['id' => $this->tipo->id, 'nombre' => 'Barra'],
            'estado' => 'borrador',
            'inicio' => '2027-08-05T10:00:00+02:00',
            'fin' => '2027-08-05T14:00:00+02:00',
            'plazas_minimas' => 2,
            'plazas_maximas' => 6,
            'plazas_ocupadas' => 0,
            'plazas_disponibles' => 6,
            'admite_lista_espera' => false,
            'antiguedad_minima' => null,
            'categorias_permitidas' => [],
            'descripcion' => 'Servir en la barra.',
            'punto_encuentro' => 'Plaza de la Virgen Blanca',
            'instrucciones' => 'Traed el pañuelo.',
            'limite_inscripcion' => '2027-08-04T20:00:00+02:00',
            'limite_cancelacion' => '2027-08-05T08:00:00+02:00',
            'en_espera' => 0,
            'mi_inscripcion' => null,
            'puede_inscribirse' => false,
            'motivos' => ['tarea_no_publicada'],
            'responsable' => null,
        ]]);

        $this->assertSame('borrador', $tarea->estado->value);
        $this->assertSame($this->administrador->id, $tarea->creador_id);
        $this->assertNull($tarea->responsable_id);
    }

    /** El estado, el creador y el responsable no se eligen: se ignoran si llegan. */
    public function test_ignora_el_estado_el_creador_y_el_responsable_recibidos(): void
    {
        $otro = Usuario::factory()->administrador()->create();

        $this->crear([
            'estado' => 'publicada',
            'creador_id' => $otro->id,
            'responsable_id' => $otro->id,
        ])->assertCreated()->assertJsonPath('data.estado', 'borrador');

        $tarea = Tarea::sole();
        $this->assertSame('borrador', $tarea->estado->value);
        $this->assertSame($this->administrador->id, $tarea->creador_id);
        $this->assertNull($tarea->responsable_id);
    }

    public function test_guarda_los_campos_opcionales(): void
    {
        $this->crear(['antiguedad_minima' => 3, 'admite_lista_espera' => true])
            ->assertCreated()
            ->assertJsonPath('data.antiguedad_minima', 3)
            ->assertJsonPath('data.admite_lista_espera', true);

        $tarea = Tarea::sole();
        $this->assertSame(3, $tarea->antiguedad_minima);
        $this->assertTrue($tarea->admite_lista_espera);
    }

    public function test_sin_los_campos_opcionales_no_hay_antiguedad_ni_lista_de_espera(): void
    {
        $this->crear()->assertCreated();

        $fila = Tarea::query()->toBase()->sole();
        $this->assertNull($fila->antiguedad_minima);
        $this->assertEquals(0, $fila->admite_lista_espera);
    }

    public function test_guarda_las_fechas_en_hora_de_madrid(): void
    {
        $this->crear([
            'inicio' => '2027-08-05T08:00:00Z',
            'fin' => '2027-08-05T12:00:00Z',
            'limite_inscripcion' => '2027-08-04T18:00:00Z',
            'limite_cancelacion' => '2027-08-05T06:00:00Z',
        ])
            ->assertCreated()
            ->assertJsonPath('data.inicio', '2027-08-05T10:00:00+02:00');

        $fila = Tarea::query()->toBase()->sole();
        $this->assertSame('2027-08-05 10:00:00', $fila->inicio);
        $this->assertSame('2027-08-05 14:00:00', $fila->fin);
        $this->assertSame('2027-08-04 20:00:00', $fila->limite_inscripcion);
        $this->assertSame('2027-08-05 08:00:00', $fila->limite_cancelacion);
    }

    #[DataProvider('formatosValidos')]
    public function test_acepta_las_fechas_iso_con_desfase(string $inicio): void
    {
        $this->crear(['inicio' => $inicio])->assertCreated();

        $this->assertSame('2027-08-05 10:00:00', Tarea::query()->toBase()->sole()->inicio);
    }

    /** @return array<string, array{string}> */
    public static function formatosValidos(): array
    {
        return [
            'con Z' => ['2027-08-05T08:00:00Z'],
            'con Z y milisegundos (toISOString de JavaScript)' => ['2027-08-05T08:00:00.000Z'],
            'con +00:00' => ['2027-08-05T08:00:00+00:00'],
            'con +02:00' => ['2027-08-05T10:00:00+02:00'],
            'con +02:00 y milisegundos' => ['2027-08-05T10:00:00.000+02:00'],
        ];
    }

    #[DataProvider('formatosNoValidos')]
    public function test_rechaza_las_fechas_sin_desfase_o_que_no_son_iso(string $inicio): void
    {
        $this->crear(['inicio' => $inicio])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['inicio' => 'El campo inicio debe ser una fecha y hora con desfase, como 2027-08-05T22:30:00+02:00.']);

        $this->assertDatabaseCount('tareas', 0);
    }

    /** @return array<string, array{string}> */
    public static function formatosNoValidos(): array
    {
        return [
            'sin desfase' => ['2027-08-05T10:00:00'],
            'con espacio y sin desfase' => ['2027-08-05 10:00:00'],
            'solo el día' => ['2027-08-05'],
            'sin segundos' => ['2027-08-05T10:00+02:00'],
            'texto' => ['el 5 de agosto'],
        ];
    }

    public function test_una_tarea_que_termina_al_dia_siguiente_es_valida(): void
    {
        $this->crear([
            'inicio' => '2027-08-05T22:30:00+02:00',
            'fin' => '2027-08-06T01:30:00+02:00',
        ])
            ->assertCreated()
            ->assertJsonPath('data.fin', '2027-08-06T01:30:00+02:00');
    }

    #[DataProvider('finesNoValidos')]
    public function test_fin_debe_ser_posterior_a_inicio(string $fin): void
    {
        $this->crear(['fin' => $fin])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['fin' => 'El campo fin debe ser una fecha posterior a inicio.']);
    }

    /** @return array<string, array{string}> */
    public static function finesNoValidos(): array
    {
        return [
            'igual' => ['2027-08-05T10:00:00+02:00'],
            'anterior' => ['2027-08-05T09:00:00+02:00'],
            'el mismo instante con otro desfase' => ['2027-08-05T08:00:00Z'],
        ];
    }

    /**
     * Las reglas de comparación solo usan el primer formato de date_format. Con otro formato,
     * la fecha se interpreta sin él, y se comparan los instantes, no el texto: 21:30+02:00 es
     * anterior a 20:00Z (22:00 en Madrid).
     */
    public function test_compara_fechas_con_formatos_distintos(): void
    {
        $this->crear([
            'inicio' => '2027-08-05T20:00:00.000Z',
            'fin' => '2027-08-05T21:30:00+02:00',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['fin']);

        $this->crear([
            'inicio' => '2027-08-05T20:00:00.000Z',
            'fin' => '2027-08-06T01:30:00+02:00',
        ])->assertCreated();

        $fila = Tarea::query()->toBase()->sole();
        $this->assertSame('2027-08-05 22:00:00', $fila->inicio);
        $this->assertSame('2027-08-06 01:30:00', $fila->fin);
    }

    #[DataProvider('iniciosNoValidos')]
    public function test_inicio_debe_ser_posterior_al_momento_actual(string $inicio): void
    {
        $this->crear([
            'inicio' => $inicio,
            'limite_inscripcion' => '2027-06-01T00:00:00+02:00',
            'limite_cancelacion' => '2027-06-01T00:00:00+02:00',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['inicio' => 'El campo inicio debe ser posterior al momento actual.']);
    }

    /** @return array<string, array{string}> */
    public static function iniciosNoValidos(): array
    {
        return [
            /* El momento actual de la prueba es el 1 de julio a las 12:00 en Madrid. */
            'ahora' => ['2027-07-01T12:00:00+02:00'],
            'ahora, en UTC' => ['2027-07-01T10:00:00Z'],
            'en el pasado' => ['2027-06-30T12:00:00+02:00'],
        ];
    }

    public function test_un_segundo_despues_del_momento_actual_es_valido(): void
    {
        $this->crear([
            'inicio' => '2027-07-01T12:00:01+02:00',
            'fin' => '2027-07-01T14:00:00+02:00',
            'limite_inscripcion' => '2027-07-01T12:00:00+02:00',
            'limite_cancelacion' => '2027-07-01T12:00:00+02:00',
        ])->assertCreated();
    }

    #[DataProvider('limites')]
    public function test_un_limite_puede_coincidir_con_el_inicio(string $limite): void
    {
        $this->crear([$limite => '2027-08-05T08:00:00Z'])->assertCreated();
    }

    #[DataProvider('limites')]
    public function test_un_limite_no_puede_ser_posterior_al_inicio(string $limite): void
    {
        $this->crear([$limite => '2027-08-05T10:00:01+02:00'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$limite]);
    }

    /** @return array<string, array{string}> */
    public static function limites(): array
    {
        return [
            'límite de inscripción' => ['limite_inscripcion'],
            'límite de cancelación' => ['limite_cancelacion'],
        ];
    }

    /**
     * Instantes en orden, pero que al guardarse en hora de Madrid y sin milisegundos incumplirían
     * un CHECK. SQLite no los tiene: sin la validación, aquí daría 201 y en MySQL, 500.
     *
     * @param  array<string, string>  $fechas
     */
    #[DataProvider('fechasIncoherentesAlGuardar')]
    public function test_rechaza_fechas_que_incumplirian_un_check_al_guardarse(array $fechas, string $campo, string $mensaje): void
    {
        $this->crear($fechas)
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors([$campo => $mensaje]);

        $this->assertDatabaseCount('tareas', 0);
    }

    /** @return array<string, array{array<string, string>, string, string}> */
    public static function fechasIncoherentesAlGuardar(): array
    {
        /* El 31 de octubre de 2027, a las 03:00 (+02:00) vuelven a ser las 02:00 (+01:00). */
        $trasElCambio = ['inicio' => '2027-10-31T02:15:00+01:00', 'fin' => '2027-10-31T05:00:00+01:00'];
        $mensajeFin = 'El campo fin debe ser posterior a inicio en hora de Madrid, sin contar los milisegundos.';

        return [
            'fin 500 ms después de inicio' => [
                ['inicio' => '2027-08-05T10:00:00.000+02:00', 'fin' => '2027-08-05T10:00:00.500+02:00'],
                'fin',
                $mensajeFin,
            ],
            'fin tras el cambio de hora' => [
                ['inicio' => '2027-10-31T02:30:00+02:00', 'fin' => '2027-10-31T02:15:00+01:00'],
                'fin',
                $mensajeFin,
            ],
            'límite de inscripción antes del cambio de hora' => [
                [...$trasElCambio, 'limite_inscripcion' => '2027-10-31T02:30:00+02:00'],
                'limite_inscripcion',
                'El campo límite de inscripción no puede ser posterior a inicio en hora de Madrid.',
            ],
            'límite de cancelación antes del cambio de hora' => [
                [...$trasElCambio, 'limite_cancelacion' => '2027-10-31T02:30:00+02:00'],
                'limite_cancelacion',
                'El campo límite de cancelación no puede ser posterior a inicio en hora de Madrid.',
            ],
        ];
    }

    /** El límite de inscripción fallaría al guardarse, pero fin ya tiene un error. */
    public function test_no_compara_las_fechas_guardadas_si_alguna_ya_tiene_un_error(): void
    {
        $this->crear([
            'inicio' => '2027-10-31T02:15:00+01:00',
            'fin' => 'mañana',
            'limite_inscripcion' => '2027-10-31T02:30:00+02:00',
        ])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors(['fin']);
    }

    #[DataProvider('obligatorios')]
    public function test_los_campos_obligatorios_dan_422_si_faltan(string $campo): void
    {
        $this->actingAs($this->administrador)
            ->postJson('/api/admin/tareas', Arr::except($this->datos(), $campo))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$campo]);

        $this->assertDatabaseCount('tareas', 0);
    }

    /** @return array<string, array{string}> */
    public static function obligatorios(): array
    {
        $campos = ['tipo_tarea_id', 'titulo', 'descripcion', 'inicio', 'fin', 'punto_encuentro', 'instrucciones', 'plazas_minimas', 'plazas_maximas', 'limite_inscripcion', 'limite_cancelacion'];

        return array_combine($campos, array_map(fn (string $campo) => [$campo], $campos));
    }

    #[DataProvider('textosLargos')]
    public function test_rechaza_los_textos_demasiado_largos(string $campo, int $maximo): void
    {
        $this->crear([$campo => Str::repeat('a', $maximo)])->assertCreated();
        Tarea::query()->forceDelete();

        $this->crear([$campo => Str::repeat('a', $maximo + 1)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$campo]);
    }

    /** @return array<string, array{string, int}> */
    public static function textosLargos(): array
    {
        return [
            'título' => ['titulo', 180],
            'punto de encuentro' => ['punto_encuentro', 255],
            'descripción' => ['descripcion', 5000],
            'instrucciones' => ['instrucciones', 5000],
        ];
    }

    public function test_el_tipo_de_tarea_debe_existir(): void
    {
        $this->crear(['tipo_tarea_id' => 9999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['tipo_tarea_id' => 'El campo tipo de tarea no existe.']);
    }

    #[DataProvider('numerosNoValidos')]
    public function test_rechaza_plazas_y_antiguedad_fuera_de_rango(string $campo, mixed $valor): void
    {
        $this->crear([$campo => $valor])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$campo]);

        $this->assertDatabaseCount('tareas', 0);
    }

    /** @return array<string, array{string, mixed}> */
    public static function numerosNoValidos(): array
    {
        return [
            'plazas mínimas negativas' => ['plazas_minimas', -1],
            'plazas mínimas por encima del máximo' => ['plazas_minimas', 1001],
            'plazas mínimas que no son un número' => ['plazas_minimas', 'dos'],
            'plazas mínimas con decimales' => ['plazas_minimas', 1.5],
            'plazas máximas a cero' => ['plazas_maximas', 0],
            'plazas máximas por encima del máximo' => ['plazas_maximas', 1001],
            /* Las mínimas de los datos de prueba son 2. */
            'plazas máximas menores que las mínimas' => ['plazas_maximas', 1],
            'antigüedad negativa' => ['antiguedad_minima', -1],
            'antigüedad por encima del máximo' => ['antiguedad_minima', 101],
        ];
    }

    #[DataProvider('numerosValidos')]
    public function test_acepta_los_valores_limite(array $valores): void
    {
        $this->crear($valores)->assertCreated()->assertJson(['data' => $valores]);
    }

    /** @return array<string, array{array<string, int>}> */
    public static function numerosValidos(): array
    {
        return [
            'máximas iguales a las mínimas' => [['plazas_minimas' => 4, 'plazas_maximas' => 4]],
            'mínimas a cero y una máxima' => [['plazas_minimas' => 0, 'plazas_maximas' => 1]],
            'los máximos' => [['plazas_minimas' => 1000, 'plazas_maximas' => 1000, 'antiguedad_minima' => 100]],
            'antigüedad cero' => [['antiguedad_minima' => 0]],
        ];
    }

    public function test_el_mensaje_usa_el_nombre_del_campo_en_castellano(): void
    {
        $this->crear(['plazas_maximas' => 1])
            ->assertJsonValidationErrors(['plazas_maximas' => 'El campo plazas máximas debe ser como mínimo 2.']);
    }

    public function test_guarda_las_categorias_permitidas(): void
    {
        $neska = Categoria::factory()->create(['nombre' => 'neska']);
        $blusa = Categoria::factory()->create(['nombre' => 'blusa']);

        $this->crear(['categoria_ids' => [$neska->id, $blusa->id]])
            ->assertCreated()
            ->assertJsonPath('data.categorias_permitidas', [
                ['id' => $blusa->id, 'nombre' => 'blusa'],
                ['id' => $neska->id, 'nombre' => 'neska'],
            ]);

        $this->assertEqualsCanonicalizing([$blusa->id, $neska->id], Tarea::sole()->categoriasPermitidas()->pluck('categorias.id')->all());
    }

    #[DataProvider('sinCategorias')]
    public function test_sin_categorias_la_tarea_queda_abierta_a_todas(array $cambios): void
    {
        $this->crear($cambios)
            ->assertCreated()
            ->assertJsonPath('data.categorias_permitidas', []);

        $this->assertDatabaseCount('categoria_tarea', 0);
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function sinCategorias(): array
    {
        return [
            'sin el campo' => [[]],
            'con la lista vacía' => [['categoria_ids' => []]],
            'con null' => [['categoria_ids' => null]],
        ];
    }

    public function test_cada_categoria_debe_existir(): void
    {
        $blusa = Categoria::factory()->create();

        $this->crear(['categoria_ids' => [$blusa->id, 9999]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['categoria_ids.1' => 'El campo categoría no existe.']);

        $this->assertDatabaseCount('tareas', 0);
    }

    public function test_rechaza_una_categoria_repetida(): void
    {
        $blusa = Categoria::factory()->create();

        $this->crear(['categoria_ids' => [$blusa->id, $blusa->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['categoria_ids.1' => 'El campo categoría contiene un valor duplicado.']);
    }

    public function test_las_categorias_deben_ser_una_lista(): void
    {
        $this->crear(['categoria_ids' => 'blusa'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['categoria_ids']);
    }

    /**
     * La tarea y sus categorías se guardan juntas. La categoría se borra justo después de
     * insertar la tarea, así que la clave ajena hace fallar el guardado de las categorías.
     */
    public function test_si_fallan_las_categorias_no_se_crea_la_tarea(): void
    {
        $blusa = Categoria::factory()->create();
        Tarea::created(fn () => $blusa->delete());

        $this->crear(['categoria_ids' => [$blusa->id]])->assertServerError();

        $this->assertDatabaseCount('tareas', 0);
    }

    public function test_un_miembro_recibe_403_y_no_se_crea_nada(): void
    {
        $this->actingAs(Usuario::factory()->create())
            ->postJson('/api/admin/tareas', $this->datos())
            ->assertForbidden();

        $this->assertDatabaseCount('tareas', 0);
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->postJson('/api/admin/tareas', $this->datos())->assertUnauthorized();
    }

    /** @param  array<string, mixed>  $cambios */
    private function crear(array $cambios = []): TestResponse
    {
        return $this->actingAs($this->administrador)->postJson('/api/admin/tareas', $this->datos($cambios));
    }

    /**
     * Una tarea válida: el 5 de agosto de 10:00 a 14:00 en Madrid.
     *
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private function datos(array $cambios = []): array
    {
        return [
            'tipo_tarea_id' => $this->tipo->id,
            'titulo' => 'Barra de la txosna',
            'descripcion' => 'Servir en la barra.',
            'inicio' => '2027-08-05T10:00:00+02:00',
            'fin' => '2027-08-05T14:00:00+02:00',
            'punto_encuentro' => 'Plaza de la Virgen Blanca',
            'instrucciones' => 'Traed el pañuelo.',
            'plazas_minimas' => 2,
            'plazas_maximas' => 6,
            'limite_inscripcion' => '2027-08-04T20:00:00+02:00',
            'limite_cancelacion' => '2027-08-05T08:00:00+02:00',
            ...$cambios,
        ];
    }
}
