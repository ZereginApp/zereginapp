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
 * crearCategoria, modificarCategoria y eliminarCategoria: validación, unicidad
 * sin distinguir mayúsculas, categorías en uso y acceso.
 */
class GestionarCategoriasTest extends TestCase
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

    public function test_crea_una_categoria(): void
    {
        $respuesta = $this->actingAs($this->administrador)
            ->postJson('/api/admin/categorias', ['nombre' => 'gaitero']);

        $respuesta->assertCreated()
            ->assertExactJson(['data' => ['id' => $respuesta->json('data.id'), 'nombre' => 'gaitero']]);
        $this->assertDatabaseHas('categorias', ['nombre' => 'gaitero']);
    }

    public function test_renombra_una_categoria(): void
    {
        $categoria = Categoria::factory()->create(['nombre' => 'gaitero']);

        $this->actingAs($this->administrador)
            ->patchJson("/api/admin/categorias/{$categoria->id}", ['nombre' => 'txistulari'])
            ->assertOk()
            ->assertExactJson(['data' => ['id' => $categoria->id, 'nombre' => 'txistulari']]);
        $this->assertDatabaseHas('categorias', ['id' => $categoria->id, 'nombre' => 'txistulari']);
    }

    public function test_al_renombrar_puede_repetir_su_propio_nombre_aunque_cambie_las_mayusculas(): void
    {
        $categoria = Categoria::factory()->create(['nombre' => 'blusa']);

        $this->actingAs($this->administrador)
            ->patchJson("/api/admin/categorias/{$categoria->id}", ['nombre' => 'Blusa'])
            ->assertOk()
            ->assertJsonPath('data.nombre', 'Blusa');
    }

    public function test_elimina_una_categoria_sin_uso(): void
    {
        $categoria = Categoria::factory()->create();

        $this->actingAs($this->administrador)
            ->deleteJson("/api/admin/categorias/{$categoria->id}")
            ->assertNoContent();
        $this->assertDatabaseMissing('categorias', ['id' => $categoria->id]);
    }

    /** @param array<string, mixed> $datos */
    #[DataProvider('datosNoValidos')]
    public function test_valida_el_nombre(array $datos): void
    {
        $this->actingAs($this->administrador)
            ->postJson('/api/admin/categorias', $datos)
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
    public function test_no_crea_una_categoria_con_un_nombre_repetido(string $nombre): void
    {
        Categoria::factory()->create(['nombre' => 'Blusa']);

        $this->actingAs($this->administrador)
            ->postJson('/api/admin/categorias', ['nombre' => $nombre])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nombre' => 'El campo nombre ya ha sido registrado.']);

        /* «Blusa» y la categoría que UsuarioFactory crea para el administrador. */
        $this->assertDatabaseCount('categorias', 2);
    }

    /** @return array<string, array{string}> */
    public static function nombresRepetidos(): array
    {
        return [
            'igual' => ['Blusa'],
            'en minúsculas' => ['blusa'],
            'con espacios' => [' blusa '],
        ];
    }

    public function test_no_renombra_con_el_nombre_de_otra_categoria(): void
    {
        Categoria::factory()->create(['nombre' => 'blusa']);
        $neska = Categoria::factory()->create(['nombre' => 'neska']);

        $this->actingAs($this->administrador)
            ->patchJson("/api/admin/categorias/{$neska->id}", ['nombre' => 'BLUSA'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nombre']);
        $this->assertDatabaseHas('categorias', ['id' => $neska->id, 'nombre' => 'neska']);
    }

    /**
     * Cada catálogo tiene su propia unicidad.
     */
    public function test_puede_repetir_el_nombre_de_un_tipo_de_tarea(): void
    {
        TipoTarea::factory()->create(['nombre' => 'blusa']);

        $this->actingAs($this->administrador)
            ->postJson('/api/admin/categorias', ['nombre' => 'blusa'])
            ->assertCreated();
    }

    /**
     * La categoría se comprueba antes de borrar: sin la comprobación, la clave RESTRICT daría
     * un 500.
     *
     * @param  Closure(Categoria): mixed  $usar
     */
    #[DataProvider('usos')]
    public function test_no_elimina_una_categoria_en_uso(Closure $usar): void
    {
        $categoria = Categoria::factory()->create();
        $usar($categoria);

        $this->actingAs($this->administrador)
            ->deleteJson("/api/admin/categorias/{$categoria->id}")
            ->assertUnprocessable()
            ->assertJsonPath('codigo', 'categoria_en_uso');
        $this->assertDatabaseHas('categorias', ['id' => $categoria->id]);
    }

    /** @return array<string, array{Closure(Categoria): mixed}> */
    public static function usos(): array
    {
        return [
            'un miembro' => [fn (Categoria $c) => Usuario::factory()->enCategoria($c)->create()],
            'un miembro de baja' => [fn (Categoria $c) => Usuario::factory()->enCategoria($c)->deBaja()->create()],
            'una tarea' => [fn (Categoria $c) => Tarea::factory()->create()->categoriasPermitidas()->attach($c)],
            'una tarea eliminada' => [function (Categoria $c) {
                $tarea = Tarea::factory()->create();
                $tarea->categoriasPermitidas()->attach($c);
                $tarea->delete();
            }],
        ];
    }

    /** @param array{string, string} $peticion */
    #[DataProvider('peticionesConId')]
    public function test_un_id_que_no_existe_responde_404(array $peticion): void
    {
        [$metodo, $url] = $peticion;

        $this->actingAs($this->administrador)
            ->json($metodo, $url, ['nombre' => 'gaitero'])
            ->assertNotFound()
            ->assertExactJson(['message' => 'No se ha encontrado el recurso.']);
    }

    /** @return array<string, array{array{string, string}}> */
    public static function peticionesConId(): array
    {
        return [
            'renombrar' => [['PATCH', '/api/admin/categorias/999']],
            'eliminar' => [['DELETE', '/api/admin/categorias/999']],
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
        $categoria = Categoria::factory()->create(['nombre' => 'gaitero']);

        $this->actingAs(Usuario::factory()->create())
            ->json($metodo, str_replace('{id}', (string) $categoria->id, $url), ['nombre' => 'txistulari'])
            ->assertForbidden();
        $this->assertDatabaseHas('categorias', ['id' => $categoria->id, 'nombre' => 'gaitero']);
        $this->assertDatabaseMissing('categorias', ['nombre' => 'txistulari']);
    }

    /**
     * activo va antes de route model binding (bootstrap/app.php): pierde la sesión (401) en
     * vez de recibir un 404.
     */
    public function test_un_administrador_de_baja_con_un_id_que_no_existe_recibe_401(): void
    {
        $this->actingAs(Usuario::factory()->administrador()->deBaja()->create())
            ->deleteJson('/api/admin/categorias/999')
            ->assertUnauthorized();
        $this->assertGuest('web');
    }

    /** @param array{string, string} $peticion */
    #[DataProvider('peticiones')]
    public function test_sin_sesion_responde_401(array $peticion): void
    {
        [$metodo, $url] = $peticion;

        $this->json($metodo, str_replace('{id}', '1', $url), ['nombre' => 'txistulari'])
            ->assertUnauthorized();
    }

    /**
     * Las tres operaciones; {id} se sustituye por la categoría de la prueba.
     *
     * @return array<string, array{array{string, string}}>
     */
    public static function peticiones(): array
    {
        return [
            'crear' => [['POST', '/api/admin/categorias']],
            'renombrar' => [['PATCH', '/api/admin/categorias/{id}']],
            'eliminar' => [['DELETE', '/api/admin/categorias/{id}']],
            'renombrar un id que no existe' => [['PATCH', '/api/admin/categorias/999']],
            'eliminar un id que no existe' => [['DELETE', '/api/admin/categorias/999']],
        ];
    }
}
