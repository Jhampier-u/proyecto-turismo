<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    /**
     * El perfil traía de Breeze «Delete Account», que dejaba a cualquiera
     * borrar su propia cuenta: también al último admin, o a un jefe con zonas
     * que se quedaban sin nadie que validara. UserController::destroy ya
     * impedía que el admin se borrara a sí mismo, pero el perfil se saltaba
     * esa protección. Las cuentas las gestiona el admin; el perfil ya no
     * borra.
     */
    public function test_nadie_puede_borrar_su_cuenta_desde_el_perfil(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->delete('/profile', ['password' => 'password'])
            ->assertStatus(405);

        $this->assertNotNull($user->fresh());
        $this->assertAuthenticatedAs($user);
    }

    public function test_el_perfil_no_ofrece_borrar_la_cuenta(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/profile')
            ->assertOk()
            ->assertDontSee('Delete Account');
    }
}
