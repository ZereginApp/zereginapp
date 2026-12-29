<?php

namespace Tests\Feature\Catalogo;

use App\Models\Categoria;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * GET /api/categorias (listarCategorias): orden, campos, sin paginación y acceso.
 */
class ListarCategoriasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        /* Sin un Origin de SANCTUM_STATEFUL_DOMAINS, Sanctum no abre la sesión. */
        $this->withHeader('Origin', 'http://localhost:4200');
    }

    /**
     * assertExactJson() comprueba también la lista blanca y que no hay links ni meta.
     */
    public function test_devuelve_las_categorias_ordenadas_por_nombre(): void
    {
        /* En minúsculas y sin tildes: SQLite y MySQL las ordenan igual. */
        $neska = Categoria::factory()->create(['nombre' => 'neska']);
        $blusa = Categoria::factory()->create(['nombre' => 'blusa']);
        $gaitero = Categoria::factory()->create(['nombre' => 'gaitero']);

        /* Con una categoría existente: la factory crearía otra. */
        $usuario = Usuario::factory()->enCategoria($blusa)->create();

        $this->actingAs($usuario)
            ->getJson('/api/categorias')
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    ['id' => $blusa->id, 'nombre' => 'blusa'],
                    ['id' => $gaitero->id, 'nombre' => 'gaitero'],
                    ['id' => $neska->id, 'nombre' => 'neska'],
                ],
            ]);
    }

    /**
     * Más categorías que el tamaño de página por defecto de Laravel (15).
     */
    public function test_no_pagina(): void
    {
        $categorias = Categoria::factory()->count(20)->create();
        $usuario = Usuario::factory()->enCategoria($categorias->first())->create();

        $this->actingAs($usuario)
            ->getJson('/api/categorias')
            ->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonMissingPath('links')
            ->assertJsonMissingPath('meta');
    }

    public function test_un_miembro_puede_listarlas(): void
    {
        $this->actingAs(Usuario::factory()->create())
            ->getJson('/api/categorias')
            ->assertOk();
    }

    public function test_un_administrador_puede_listarlas(): void
    {
        $this->actingAs(Usuario::factory()->administrador()->create())
            ->getJson('/api/categorias')
            ->assertOk();
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->getJson('/api/categorias')->assertUnauthorized();
    }
}
