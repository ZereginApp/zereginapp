<?php

namespace Tests\Feature\Inscripciones;

use App\Models\Inscripcion;
use App\Models\Tarea;
use App\Models\Usuario;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Dos peticiones de inscripción a la vez (RF05.5), cada una en su propio proceso y con su propia
 * conexión. Solo en MySQL, porque SQLite no bloquea filas.
 *
 * No usa RefreshDatabase: los otros procesos no verían los datos de una transacción sin confirmar.
 */
class InscripcionesSimultaneasTest extends TestCase
{
    use DatabaseTruncation;

    /** Se ejecuta antes de preparar la base de datos. */
    protected function beforeTruncatingDatabase(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('El bloqueo de filas solo existe en MySQL.');
        }
    }

    /** Los datos quedan guardados: así, la siguiente clase de pruebas vuelve a crear las tablas. */
    public static function tearDownAfterClass(): void
    {
        RefreshDatabaseState::$migrated = false;

        parent::tearDownAfterClass();
    }

    /** @param  list<string>  $esperado */
    #[DataProvider('listaDeEspera')]
    public function test_dos_miembros_que_piden_la_ultima_plaza_no_quedan_los_dos_confirmados(bool $admiteListaEspera, array $esperado): void
    {
        $tarea = Tarea::factory()->create([
            'estado' => 'publicada',
            'plazas_minimas' => 1,
            'plazas_maximas' => 1,
            'admite_lista_espera' => $admiteListaEspera,
        ]);
        [$uno, $otro] = Usuario::factory()->count(2)->create();

        $resultados = $this->aLaVez([[$uno, $tarea], [$otro, $tarea]]);

        $this->assertEqualsCanonicalizing($esperado, $resultados);
        $this->assertSame(1, $tarea->inscripciones()->where('estado', 'confirmada')->count());
    }

    /** @return array<string, array{bool, list<string>}> */
    public static function listaDeEspera(): array
    {
        return [
            'con lista de espera' => [true, ['confirmada', 'en_espera']],
            'sin lista de espera' => [false, ['confirmada', 'sin_plazas']],
        ];
    }

    public function test_un_miembro_no_queda_confirmado_en_dos_tareas_que_se_solapan(): void
    {
        $una = Tarea::factory()->create(['estado' => 'publicada']);
        $otra = Tarea::factory()->create([
            'estado' => 'publicada',
            ...$una->only(['inicio', 'fin', 'limite_inscripcion', 'limite_cancelacion']),
        ]);
        $miembro = Usuario::factory()->create();

        $resultados = $this->aLaVez([[$miembro, $una], [$miembro, $otra]]);

        $this->assertEqualsCanonicalizing(['confirmada', 'solapamiento'], $resultados);
        $this->assertSame(1, $miembro->inscripciones()->count());
    }

    /** Gane quien gane: las dos rutas bloquean la misma fila de la tarea. */
    public function test_un_administrador_y_un_miembro_que_piden_la_ultima_plaza_no_quedan_los_dos_confirmados(): void
    {
        $tarea = Tarea::factory()->create([
            'estado' => 'publicada',
            'plazas_minimas' => 1,
            'plazas_maximas' => 1,
            'admite_lista_espera' => true,
        ]);
        [$miembro, $anadido] = Usuario::factory()->count(2)->create();
        $administrador = Usuario::factory()->administrador()->create();

        $resultados = $this->aLaVez([[$miembro, $tarea], [$administrador, $tarea, $anadido]]);

        $this->assertEqualsCanonicalizing(['confirmada', 'en_espera'], $resultados);
        $this->assertSame(1, $tarea->inscripciones()->where('estado', 'confirmada')->count());
    }

    /**
     * Envía cada petición desde un proceso distinto, todas a la vez. Con un tercer elemento, el
     * primero es un administrador que añade a ese miembro; sin él, el usuario se inscribe.
     *
     * @param  list<array{0: Usuario, 1: Tarea, 2?: Usuario}>  $peticiones
     * @return list<string> De cada una, el estado de la inscripción o los motivos del rechazo.
     */
    private function aLaVez(array $peticiones): array
    {
        return Concurrency::driver('process')->run(array_map(
            fn (array $peticion) => self::peticion($peticion[0]->id, $peticion[1]->id, ($peticion[2] ?? null)?->id),
            $peticiones,
        ));
    }

    private static function peticion(int $usuarioId, int $tareaId, ?int $anadidoId): \Closure
    {
        return static function () use ($usuarioId, $tareaId, $anadidoId): string {
            /* Una pausa entre comprobar las reglas y guardar: sin los bloqueos, da tiempo a que la
            otra petición cuente las mismas plazas, y la prueba falla siempre, no solo a veces. */
            Inscripcion::saving(static function (): void {
                sleep(2);
            });

            Auth::guard('web')->setUser(Usuario::findOrFail($usuarioId));

            $respuesta = app(Kernel::class)->handle(Request::create(
                $anadidoId === null ? "/api/tareas/{$tareaId}/inscripcion" : "/api/admin/tareas/{$tareaId}/participantes",
                'POST',
                $anadidoId === null ? [] : ['usuario_id' => $anadidoId, 'motivo' => 'Falta gente.'],
                server: ['HTTP_ACCEPT' => 'application/json'],
            ));
            $datos = json_decode($respuesta->getContent(), true);

            return match ($respuesta->getStatusCode()) {
                201 => $datos['data']['estado'],
                422 => $datos['codigo'] ?? implode(', ', array_column($datos['motivos'] ?? [], 'codigo')),
                default => $respuesta->getStatusCode().': '.$respuesta->getContent(),
            };
        };
    }
}
