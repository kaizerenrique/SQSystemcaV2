<?php

namespace Tests\Feature;

use App\Livewire\Administracion\AdministracionUsuarios;
use App\Models\Historial;
use App\Models\Persona;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ReportDeletionProtectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_foreign_keys_prevent_deleting_a_lab_or_patient_with_reports(): void
    {
        [$labUser, $laboratorio, $persona] = $this->createLabAndPatient();
        $patientUser = User::factory()->create();
        $persona->user()->associate($patientUser)->save();
        $historial = $this->createHistory($laboratorio->id, $persona->id);

        $this->assertDeletionIsBlocked($labUser);
        $this->assertDeletionIsBlocked($patientUser);

        $this->assertDatabaseHas('users', ['id' => $labUser->id]);
        $this->assertDatabaseHas('users', ['id' => $patientUser->id]);
        $this->assertDatabaseHas('historials', ['id' => $historial->id]);
    }

    public function test_admin_is_told_when_deletion_is_blocked_by_associated_reports(): void
    {
        Role::create(['name' => 'Administrador', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        [$labUser, $laboratorio, $persona] = $this->createLabAndPatient();
        $historial = $this->createHistory($laboratorio->id, $persona->id);

        $this->actingAs($admin);

        Livewire::test(AdministracionUsuarios::class)
            ->call('consultaborrarlaboratorio', $labUser)
            ->call('borrarlaboratorio', $labUser)
            ->assertHasErrors('idusuario');

        $this->assertDatabaseHas('users', ['id' => $labUser->id]);
        $this->assertDatabaseHas('historials', ['id' => $historial->id]);
    }

    private function createLabAndPatient(): array
    {
        $user = User::factory()->create();
        $laboratorio = $user->laboratorio()->create([
            'rif' => 'J-12345678-9',
            'nombre' => 'Laboratorio de prueba',
        ]);
        $persona = Persona::create([
            'nacionalidad' => 'V',
            'cedula' => 'V12345678',
            'nombres' => 'Paciente',
            'apellidos' => 'Prueba',
            'sexo' => 'Femenino',
        ]);

        return [$user, $laboratorio, $persona];
    }

    private function createHistory(int $laboratorioId, int $personaId): Historial
    {
        return Historial::create([
            'persona_id' => $personaId,
            'laboratorio_id' => $laboratorioId,
            'nombreArchivo' => 'reporte.pdf',
            'url_simbol' => 'http://localhost/documentos/'.str_repeat('a', 21),
            'url_code' => str_repeat('a', 21),
            'url_documento' => 'http://localhost/documentos/'.str_repeat('a', 21),
        ]);
    }

    private function assertDeletionIsBlocked(User $user): void
    {
        try {
            $user->delete();
            $this->fail('Expected database restriction when deleting a user with reports.');
        } catch (QueryException) {
            $this->assertTrue(true);
        }
    }
}
