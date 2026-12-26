<?php

namespace Tests\Feature\Miembros;

use App\Models\Categoria;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * GET /api/admin/usuarios (listarUsuarios): paginación, orden, bajas, búsqueda, esquema y acceso.
 *
 * El administrador que hace la petición también es un miembro y sale en la lista: se llama
 * Itziar Zuazo, para quedar al final del orden y no coincidir con ninguna búsqueda. Los nombres
 * van sin tildes y con la inicial en mayúscula, porque SQLite ordena y compara byte a byte.
 */
class ListarUsuariosTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $administrador;

    protected function setUp(): void
    {
        parent::setUp();

        /* Sin un Origin de SANCTUM_STATEFUL_DOMAINS, Sanctum no abre la sesión. */
        $this->withHeader('Origin', 'http://localhost:4200');

        $this->administrador = Usuario::factory()->administrador()->create([
            'nombre' => 'Itziar',
            'apellidos' => 'Zuazo',
            'email' => 'izuazo@example.com',
        ]);
    }

    public function test_pagina_de_20_en_20(): void
    {
        /* 20 más el administrador. */
        Usuario::factory()->count(20)->create();

        $this->actingAs($this->administrador)
            ->getJson('/api/admin/usuarios')
            ->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta.per_page', 20)
            ->assertJsonPath('meta.total', 21)
            ->assertJsonPath('meta.last_page', 2);
    }

    public function test_los_enlaces_conservan_la_busqueda_y_las_bajas(): void
    {
        Usuario::factory()->count(21)->create(['nombre' => 'Marta']);

        $respuesta = $this->actingAs($this->administrador)
            ->getJson('/api/admin/usuarios?buscar=marta&incluir_bajas=true')
            ->assertOk()
            ->assertJsonPath('meta.total', 21);

        $siguiente = $respuesta->json('links.next');
        $this->assertStringContainsString('buscar=marta', $siguiente);
        $this->assertStringContainsString('incluir_bajas=true', $siguiente);
        $this->assertStringContainsString('page=2', $siguiente);
    }

    public function test_ordena_por_apellidos_despues_por_nombre_y_despues_por_id(): void
    {
        $jon = Usuario::factory()->create(['apellidos' => 'Etxeberria', 'nombre' => 'Jon']);
        $miren = Usuario::factory()->create(['apellidos' => 'Alonso', 'nombre' => 'Miren']);
        $ane = Usuario::factory()->create(['apellidos' => 'Etxeberria', 'nombre' => 'Ane']);
        /* Se llama igual que Miren: va detrás porque se ha creado después. SQLite ya devuelve los
        empates por orden de inserción, así que aquí no se detectaría que falta el desempate por id;
        en MySQL ese orden no está garantizado. */
        $otraMiren = Usuario::factory()->create(['apellidos' => 'Alonso', 'nombre' => 'Miren']);

        $respuesta = $this->actingAs($this->administrador)->getJson('/api/admin/usuarios')->assertOk();

        $this->assertSame(
            [$miren->id, $otraMiren->id, $ane->id, $jon->id, $this->administrador->id],
            array_column($respuesta->json('data'), 'id'),
        );
    }

    public function test_devuelve_cada_miembro_con_el_esquema_usuario(): void
    {
        $this->travelTo(Carbon::parse('2027-01-15 10:00:00'));
        $categoria = Categoria::factory()->create(['nombre' => 'Neska']);
        $miembro = Usuario::factory()->enCategoria($categoria)->create([
            'nombre' => 'Ane',
            'apellidos' => 'Alonso',
            'email' => 'ane@example.com',
            'anio_ingreso' => 2015,
        ]);

        $this->actingAs($this->administrador)
            ->getJson('/api/admin/usuarios')
            ->assertOk()
            ->assertJsonPath('data.0', [
                'id' => $miembro->id,
                'nombre' => 'Ane',
                'apellidos' => 'Alonso',
                'email' => 'ane@example.com',
                'rol' => 'miembro',
                'categoria' => ['id' => $categoria->id, 'nombre' => 'Neska'],
                'anio_ingreso' => 2015,
                'antiguedad' => 12,
                'fecha_baja' => null,
                'created_at' => '2027-01-15T10:00:00+01:00',
            ]);
    }

    public function test_por_defecto_solo_muestra_a_los_activos(): void
    {
        $activo = Usuario::factory()->create(['apellidos' => 'Alonso']);
        Usuario::factory()->deBaja()->create();

        $respuesta = $this->actingAs($this->administrador)->getJson('/api/admin/usuarios')->assertOk();

        $this->assertSame([$activo->id, $this->administrador->id], array_column($respuesta->json('data'), 'id'));
    }

    #[DataProvider('valoresIncluirBajas')]
    public function test_incluir_bajas_decide_si_salen_los_de_baja(string $valor, bool $salen): void
    {
        $deBaja = Usuario::factory()->deBaja()->create(['apellidos' => 'Alonso']);

        $ids = array_column(
            $this->actingAs($this->administrador)
                ->getJson("/api/admin/usuarios?incluir_bajas={$valor}")
                ->assertOk()
                ->json('data'),
            'id',
        );

        $this->assertSame($salen, in_array($deBaja->id, $ids, true));
    }

    public static function valoresIncluirBajas(): array
    {
        return [
            'true' => ['true', true],
            '1' => ['1', true],
            'false' => ['false', false],
            '0' => ['0', false],
        ];
    }

    #[DataProvider('parametrosNoValidos')]
    public function test_rechaza_parametros_no_validos(string $consulta, string $campo): void
    {
        $this->actingAs($this->administrador)
            ->getJson("/api/admin/usuarios?{$consulta}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$campo]);
    }

    public static function parametrosNoValidos(): array
    {
        return [
            'incluir_bajas no booleano' => ['incluir_bajas=quizas', 'incluir_bajas'],
            'buscar de 101 caracteres' => ['buscar='.str_repeat('a', 101), 'buscar'],
            'buscar como lista' => ['buscar[]=marta', 'buscar'],
        ];
    }

    /**
     * Sin tildes: en SQLite, «gom» no encontraría «Gómez» (en MySQL sí, por la colación).
     */
    #[DataProvider('busquedas')]
    public function test_busca_en_nombre_apellidos_y_email_sin_distinguir_mayusculas(string $buscar): void
    {
        $marta = Usuario::factory()->create(['nombre' => 'Marta', 'apellidos' => 'Gomez Etxeberria', 'email' => 'urdina@example.com']);
        Usuario::factory()->create(['nombre' => 'Jon', 'apellidos' => 'Alonso', 'email' => 'jon@example.com']);

        $respuesta = $this->actingAs($this->administrador)
            ->getJson('/api/admin/usuarios?buscar='.urlencode($buscar))
            ->assertOk();

        $this->assertSame([$marta->id], array_column($respuesta->json('data'), 'id'));
    }

    public static function busquedas(): array
    {
        return [
            'nombre' => ['mARTA'],
            'parte de los apellidos' => ['ETXEB'],
            'email' => ['URDINA@'],
            'nombre completo' => ['marta gom'],
            'apellido y nombre' => ['gomez marta'],
            'con espacios de más' => ['  marta   gomez  '],
        ];
    }

    /** Cada palabra debe aparecer en el mismo miembro, no basta con que cada una esté en alguno. */
    public function test_no_encuentra_a_nadie_si_una_palabra_no_coincide(): void
    {
        Usuario::factory()->create(['nombre' => 'Marta', 'apellidos' => 'Gomez']);
        Usuario::factory()->create(['nombre' => 'Jon', 'apellidos' => 'Alonso']);

        $this->actingAs($this->administrador)
            ->getJson('/api/admin/usuarios?buscar='.urlencode('marta alonso'))
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_la_busqueda_no_incluye_a_los_de_baja_salvo_que_se_pida(): void
    {
        $marta = Usuario::factory()->deBaja()->create(['nombre' => 'Marta']);

        $this->actingAs($this->administrador)
            ->getJson('/api/admin/usuarios?buscar=marta')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->actingAs($this->administrador)
            ->getJson('/api/admin/usuarios?buscar=marta&incluir_bajas=true')
            ->assertOk()
            ->assertJsonPath('data.0.id', $marta->id);
    }

    /** Sea cual sea el número de miembros, las categorías se cargan en una sola consulta. */
    public function test_carga_las_categorias_en_una_sola_consulta(): void
    {
        Usuario::factory()->count(5)->create();

        $consultas = [];
        DB::listen(function ($consulta) use (&$consultas) {
            $consultas[] = $consulta->sql;
        });

        $this->actingAs($this->administrador)->getJson('/api/admin/usuarios')->assertOk();

        $this->assertCount(1, array_filter($consultas, fn (string $sql) => str_contains($sql, 'categorias')));
    }

    public function test_un_miembro_recibe_403(): void
    {
        $this->actingAs(Usuario::factory()->create())
            ->getJson('/api/admin/usuarios')
            ->assertForbidden();
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->getJson('/api/admin/usuarios')->assertUnauthorized();
    }
}
