<?php

namespace Tests\Feature\Miembros;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Mutator de Usuario: el email se guarda en minúsculas aunque no llegue por un FormRequest
 * (seeder, factories, tinker).
 */
class EmailEnMinusculasTest extends TestCase
{
    use RefreshDatabase;

    public function test_al_crear_guarda_el_email_en_minusculas(): void
    {
        $usuario = Usuario::factory()->create(['email' => 'Ane@Cuadrilla.TEST']);

        $this->assertSame('ane@cuadrilla.test', $usuario->email);
        $this->assertDatabaseHas('usuarios', ['id' => $usuario->id, 'email' => 'ane@cuadrilla.test']);
    }

    public function test_al_modificar_guarda_el_email_en_minusculas(): void
    {
        $usuario = Usuario::factory()->create();

        $usuario->update(['email' => 'Jon@Cuadrilla.TEST']);

        $this->assertDatabaseHas('usuarios', ['id' => $usuario->id, 'email' => 'jon@cuadrilla.test']);
    }
}
