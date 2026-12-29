<?php

namespace Tests\Feature\Catalogo;

use App\Models\TipoTarea;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * GET /api/tipos-tarea (listarTiposTarea): orden, campos, sin paginación y acceso.
 */
class ListarTiposTareaTest extends TestCase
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
    public function test_devuelve_los_tipos_ordenados_por_nombre(): void
    {
        /* En minúsculas y sin tildes: SQLite y MySQL los ordenan igual. */
        $montaje = TipoTarea::factory()->create(['nombre' => 'montaje']);
        $barra = TipoTarea::factory()->create(['nombre' => 'barra']);
        $limpieza = TipoTarea::factory()->create(['nombre' => 'limpieza']);

        $this->actingAs(Usuario::factory()->create())
            ->getJson('/api/tipos-tarea')
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    ['id' => $barra->id, 'nombre' => 'barra'],
                    ['id' => $limpieza->id, 'nombre' => 'limpieza'],
                    ['id' => $montaje->id, 'nombre' => 'montaje'],
                ],
            ]);
    }

    /**
     * Más tipos que el tamaño de página por defecto de Laravel (15).
     */
    public function test_no_pagina(): void
    {
        TipoTarea::factory()->count(20)->create();

        $this->actingAs(Usuario::factory()->create())
            ->getJson('/api/tipos-tarea')
            ->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonMissingPath('links')
            ->assertJsonMissingPath('meta');
    }

    public function test_un_miembro_puede_listarlos(): void
    {
        $this->actingAs(Usuario::factory()->create())
            ->getJson('/api/tipos-tarea')
            ->assertOk();
    }

    public function test_un_administrador_puede_listarlos(): void
    {
        $this->actingAs(Usuario::factory()->administrador()->create())
            ->getJson('/api/tipos-tarea')
            ->assertOk();
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->getJson('/api/tipos-tarea')->assertUnauthorized();
    }
}
