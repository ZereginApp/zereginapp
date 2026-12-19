<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Comprobaciones generales de la aplicación, independientes de cualquier funcionalidad.
 */
class AplicacionTest extends TestCase
{
    /**
     * /up es la ruta de salud de Laravel: responde 200 si la aplicación arranca.
     */
    public function test_la_aplicacion_arranca_correctamente(): void
    {
        $response = $this->get('/up');

        $response->assertStatus(200);
    }

    /**
     * Cualquier error de /api se devuelve en JSON, nunca en HTML (shouldRenderJsonWhen
     * en bootstrap/app.php), aunque la petición no lleve Accept: application/json.
     */
    public function test_las_rutas_desconocidas_de_la_api_responden_en_json(): void
    {
        $response = $this->get('/api/ruta-inexistente');

        $response->assertNotFound()->assertHeader('Content-Type', 'application/json');
    }
}
