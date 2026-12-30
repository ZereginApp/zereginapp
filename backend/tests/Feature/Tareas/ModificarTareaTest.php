<?php

namespace Tests\Feature\Tareas;

use App\Models\Categoria;
use App\Models\Inscripcion;
use App\Models\Tarea;
use App\Models\TipoTarea;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * PATCH /api/admin/tareas/{tarea} (modificarTarea): campos, valores finales, avisos (409),
 * operaciones no permitidas y acceso.
 */
class ModificarTareaTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $administrador;

    private Tarea $tarea;

    protected function setUp(): void
    {
        parent::setUp();

        /* Sin un Origin de SANCTUM_STATEFUL_DOMAINS, Sanctum no abre la sesión. */
        $this->withHeader('Origin', 'http://localhost:4200');

        $this->travelTo(Carbon::parse('2027-07-01 12:00:00'));
        $this->administrador = Usuario::factory()->administrador()->create();
        /* El 5 de agosto de 10:00 a 14:00 en Madrid. */
        $this->tarea = Tarea::factory()->con(TipoTarea::factory()->create(), $this->administrador)->create([
            'titulo' => 'Barra de la txosna',
            'estado' => 'publicada',
            'inicio' => '2027-08-05 10:00:00',
            'fin' => '2027-08-05 14:00:00',
            'limite_inscripcion' => '2027-08-04 20:00:00',
            'limite_cancelacion' => '2027-08-05 08:00:00',
            'plazas_minimas' => 2,
            'plazas_maximas' => 6,
        ]);
    }

    /** @param  array<string, mixed>  $guardado */
    #[DataProvider('camposSueltos')]
    public function test_modifica_solo_el_campo_enviado(string $campo, mixed $valor, array $guardado): void
    {
        $antes = $this->fila();

        $this->modificar([$campo => $valor])->assertOk()->assertJsonPath('data.id', $this->tarea->id);

        $this->assertEquals([...$antes, ...$guardado], $this->fila());
    }

    /** @return array<string, array{string, mixed, array<string, mixed>}> */
    public static function camposSueltos(): array
    {
        return [
            'título' => ['titulo', 'Otra barra', ['titulo' => 'Otra barra']],
            'descripción' => ['descripcion', 'Otra', ['descripcion' => 'Otra']],
            'punto de encuentro' => ['punto_encuentro', 'Otro sitio', ['punto_encuentro' => 'Otro sitio']],
            'instrucciones' => ['instrucciones', 'Otras', ['instrucciones' => 'Otras']],
            'inicio, en UTC' => ['inicio', '2027-08-05T09:00:00Z', ['inicio' => '2027-08-05 11:00:00']],
            'fin' => ['fin', '2027-08-06T01:30:00+02:00', ['fin' => '2027-08-06 01:30:00']],
            'límite de inscripción' => ['limite_inscripcion', '2027-08-05T10:00:00+02:00', ['limite_inscripcion' => '2027-08-05 10:00:00']],
            'límite de cancelación' => ['limite_cancelacion', '2027-08-05T10:00:00+02:00', ['limite_cancelacion' => '2027-08-05 10:00:00']],
            'plazas mínimas' => ['plazas_minimas', 6, ['plazas_minimas' => 6]],
            'plazas máximas' => ['plazas_maximas', 2, ['plazas_maximas' => 2]],
            'antigüedad mínima' => ['antiguedad_minima', 3, ['antiguedad_minima' => 3]],
            'lista de espera' => ['admite_lista_espera', false, ['admite_lista_espera' => 0]],
        ];
    }

    public function test_modifica_el_tipo_y_lo_devuelve(): void
    {
        $tipo = TipoTarea::factory()->create(['nombre' => 'Pancarta']);

        $this->modificar(['tipo_tarea_id' => $tipo->id])
            ->assertOk()
            ->assertJsonPath('data.tipo_tarea', ['id' => $tipo->id, 'nombre' => 'Pancarta']);
    }

    public function test_la_antiguedad_minima_se_puede_quitar_con_null(): void
    {
        $this->tarea->update(['antiguedad_minima' => 3]);

        $this->modificar(['antiguedad_minima' => null])->assertOk()->assertJsonPath('data.antiguedad_minima', null);
    }

    public function test_devuelve_el_mismo_esquema_que_ver_la_tarea(): void
    {
        $modificada = $this->modificar(['titulo' => 'Otra barra'])->assertOk()->json();

        $this->getJson("/api/admin/tareas/{$this->tarea->id}")->assertOk()->assertExactJson($modificada);
    }

    public function test_sin_campos_no_cambia_nada(): void
    {
        $antes = $this->fila();

        $this->modificar([])->assertOk();

        $this->assertSame($antes, $this->fila());
    }

    /** El estado, el creador y el responsable no se cambian con esta operación. */
    public function test_ignora_el_estado_el_creador_y_el_responsable(): void
    {
        $antes = $this->fila();
        $otro = Usuario::factory()->administrador()->create();

        $this->modificar(['estado' => 'borrador', 'creador_id' => $otro->id, 'responsable_id' => $otro->id])->assertOk();

        $this->assertSame($antes, $this->fila());
    }

    #[DataProvider('noAdmitenNull')]
    public function test_un_campo_obligatorio_no_se_puede_vaciar(string $campo): void
    {
        $this->modificar([$campo => null])->assertUnprocessable()->assertJsonValidationErrors([$campo]);
    }

    /** @return array<string, array{string}> */
    public static function noAdmitenNull(): array
    {
        $campos = ['tipo_tarea_id', 'titulo', 'descripcion', 'inicio', 'fin', 'punto_encuentro', 'instrucciones', 'plazas_minimas', 'plazas_maximas', 'limite_inscripcion', 'limite_cancelacion', 'admite_lista_espera'];

        return array_combine($campos, array_map(fn (string $campo) => [$campo], $campos));
    }

    public function test_enviar_categorias_sustituye_la_lista_completa(): void
    {
        [$blusa, $neska, $txiki] = Categoria::factory()->count(3)->create();
        $this->tarea->categoriasPermitidas()->attach([$blusa->id, $neska->id]);

        $this->modificar(['categoria_ids' => [$neska->id, $txiki->id]])->assertOk();

        $this->assertCategorias([$neska->id, $txiki->id]);
    }

    public function test_sin_enviar_categorias_no_cambian(): void
    {
        $blusa = Categoria::factory()->create();
        $this->tarea->categoriasPermitidas()->attach($blusa);

        $this->modificar(['titulo' => 'Otra barra'])->assertOk();

        $this->assertCategorias([$blusa->id]);
    }

    #[DataProvider('listasVacias')]
    public function test_una_lista_vacia_abre_la_tarea_a_todas_las_categorias(?array $vacia): void
    {
        $this->tarea->categoriasPermitidas()->attach(Categoria::factory()->create());

        $this->modificar(['categoria_ids' => $vacia])->assertOk()->assertJsonPath('data.categorias_permitidas', []);

        $this->assertCategorias([]);
    }

    /** @return array<string, array{array<int, int>|null}> */
    public static function listasVacias(): array
    {
        return ['lista vacía' => [[]], 'null' => [null]];
    }

    /**
     * Cada caso envía solo parte de las fechas o de las plazas: el resto son las guardadas. El
     * error sale en un campo enviado.
     *
     * @param  array<string, mixed>  $cambios
     */
    #[DataProvider('valoresFinalesIncoherentes')]
    public function test_comprueba_los_valores_finales(array $cambios, string $campo, string $mensaje): void
    {
        $antes = $this->fila();

        $this->modificar($cambios)->assertUnprocessable()->assertOnlyJsonValidationErrors([$campo => $mensaje]);

        $this->assertSame($antes, $this->fila());
    }

    /** @return array<string, array{array<string, mixed>, string, string}> */
    public static function valoresFinalesIncoherentes(): array
    {
        return [
            'inicio igual que el fin guardado' => [
                ['inicio' => '2027-08-05T14:00:00+02:00'],
                'inicio',
                'El campo inicio debe ser anterior a fin en hora de Madrid, sin contar los milisegundos.',
            ],
            'fin 500 ms después del inicio guardado' => [
                ['fin' => '2027-08-05T10:00:00.500+02:00'],
                'fin',
                'El campo fin debe ser posterior a inicio en hora de Madrid, sin contar los milisegundos.',
            ],
            'inicio anterior al límite de cancelación guardado' => [
                ['inicio' => '2027-08-05T07:00:00+02:00'],
                'inicio',
                'El campo inicio no puede ser anterior al límite de cancelación en hora de Madrid.',
            ],
            'límite de inscripción posterior al inicio guardado' => [
                ['limite_inscripcion' => '2027-08-05T10:00:01+02:00'],
                'limite_inscripcion',
                'El campo límite de inscripción no puede ser posterior a inicio en hora de Madrid.',
            ],
            'límite de cancelación posterior al inicio guardado' => [
                ['limite_cancelacion' => '2027-08-05T10:00:01+02:00'],
                'limite_cancelacion',
                'El campo límite de cancelación no puede ser posterior a inicio en hora de Madrid.',
            ],
            'inicio y fin enviados' => [
                ['inicio' => '2027-08-06T10:00:00+02:00', 'fin' => '2027-08-06T09:00:00+02:00'],
                'fin',
                'El campo fin debe ser una fecha posterior a inicio.',
            ],
            'cambio de hora de octubre' => [
                ['inicio' => '2027-10-31T02:30:00+02:00', 'fin' => '2027-10-31T02:15:00+01:00'],
                'fin',
                'El campo fin debe ser posterior a inicio en hora de Madrid, sin contar los milisegundos.',
            ],
            'máximas menores que las mínimas guardadas' => [
                ['plazas_maximas' => 1],
                'plazas_maximas',
                'El campo plazas máximas debe ser como mínimo 2.',
            ],
            'mínimas mayores que las máximas guardadas' => [
                ['plazas_minimas' => 7],
                'plazas_minimas',
                'El campo plazas mínimas debe ser como máximo 6.',
            ],
            'mínimas y máximas enviadas' => [
                ['plazas_minimas' => 9, 'plazas_maximas' => 8],
                'plazas_maximas',
                'El campo plazas máximas debe ser como mínimo 9.',
            ],
        ];
    }

    /** Por separado, cada cambio sería incoherente con lo guardado. */
    public function test_acepta_mover_todas_las_fechas_y_las_plazas_a_la_vez(): void
    {
        $this->modificar([
            'inicio' => '2027-08-07T22:30:00+02:00',
            'fin' => '2027-08-08T01:30:00+02:00',
            'plazas_minimas' => 10,
            'plazas_maximas' => 12,
        ])->assertOk();

        $this->assertSame('2027-08-07 22:30:00', $this->fila()['inicio']);
        $this->assertSame(12, $this->tarea->fresh()->plazas_maximas);
    }

    public function test_un_inicio_nuevo_no_puede_estar_en_el_pasado(): void
    {
        $this->travelTo(Carbon::parse('2027-08-05 09:00:00'));

        $this->modificar(['inicio' => '2027-08-05T09:00:00+02:00'])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors(['inicio' => 'El campo inicio debe ser posterior al momento actual.']);

        $this->modificar(['inicio' => '2027-08-05T09:00:01+02:00'])->assertOk();
    }

    /** El mismo instante escrito de otra forma no es un cambio. */
    #[DataProvider('mismoInicio')]
    public function test_una_tarea_empezada_se_puede_corregir_reenviando_el_mismo_inicio(string $inicio): void
    {
        $this->travelTo(Carbon::parse('2027-08-05 11:00:00'));

        $this->modificar(['inicio' => $inicio, 'instrucciones' => 'Entrad por detrás.'])
            ->assertOk()
            ->assertJsonPath('data.instrucciones', 'Entrad por detrás.')
            ->assertJsonPath('data.inicio', '2027-08-05T10:00:00+02:00');
    }

    /** @return array<string, array{string}> */
    public static function mismoInicio(): array
    {
        return [
            'en hora de Madrid' => ['2027-08-05T10:00:00+02:00'],
            'en UTC' => ['2027-08-05T08:00:00Z'],
            'en UTC con milisegundos' => ['2027-08-05T08:00:00.000Z'],
        ];
    }

    #[DataProvider('estadosActivos')]
    public function test_avisa_si_un_inscrito_deja_de_cumplir_la_antiguedad(string $estado): void
    {
        $nuevo = $this->inscribir(['nombre' => 'Ane', 'apellidos' => 'Ruiz', 'anio_ingreso' => 2025], $estado);
        $this->inscribir(['anio_ingreso' => 2024], $estado);
        $antes = $this->fila();

        /* Exacta: un solo aviso, el de quien tiene dos años de antigüedad. */
        $this->modificar(['antiguedad_minima' => 3, 'titulo' => 'Otra barra'])
            ->assertConflict()
            ->assertExactJson([
                'message' => 'El cambio deja a inscritos sin cumplir los requisitos de la tarea. Confírmalo para continuar.',
                'avisos' => [[
                    'codigo' => 'inscritos_sin_requisitos',
                    'mensaje' => 'Ane Ruiz deja de cumplir la antigüedad mínima.',
                    'usuario_id' => $nuevo->id,
                ]],
            ]);

        $this->assertSame($antes, $this->fila());
    }

    /** La tarea es de 2027: quien ingresó en 2025 cumple los dos años aunque aún sea 2026. */
    public function test_la_antiguedad_se_mide_en_el_anio_de_la_tarea(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00'));
        $this->inscribir(['anio_ingreso' => 2025]);

        $this->modificar(['antiguedad_minima' => 2])->assertOk();
        $this->modificar(['antiguedad_minima' => 3])->assertConflict()->assertJsonCount(1, 'avisos');
    }

    public function test_avisa_si_adelantar_la_tarea_de_anio_deja_a_alguien_sin_antiguedad(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00'));
        $this->tarea->update(['antiguedad_minima' => 2]);
        $miembro = $this->inscribir(['anio_ingreso' => 2025]);
        $this->inscribir(['anio_ingreso' => 2024]);

        $this->modificar([
            'inicio' => '2026-12-31T10:00:00+01:00',
            'fin' => '2026-12-31T14:00:00+01:00',
            'limite_inscripcion' => '2026-12-30T20:00:00+01:00',
            'limite_cancelacion' => '2026-12-31T08:00:00+01:00',
        ])
            ->assertConflict()
            ->assertJsonCount(1, 'avisos')
            ->assertJsonPath('avisos.0.usuario_id', $miembro->id);
    }

    /** @return array<string, array{string}> */
    public static function estadosActivos(): array
    {
        return ['confirmada' => ['confirmada'], 'en espera' => ['en_espera']];
    }

    public function test_avisa_si_un_inscrito_deja_de_cumplir_la_categoria(): void
    {
        [$blusa, $neska] = Categoria::factory()->count(2)->create();
        $this->inscribir(['categoria_id' => $blusa->id]);
        $fuera = $this->inscribir(['categoria_id' => $neska->id]);

        $this->modificar(['categoria_ids' => [$blusa->id]])
            ->assertConflict()
            ->assertJsonCount(1, 'avisos')
            ->assertJsonPath('avisos.0.usuario_id', $fuera->id);

        $this->assertCategorias([]);
    }

    public function test_un_solo_aviso_por_miembro_aunque_incumpla_los_dos_requisitos(): void
    {
        $miembro = $this->inscribir(['nombre' => 'Ane', 'apellidos' => 'Ruiz', 'anio_ingreso' => 2027]);

        $this->modificar(['antiguedad_minima' => 1, 'categoria_ids' => [Categoria::factory()->create()->id]])
            ->assertConflict()
            ->assertJsonCount(1, 'avisos')
            ->assertJsonPath('avisos.0.usuario_id', $miembro->id)
            ->assertJsonPath('avisos.0.mensaje', 'Ane Ruiz deja de cumplir la antigüedad mínima y la categoría.');
    }

    public function test_confirmar_false_tambien_avisa(): void
    {
        $this->inscribir(['anio_ingreso' => 2027]);

        $this->modificar(['antiguedad_minima' => 1, 'confirmar' => false])->assertConflict();
    }

    public function test_con_confirmar_guarda_y_mantiene_las_inscripciones(): void
    {
        $blusa = Categoria::factory()->create();
        $this->inscribir(['anio_ingreso' => 2027]);
        $this->inscribir(['anio_ingreso' => 2027], 'en_espera');
        $inscripciones = Inscripcion::query()->toBase()->get()->all();

        $this->modificar(['antiguedad_minima' => 1, 'categoria_ids' => [$blusa->id], 'confirmar' => true])
            ->assertOk()
            ->assertJsonPath('data.antiguedad_minima', 1)
            ->assertJsonPath('data.plazas_ocupadas', 1)
            ->assertJsonPath('data.en_espera', 1);

        $this->assertCategorias([$blusa->id]);
        $this->assertEquals($inscripciones, Inscripcion::query()->toBase()->get()->all());
        $this->assertDatabaseCount('historial_acciones', 0);
    }

    public function test_no_avisa_de_las_inscripciones_canceladas_ni_de_otras_tareas(): void
    {
        $this->inscribir(['anio_ingreso' => 2027], 'cancelada');
        Inscripcion::factory()->create(['usuario_id' => Usuario::factory()->create(['anio_ingreso' => 2027])->id]);

        $this->modificar(['antiguedad_minima' => 1])->assertOk();
    }

    /** Si no, el 409 volvería en cada modificación después de confirmarlo una vez. */
    public function test_no_avisa_de_lo_que_el_miembro_ya_incumplia(): void
    {
        $permitida = Categoria::factory()->create();
        $this->tarea->update(['antiguedad_minima' => 1]);
        $this->tarea->categoriasPermitidas()->attach($permitida);
        $this->inscribir(['anio_ingreso' => 2027]);

        $this->modificar(['titulo' => 'Otra barra'])->assertOk();
        $this->modificar(['antiguedad_minima' => 2, 'categoria_ids' => [$permitida->id]])->assertOk();
    }

    /** Ya incumplía la categoría, pero la antigüedad la deja de cumplir ahora. */
    public function test_avisa_de_un_requisito_nuevo_aunque_ya_incumpliera_otro(): void
    {
        $this->tarea->categoriasPermitidas()->attach(Categoria::factory()->create());
        $this->inscribir(['nombre' => 'Ane', 'apellidos' => 'Ruiz', 'anio_ingreso' => 2027]);

        $this->modificar(['antiguedad_minima' => 1])
            ->assertConflict()
            ->assertJsonPath('avisos.0.mensaje', 'Ane Ruiz deja de cumplir la antigüedad mínima.');
    }

    public function test_relajar_los_requisitos_no_avisa(): void
    {
        [$blusa, $neska] = Categoria::factory()->count(2)->create();
        $this->tarea->update(['antiguedad_minima' => 5]);
        $this->tarea->categoriasPermitidas()->attach($blusa);
        $this->inscribir(['categoria_id' => $blusa->id, 'anio_ingreso' => 2022]);

        $this->modificar(['antiguedad_minima' => 1, 'categoria_ids' => [$blusa->id, $neska->id]])->assertOk();
        $this->modificar(['antiguedad_minima' => null, 'categoria_ids' => []])->assertOk();
    }

    /** Los que están en espera no cuentan. Los avisos por la antigüedad no llegan a salir. */
    #[DataProvider('confirmaciones')]
    public function test_las_plazas_maximas_no_bajan_de_los_confirmados(bool $confirmar): void
    {
        foreach (range(1, 3) as $i) {
            $this->inscribir(['anio_ingreso' => 2027]);
        }
        $this->inscribir(['anio_ingreso' => 2027], 'en_espera');
        $antes = $this->fila();

        $this->modificar(['plazas_maximas' => 2, 'antiguedad_minima' => 1, 'confirmar' => $confirmar])
            ->assertUnprocessable()
            ->assertExactJson([
                'message' => 'Las plazas máximas no pueden ser menos que los inscritos confirmados (3).',
                'codigo' => 'cupo_inferior_a_confirmados',
            ]);
        $this->assertSame($antes, $this->fila());

        $this->modificar(['plazas_maximas' => 3])->assertOk()->assertJsonPath('data.plazas_disponibles', 0);
    }

    #[DataProvider('confirmaciones')]
    public function test_una_tarea_cancelada_no_se_modifica(bool $confirmar): void
    {
        $this->tarea->update(['estado' => 'cancelada']);

        $this->modificar(['titulo' => 'Otra barra', 'confirmar' => $confirmar])
            ->assertUnprocessable()
            ->assertExactJson([
                'message' => 'Una tarea cancelada no se puede modificar.',
                'codigo' => 'tarea_cancelada',
            ]);

        $this->assertSame('Barra de la txosna', $this->tarea->fresh()->titulo);
    }

    /** @return array<string, array{bool}> */
    public static function confirmaciones(): array
    {
        return ['sin confirmar' => [false], 'con confirmar' => [true]];
    }

    public function test_un_borrador_se_puede_modificar(): void
    {
        $this->tarea->update(['estado' => 'borrador']);

        $this->modificar(['titulo' => 'Otra barra'])->assertOk()->assertJsonPath('data.estado', 'borrador');
    }

    /**
     * La categoría se borra justo después de actualizar la tarea, así que la clave ajena hace
     * fallar el guardado de las categorías.
     */
    public function test_si_fallan_las_categorias_no_cambia_la_tarea(): void
    {
        $blusa = Categoria::factory()->create();
        Tarea::updated(fn () => $blusa->delete());

        $this->modificar(['titulo' => 'Otra barra', 'categoria_ids' => [$blusa->id]])->assertServerError();

        $this->assertSame('Barra de la txosna', $this->tarea->fresh()->titulo);
    }

    public function test_ampliar_las_plazas_promociona_a_la_lista_de_espera(): void
    {
        $this->tarea->update(['plazas_maximas' => 2]);
        $this->inscribir([]);
        $this->inscribir([]);
        $enEspera = [$this->inscribir([], 'en_espera'), $this->inscribir([], 'en_espera'), $this->inscribir([], 'en_espera')];

        $this->modificar(['plazas_maximas' => 4])
            ->assertOk()
            ->assertJsonPath('data.plazas_ocupadas', 4)
            ->assertJsonPath('data.en_espera', 1);

        $this->assertSame(['confirmada', 'confirmada', 'en_espera'], array_map(
            fn (Usuario $miembro) => $miembro->inscripciones()->sole()->estado->value,
            $enEspera,
        ));
        $this->assertDatabaseCount('historial_acciones', 0);
    }

    /** El solapamiento se comprueba con el horario que se guarda, no con el anterior. */
    public function test_al_ampliar_y_cambiar_el_horario_cuenta_el_nuevo(): void
    {
        $this->tarea->update(['plazas_maximas' => 2]);
        $miembro = $this->inscribir([], 'en_espera');
        $otra = Tarea::factory()->create([
            'estado' => 'publicada',
            'inicio' => '2027-08-05 14:00:00',
            'fin' => '2027-08-05 16:00:00',
            'limite_inscripcion' => '2027-08-04 20:00:00',
            'limite_cancelacion' => '2027-08-05 08:00:00',
        ]);
        Inscripcion::factory()->para($otra, $miembro)->create();

        $this->modificar(['fin' => '2027-08-05T15:00:00+02:00', 'plazas_maximas' => 4])->assertOk()->assertJsonPath('data.en_espera', 1);
    }

    /** Puede haber una plaza libre y alguien en espera, si se le saltó por un solapamiento. */
    public function test_sin_ampliar_las_plazas_no_promociona(): void
    {
        $this->inscribir([], 'en_espera');

        $this->modificar(['titulo' => 'Otra barra'])->assertOk()->assertJsonPath('data.en_espera', 1);
        $this->modificar(['plazas_maximas' => 5])->assertOk()->assertJsonPath('data.en_espera', 1);
    }

    public function test_una_tarea_eliminada_o_que_no_existe_responde_404(): void
    {
        $this->tarea->delete();

        $this->modificar(['titulo' => 'Otra barra'])->assertNotFound();
        $this->patchJson('/api/admin/tareas/9999', [])->assertNotFound();
    }

    public function test_un_miembro_recibe_403(): void
    {
        $this->actingAs(Usuario::factory()->create())
            ->patchJson("/api/admin/tareas/{$this->tarea->id}", ['titulo' => 'Otra barra'])
            ->assertForbidden();

        $this->assertSame('Barra de la txosna', $this->tarea->fresh()->titulo);
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->patchJson("/api/admin/tareas/{$this->tarea->id}", ['titulo' => 'Otra barra'])->assertUnauthorized();
    }

    /** @param  array<string, mixed>  $cambios */
    private function modificar(array $cambios): TestResponse
    {
        return $this->actingAs($this->administrador)->patchJson("/api/admin/tareas/{$this->tarea->id}", $cambios);
    }

    /** @param  array<string, mixed>  $datos */
    private function inscribir(array $datos, string $estado = 'confirmada'): Usuario
    {
        $miembro = Usuario::factory()->create($datos);
        $inscripcion = Inscripcion::factory()->para($this->tarea, $miembro);

        match ($estado) {
            'confirmada' => $inscripcion->create(),
            'en_espera' => $inscripcion->enEspera()->create(),
            'cancelada' => $inscripcion->cancelada()->create(),
        };

        return $miembro;
    }

    /**
     * La tarea tal como está en la base de datos.
     *
     * @return array<string, mixed>
     */
    private function fila(): array
    {
        return Arr::except((array) Tarea::query()->toBase()->find($this->tarea->id), 'updated_at');
    }

    /** @param  list<int>  $ids */
    private function assertCategorias(array $ids): void
    {
        $this->assertEqualsCanonicalizing($ids, $this->tarea->categoriasPermitidas()->pluck('categorias.id')->all());
    }
}
