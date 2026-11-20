<?php

namespace Tests\Feature;

use App\Livewire\Administracion\EstadisticasWeb;
use App\Models\Persona;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminStatisticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_statistics_page_is_restricted_to_administrators(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/estadisticas')
            ->assertForbidden();
    }

    public function test_statistics_page_shows_aggregated_metrics_to_administrators(): void
    {
        Role::create(['name' => 'Administrador', 'guard_name' => 'web']);
        $menuAdmin = Permission::create(['name' => 'menuAdmin', 'guard_name' => 'web']);
        Permission::create(['name' => 'documentoslab', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->forceFill(['email_verified_at' => now()])->save();
        $admin->assignRole('Administrador');
        $admin->givePermissionTo($menuAdmin);

        $laboratorioUser = User::factory()->create();
        $laboratorioUser->laboratorio()->create([
            'rif' => 'J-12345678-9',
            'nombre' => 'Laboratorio de prueba',
        ]);
        Persona::create([
            'nacionalidad' => 'V',
            'cedula' => 'V12345678',
            'nombres' => 'Paciente',
            'apellidos' => 'Prueba',
            'sexo' => 'Femenino',
        ]);

        Event::dispatch(new Login('web', $admin, false));
        Event::dispatch(new Login('web', $admin, false));
        $this->getJson('/api/usuario/V12345678')->assertOk();

        $this->actingAs($admin)
            ->get('/estadisticas')
            ->assertOk()
            ->assertSee('Laboratorios registrados')
            ->assertSee('Pacientes registrados')
            ->assertSee('Reportes almacenados')
            ->assertSee('Inicios de sesión hoy')
            ->assertSee('Solicitudes API hoy')
            ->assertSee('api/usuario/{cedula}');

        $this->assertDatabaseHas('daily_login_stats', [
            'date' => today()->toDateString(),
            'successful_logins' => 2,
        ]);
        $this->assertDatabaseHas('daily_api_usages', [
            'date' => today()->toDateString(),
            'endpoint' => 'api/usuario/{cedula}',
            'method' => 'GET',
            'request_count' => 1,
        ]);

        Livewire::actingAs($admin)
            ->test(EstadisticasWeb::class)
            ->assertViewHas('dailyStats', fn ($dailyStats) => $dailyStats->count() === 10);
    }
}
