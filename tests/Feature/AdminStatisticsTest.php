<?php

namespace Tests\Feature;

use App\Livewire\Administracion\EstadisticasWeb;
use App\Models\Laboratorio;
use App\Models\LaboratorioPrueba;
use App\Models\Persona;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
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

    public function test_laboratory_health_distinguishes_operating_from_inactive_labs(): void
    {
        $admin = $this->administrador();

        $operando = Laboratorio::factory()->create(['nombre' => 'Lab Operando']);
        LaboratorioPrueba::factory()->create(['laboratorio_id' => $operando->id, 'activa' => true]);
        Reserva::factory()->create([
            'laboratorio_id' => $operando->id,
            'estado' => Reserva::ESTADO_ACEPTADA,
            'estado_cumplimiento' => Reserva::CUMPLIMIENTO_COMPLETADA,
            'asistencia_confirmada_en' => now()->subDays(3),
            'resultado_subido_en' => now()->subDays(2),
            'resultado_entregado_en' => now()->subDays(2),
            'cumplimiento_completado_en' => now()->subDays(2),
        ]);

        $enMarcha = Laboratorio::factory()->create(['nombre' => 'Lab En Marcha']);
        LaboratorioPrueba::factory()->create(['laboratorio_id' => $enMarcha->id, 'activa' => true]);
        Reserva::factory()->create([
            'laboratorio_id' => $enMarcha->id,
            'estado' => Reserva::ESTADO_ACEPTADA,
            'estado_cumplimiento' => Reserva::CUMPLIMIENTO_EN_PROCESO,
            'asistencia_confirmada_en' => now()->subDay(),
        ]);

        Laboratorio::factory()->create(['nombre' => 'Lab Sin Configurar']);

        Livewire::actingAs($admin)->test(EstadisticasWeb::class)
            ->assertViewHas('resumenLaboratorios', fn (array $resumen): bool => $resumen['operando'] === 1
                && $resumen['en_marcha'] === 1
                && $resumen['sin_configurar'] === 1)
            ->assertSee('Lab Operando')
            ->assertSee('Lab En Marcha')
            ->assertSee('Rendimiento por laboratorio')
            ->assertSee('Salud de la red');
    }

    public function test_period_filter_changes_the_reported_window(): void
    {
        $admin = $this->administrador();

        $laboratorio = Laboratorio::factory()->create();
        LaboratorioPrueba::factory()->create(['laboratorio_id' => $laboratorio->id, 'activa' => true]);

        $antigua = Reserva::factory()->create(['laboratorio_id' => $laboratorio->id]);
        $antigua->forceFill(['created_at' => now()->subDays(20)])->save();

        Livewire::actingAs($admin)->test(EstadisticasWeb::class)
            ->assertViewHas('reservasPeriodo', 1)
            ->set('periodo', '7')
            ->assertViewHas('reservasPeriodo', 0);
    }

    public function test_statistics_page_renders_without_laboratory_data(): void
    {
        $admin = $this->administrador();

        Livewire::actingAs($admin)->test(EstadisticasWeb::class)
            ->assertOk()
            ->assertSee('No hay laboratorios registrados')
            ->assertSee('Sin entregas registradas');
    }

    public function test_rendimiento_por_laboratorio_paginates_large_sets(): void
    {
        $admin = $this->administrador();
        Laboratorio::factory()->count(12)->create();

        Livewire::actingAs($admin)->test(EstadisticasWeb::class)
            ->assertViewHas('laboratoriosPaginados', fn (LengthAwarePaginator $paginados): bool => $paginados->total() === 12
                && $paginados->perPage() === 10
                && $paginados->count() === 10)
            ->call('gotoPage', 2, 'labPage')
            ->assertViewHas('laboratoriosPaginados', fn (LengthAwarePaginator $paginados): bool => $paginados->currentPage() === 2
                && $paginados->count() === 2);
    }

    public function test_rendimiento_por_laboratorio_se_muestra_debajo_de_los_totales(): void
    {
        $admin = $this->administrador();

        $html = Livewire::actingAs($admin)->test(EstadisticasWeb::class)->html();

        $this->assertLessThan(
            strpos($html, 'Rendimiento por laboratorio'),
            strpos($html, 'Totales de la plataforma')
        );
    }

    public function test_laboratorio_muestra_la_ultima_actividad_api_del_token(): void
    {
        $admin = $this->administrador();
        $usuario = User::factory()->create();
        $laboratorio = $usuario->laboratorio()->create([
            'rif' => 'J-12345678-9',
            'nombre' => 'Lab con token',
        ]);

        $token = $usuario->createToken('lab');
        $token->accessToken->forceFill(['last_used_at' => now()->subHours(3)])->save();

        Livewire::actingAs($admin)->test(EstadisticasWeb::class)
            ->assertViewHas('laboratoriosPaginados', function (LengthAwarePaginator $paginados) use ($laboratorio): bool {
                $fila = collect($paginados->items())->firstWhere('id', $laboratorio->id);

                return $fila !== null && $fila['ultima_actividad_api'] !== null;
            })
            ->assertSee('Actividad API');
    }

    private function administrador(): User
    {
        Role::firstOrCreate(['name' => 'Administrador', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'menuAdmin', 'guard_name' => 'web']);

        $admin = User::factory()->create();
        $admin->forceFill(['email_verified_at' => now()])->save();
        $admin->assignRole('Administrador');
        $admin->givePermissionTo('menuAdmin');

        return $admin;
    }
}
