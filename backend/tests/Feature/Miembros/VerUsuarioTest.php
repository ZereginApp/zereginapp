<?php

namespace Tests\Feature\Miembros;

use App\Models\Categoria;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * GET /api/admin/usuarios/{usuario} (obtenerUsuario): esquema, miembros de baja, 404 y acceso.
 */
class VerUsuarioTest extends TestCase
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

    public function test_devuelve_el_miembro_con_el_esquema_usuario(): void
    {
        $this->travelTo(Carbon::parse('2027-01-15 10:00:00'));
        $categoria = Categoria::factory()->create(['nombre' => 'Blusa']);
        $miembro = Usuario::factory()->enCategoria($categoria)->create([
            'nombre' => 'Jon',
            'apellidos' => 'Alonso',
            'email' => 'jon@example.com',
            'anio_ingreso' => 2020,
        ]);

        $this->actingAs($this->administrador)
            ->getJson("/api/admin/usuarios/{$miembro->id}")
            ->assertOk()
            ->assertExactJson(['data' => [
                'id' => $miembro->id,
                'nombre' => 'Jon',
                'apellidos' => 'Alonso',
                'email' => 'jon@example.com',
                'rol' => 'miembro',
                'categoria' => ['id' => $categoria->id, 'nombre' => 'Blusa'],
                'anio_ingreso' => 2020,
                'antiguedad' => 7,
                'fecha_baja' => null,
                'created_at' => '2027-01-15T10:00:00+01:00',
            ]]);
    }

    public function test_devuelve_tambien_a_un_miembro_de_baja(): void
    {
        $miembro = Usuario::factory()->create(['fecha_baja' => '2027-08-05 10:00:00']);

        $this->actingAs($this->administrador)
            ->getJson("/api/admin/usuarios/{$miembro->id}")
            ->assertOk()
            ->assertJsonPath('data.fecha_baja', '2027-08-05T10:00:00+02:00');
    }

    public function test_un_id_que_no_existe_responde_404(): void
    {
        $this->actingAs($this->administrador)
            ->getJson('/api/admin/usuarios/9999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'No se ha encontrado el recurso.']);
    }

    public function test_un_miembro_recibe_403(): void
    {
        $miembro = Usuario::factory()->create();

        $this->actingAs($miembro)
            ->getJson("/api/admin/usuarios/{$miembro->id}")
            ->assertForbidden();
    }

    /** El rol se comprueba antes de buscar el miembro: no revela qué ids existen. */
    public function test_un_miembro_recibe_403_tambien_con_un_id_que_no_existe(): void
    {
        $this->actingAs(Usuario::factory()->create())
            ->getJson('/api/admin/usuarios/9999')
            ->assertForbidden();
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->getJson("/api/admin/usuarios/{$this->administrador->id}")->assertUnauthorized();
    }
}
