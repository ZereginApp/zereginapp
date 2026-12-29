<?php

namespace Tests\Feature\Catalogo;

use App\Models\Categoria;
use App\Models\Tarea;
use App\Models\TipoTarea;
use App\Models\Usuario;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * crearTipoTarea, modificarTipoTarea y eliminarTipoTarea: validación, unicidad
 * sin distinguir mayúsculas, tipos en uso y acceso.
 */
class GestionarTiposTareaTest extends TestCase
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

    public function test_crea_un_tipo(): void
    {
        $respuesta = $this->actingAs($this->administrador)
            ->postJson('/api/admin/tipos-tarea', ['nombre' => 'barra']);

        $respuesta->assertCreated()
            ->assertExactJson(['data' => ['id' => $respuesta->json('data.id'), 'nombre' => 'barra']]);
        $this->assertDatabaseHas('tipos_tarea', ['nombre' => 'barra']);
    }

    public function test_renombra_un_tipo(): void
    {
        $tipo = TipoTarea::factory()->create(['nombre' => 'barra']);

        $this->actingAs($this->administrador)
            ->patchJson("/api/admin/tipos-tarea/{$tipo->id}", ['nombre' => 'montaje'])
            ->assertOk()
            ->assertExactJson(['data' => ['id' => $tipo->id, 'nombre' => 'montaje']]);
        $this->assertDatabaseHas('tipos_tarea', ['id' => $tipo->id, 'nombre' => 'montaje']);
    }

    public function test_al_renombrar_puede_repetir_su_propio_nombre_aunque_cambie_las_mayusculas(): void
    {
        $tipo = TipoTarea::factory()->create(['nombre' => 'barra']);

        $this->actingAs($this->administrador)
            ->patchJson("/api/admin/tipos-tarea/{$tipo->id}", ['nombre' => 'Barra'])
            ->assertOk()
            ->assertJsonPath('data.nombre', 'Barra');
    }

    public function test_elimina_un_tipo_sin_uso(): void
    {
        $tipo = TipoTarea::factory()->create();

        $this->actingAs($this->administrador)
            ->deleteJson("/api/admin/tipos-tarea/{$tipo->id}")
            ->assertNoContent();
        $this->assertDatabaseMissing('tipos_tarea', ['id' => $tipo->id]);
    }

    /** @param array<string, mixed> $datos */
    #[DataProvider('datosNoValidos')]
    public function test_valida_el_nombre(array $datos): void
    {
        $this->actingAs($this->administrador)
            ->postJson('/api/admin/tipos-tarea', $datos)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nombre']);
    }

    /**
     * Cada caso: los datos enviados, que deben dar error en "nombre".
     *
     * @return array<string, array{array<string, mixed>}>
     */
    public static function datosNoValidos(): array
    {
        return [
            'sin nombre' => [[]],
            'nombre vacío' => [['nombre' => '']],
            'nombre de 101 caracteres' => [['nombre' => Str::repeat('a', 101)]],
        ];
    }

    /**
     * La regla compara en minúsculas: SQLite distingue mayúsculas y MySQL no. Los espacios los
     * quita TrimStrings.
     */
    #[DataProvider('nombresRepetidos')]
    public function test_no_crea_un_tipo_con_un_nombre_repetido(string $nombre): void
    {
        TipoTarea::factory()->create(['nombre' => 'Barra']);

        $this->actingAs($this->administrador)
            ->postJson('/api/admin/tipos-tarea', ['nombre' => $nombre])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nombre' => 'El campo nombre ya ha sido registrado.']);
        $this->assertDatabaseCount('tipos_tarea', 1);
    }

    /** @return array<string, array{string}> */
    public static function nombresRepetidos(): array
    {
        return [
            'igual' => ['Barra'],
            'en minúsculas' => ['barra'],
            'con espacios' => [' barra '],
        ];
    }

    public function test_no_renombra_con_el_nombre_de_otro_tipo(): void
    {
        TipoTarea::factory()->create(['nombre' => 'barra']);
        $montaje = TipoTarea::factory()->create(['nombre' => 'montaje']);

        $this->actingAs($this->administrador)
            ->patchJson("/api/admin/tipos-tarea/{$montaje->id}", ['nombre' => 'BARRA'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nombre']);
        $this->assertDatabaseHas('tipos_tarea', ['id' => $montaje->id, 'nombre' => 'montaje']);
    }

    /**
     * Cada catálogo tiene su propia unicidad.
     */
    public function test_puede_repetir_el_nombre_de_una_categoria(): void
    {
        Categoria::factory()->create(['nombre' => 'barra']);

        $this->actingAs($this->administrador)
            ->postJson('/api/admin/tipos-tarea', ['nombre' => 'barra'])
            ->assertCreated();
    }

    /**
     * El tipo se comprueba antes de borrar: sin la comprobación, la clave RESTRICT daría un 500.
     *
     * @param  Closure(TipoTarea): mixed  $usar
     */
    #[DataProvider('usos')]
    public function test_no_elimina_un_tipo_en_uso(Closure $usar): void
    {
        $tipo = TipoTarea::factory()->create();
        $usar($tipo);

        $this->actingAs($this->administrador)
            ->deleteJson("/api/admin/tipos-tarea/{$tipo->id}")
            ->assertUnprocessable()
            ->assertJsonPath('codigo', 'tipo_tarea_en_uso');
        $this->assertDatabaseHas('tipos_tarea', ['id' => $tipo->id]);
    }

    /** @return array<string, array{Closure(TipoTarea): mixed}> */
    public static function usos(): array
    {
        return [
            'una tarea' => [fn (TipoTarea $t) => Tarea::factory()->create(['tipo_tarea_id' => $t->id])],
            /* Sin withTrashed() la consulta no la vería. */
            'una tarea eliminada' => [fn (TipoTarea $t) => Tarea::factory()->create(['tipo_tarea_id' => $t->id])->delete()],
        ];
    }

    /** @param array{string, string} $peticion */
    #[DataProvider('peticionesConId')]
    public function test_un_id_que_no_existe_responde_404(array $peticion): void
    {
        [$metodo, $url] = $peticion;

        $this->actingAs($this->administrador)
            ->json($metodo, $url, ['nombre' => 'barra'])
            ->assertNotFound()
            ->assertExactJson(['message' => 'No se ha encontrado el recurso.']);
    }

    /** @return array<string, array{array{string, string}}> */
    public static function peticionesConId(): array
    {
        return [
            'renombrar' => [['PATCH', '/api/admin/tipos-tarea/999']],
            'eliminar' => [['DELETE', '/api/admin/tipos-tarea/999']],
        ];
    }

    /**
     * También con un id que no existe: admin va antes de route model binding (bootstrap/app.php).
     *
     * @param  array{string, string}  $peticion
     */
    #[DataProvider('peticiones')]
    public function test_un_miembro_recibe_403(array $peticion): void
    {
        [$metodo, $url] = $peticion;
        $tipo = TipoTarea::factory()->create(['nombre' => 'barra']);

        $this->actingAs(Usuario::factory()->create())
            ->json($metodo, str_replace('{id}', (string) $tipo->id, $url), ['nombre' => 'montaje'])
            ->assertForbidden();
        $this->assertDatabaseHas('tipos_tarea', ['id' => $tipo->id, 'nombre' => 'barra']);
        $this->assertDatabaseMissing('tipos_tarea', ['nombre' => 'montaje']);
    }

    /** @param array{string, string} $peticion */
    #[DataProvider('peticiones')]
    public function test_sin_sesion_responde_401(array $peticion): void
    {
        [$metodo, $url] = $peticion;

        $this->json($metodo, str_replace('{id}', '1', $url), ['nombre' => 'montaje'])
            ->assertUnauthorized();
    }

    /**
     * Las tres operaciones; {id} se sustituye por el tipo de la prueba.
     *
     * @return array<string, array{array{string, string}}>
     */
    public static function peticiones(): array
    {
        return [
            'crear' => [['POST', '/api/admin/tipos-tarea']],
            'renombrar' => [['PATCH', '/api/admin/tipos-tarea/{id}']],
            'eliminar' => [['DELETE', '/api/admin/tipos-tarea/{id}']],
            'renombrar un id que no existe' => [['PATCH', '/api/admin/tipos-tarea/999']],
            'eliminar un id que no existe' => [['DELETE', '/api/admin/tipos-tarea/999']],
        ];
    }
}
