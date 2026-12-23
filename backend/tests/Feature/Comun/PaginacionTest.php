<?php

namespace Tests\Feature\Comun;

use App\Http\Resources\TipoTareaResource;
use App\Models\Concerns\ConvencionesApi;
use App\Models\TipoTarea;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Las listas paginadas usan la paginación de Laravel, con links, meta y 20 elementos por página.
 */
class PaginacionTest extends TestCase
{
    use RefreshDatabase;

    public function test_una_lista_paginada_tiene_links_meta_y_20_elementos_por_pagina(): void
    {
        TipoTarea::factory()->count(21)->create();

        $respuesta = TestResponse::fromBaseResponse(
            TipoTareaResource::collection(TipoTarea::query()->orderBy('id')->paginate())->response()
        );

        $respuesta->assertJsonCount(20, 'data')
            ->assertJsonStructure(['links' => ['first', 'last', 'prev', 'next'], 'meta' => ['current_page', 'last_page', 'per_page', 'total']])
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.per_page', 20)
            ->assertJsonPath('meta.total', 21);
        $this->assertNotNull($respuesta->json('links.next'));
    }

    /** Recorre app/Models: un modelo nuevo sin el trait hace fallar la prueba. */
    #[DataProvider('modelos')]
    public function test_todos_los_modelos_usan_las_convenciones_de_la_api(string $modelo): void
    {
        $this->assertContains(ConvencionesApi::class, class_uses_recursive($modelo));
        $this->assertSame(20, (new $modelo)->getPerPage());
    }

    /** @return array<string, array{class-string}> */
    public static function modelos(): array
    {
        $modelos = [];
        foreach (glob(dirname(__DIR__, 3).'/app/Models/*.php') as $archivo) {
            $nombre = basename($archivo, '.php');
            $modelos[$nombre] = ["App\\Models\\{$nombre}"];
        }

        return $modelos;
    }
}
