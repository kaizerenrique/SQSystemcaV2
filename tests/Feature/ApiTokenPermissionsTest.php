<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Jetstream\Features;
use Laravel\Jetstream\Http\Livewire\ApiTokenManager;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ApiTokenPermissionsTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role): User
    {
        Role::findOrCreate($role, 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_api_tokens_page_is_only_available_to_administrators(): void
    {
        if (! Features::hasApiFeatures()) {
            $this->markTestSkipped('API support is not enabled.');
        }

        $this->actingAs($this->userWithRole('Administrador'))
            ->get('/user/api-tokens')
            ->assertOk();

        $this->actingAs($this->userWithRole('Usuario'))
            ->get('/user/api-tokens')
            ->assertForbidden();

        $this->actingAs($this->userWithRole('Laboratorio'))
            ->get('/user/api-tokens')
            ->assertForbidden();
    }

    public function test_api_tokens_link_is_hidden_for_non_administrators(): void
    {
        $this->actingAs($this->userWithRole('Administrador'))
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Tokens de API');

        $this->actingAs($this->userWithRole('Usuario'))
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Tokens de API');
    }

    public function test_api_token_permissions_can_be_updated(): void
    {
        if (! Features::hasApiFeatures()) {
            $this->markTestSkipped('API support is not enabled.');
        }

        $this->actingAs($user = User::factory()->withPersonalTeam()->create());

        $token = $user->tokens()->create([
            'name' => 'Test Token',
            'token' => Str::random(40),
            'abilities' => ['create', 'read'],
        ]);

        Livewire::test(ApiTokenManager::class)
            ->set(['managingPermissionsFor' => $token])
            ->set(['updateApiTokenForm' => [
                'permissions' => [
                    'delete',
                    'missing-permission',
                ],
            ]])
            ->call('updateApiToken');

        $this->assertTrue($user->fresh()->tokens->first()->can('delete'));
        $this->assertFalse($user->fresh()->tokens->first()->can('read'));
        $this->assertFalse($user->fresh()->tokens->first()->can('missing-permission'));
    }
}
