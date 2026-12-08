<?php

namespace Tests\Feature;

use App\Models\LaboratorioPrueba;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LaboratorioPruebasApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_lab_can_create_and_list_tests_without_exposing_the_alternate_code_on_the_web(): void
    {
        [$user, $laboratorio] = $this->crearLaboratorio();
        Sanctum::actingAs($user, ['read', 'create']);

        $this->postJson('/api/laboratorio/pruebas', [
            'codigo_alterno' => 'LIP-001',
            'nombre' => 'Perfil lipídico',
            'descripcion' => 'Análisis de lípidos',
            'precio_usd' => '12.50',
        ])
            ->assertCreated()
            ->assertJsonPath('data.codigo_alterno', 'LIP-001')
            ->assertJsonPath('data.nombre', 'Perfil lipídico');

        $this->assertDatabaseHas('laboratorio_pruebas', [
            'laboratorio_id' => $laboratorio->id,
            'codigo_alterno' => 'LIP-001',
        ]);

        $this->getJson('/api/laboratorio/pruebas')
            ->assertOk()
            ->assertJsonPath('data.0.codigo_alterno', 'LIP-001');

        $this->get(route('catalogo.laboratorio', $laboratorio))
            ->assertOk()
            ->assertDontSee('LIP-001');
    }

    public function test_alternate_code_is_unique_per_lab_and_cannot_access_another_labs_test(): void
    {
        [$firstUser, $firstLab] = $this->crearLaboratorio('J-11111111-1');
        [$secondUser, $secondLab] = $this->crearLaboratorio('J-22222222-2');
        $firstLab->pruebas()->create([
            'codigo_alterno' => 'HEM-001',
            'nombre' => 'Hemograma',
            'precio_usd' => '10.00',
            'activa' => true,
        ]);

        Sanctum::actingAs($firstUser, ['read', 'create']);
        $this->postJson('/api/laboratorio/pruebas', [
            'codigo_alterno' => 'HEM-001',
            'nombre' => 'Otro hemograma',
            'precio_usd' => '11.00',
        ])->assertUnprocessable();

        Sanctum::actingAs($secondUser, ['create', 'read']);
        $this->postJson('/api/laboratorio/pruebas', [
            'codigo_alterno' => 'HEM-001',
            'nombre' => 'Hemograma segundo laboratorio',
            'precio_usd' => '11.00',
        ])->assertCreated();
        $secondLab->pruebas()->create([
            'codigo_alterno' => 'SOLO-SEGUNDO',
            'nombre' => 'Prueba privada del segundo laboratorio',
            'precio_usd' => '15.00',
            'activa' => true,
        ]);

        $this->getJson('/api/laboratorio/pruebas/HEM-001')
            ->assertOk()
            ->assertJsonPath('data.nombre', 'Hemograma segundo laboratorio');

        Sanctum::actingAs($firstUser, ['read', 'update']);
        $this->getJson('/api/laboratorio/pruebas/SOLO-SEGUNDO')
            ->assertNotFound();
        $this->patchJson('/api/laboratorio/pruebas/SOLO-SEGUNDO', ['activa' => false])
            ->assertNotFound();
        $this->deleteJson('/api/laboratorio/pruebas/SOLO-SEGUNDO')
            ->assertNotFound();

        $this->assertDatabaseHas('laboratorio_pruebas', [
            'laboratorio_id' => $secondLab->id,
            'codigo_alterno' => 'SOLO-SEGUNDO',
            'activa' => true,
        ]);
    }

    public function test_lab_can_edit_and_deactivate_its_test_using_its_alternate_code(): void
    {
        [$user, $laboratorio] = $this->crearLaboratorio();
        $laboratorio->pruebas()->create([
            'codigo_alterno' => 'GLU-001',
            'nombre' => 'Glucosa',
            'precio_usd' => '8.00',
            'activa' => true,
        ]);
        Sanctum::actingAs($user, ['read', 'update']);

        $this->patchJson('/api/laboratorio/pruebas/GLU-001', [
            'nombre' => 'Glucosa en ayunas',
            'precio_usd' => '9.25',
        ])
            ->assertOk()
            ->assertJsonPath('data.nombre', 'Glucosa en ayunas')
            ->assertJsonPath('data.precio_usd', '9.25');

        $this->deleteJson('/api/laboratorio/pruebas/GLU-001')
            ->assertOk()
            ->assertJsonPath('data.activa', false);

        $this->patchJson('/api/laboratorio/pruebas/GLU-001/activar')
            ->assertOk()
            ->assertJsonPath('data.activa', true);

        $this->assertDatabaseHas('laboratorio_pruebas', [
            'laboratorio_id' => $laboratorio->id,
            'codigo_alterno' => 'GLU-001',
            'activa' => true,
        ]);
    }

    public function test_api_requires_token_abilities_for_each_operation(): void
    {
        [$user] = $this->crearLaboratorio();
        Sanctum::actingAs($user, ['read']);

        $this->postJson('/api/laboratorio/pruebas', [
            'codigo_alterno' => 'ALT-001',
            'nombre' => 'Prueba',
            'precio_usd' => '5.00',
        ])->assertForbidden();

        $prueba = LaboratorioPrueba::factory()->create([
            'laboratorio_id' => $user->laboratorio->id,
            'codigo_alterno' => 'ALT-001',
        ]);

        $this->deleteJson('/api/laboratorio/pruebas/'.$prueba->codigo_alterno)
            ->assertForbidden();
    }

    private function crearLaboratorio(string $rif = 'J-12345678-9'): array
    {
        $user = User::factory()->create();
        $laboratorio = $user->laboratorio()->create([
            'rif' => $rif,
            'nombre' => 'Laboratorio de prueba',
        ]);

        return [$user, $laboratorio];
    }
}
