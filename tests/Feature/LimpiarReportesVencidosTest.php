<?php

namespace Tests\Feature;

use App\Models\Historial;
use App\Models\Persona;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class LimpiarReportesVencidosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_it_removes_expired_histories_and_files_but_keeps_recent_records_and_links(): void
    {
        [$laboratorio, $persona] = $this->createLabAndPatient();
        $laboratorio->personas()->attach($persona);

        $expired = $this->createHistory($laboratorio->id, $persona->id, 'expired.pdf', now()->subMonths(4));
        $recent = $this->createHistory($laboratorio->id, $persona->id, 'recent.pdf', now()->subMonths(2));
        Storage::disk('local')->put('expired.pdf', '%PDF-1.4 expired');
        Storage::disk('public')->put('expired.pdf', '%PDF-1.4 expired');
        Storage::disk('local')->put('recent.pdf', '%PDF-1.4 recent');

        $this->artisan('app:limpiar-reportes-vencidos')->assertExitCode(0);

        $this->assertDatabaseMissing('historials', ['id' => $expired->id]);
        $this->assertDatabaseHas('historials', ['id' => $recent->id]);
        Storage::disk('local')->assertMissing('expired.pdf');
        Storage::disk('public')->assertMissing('expired.pdf');
        Storage::disk('local')->assertExists('recent.pdf');
        $this->assertDatabaseHas('laboratorio_persona', [
            'laboratorio_id' => $laboratorio->id,
            'persona_id' => $persona->id,
        ]);
    }

    public function test_dry_run_does_not_remove_expired_histories_or_files(): void
    {
        [$laboratorio, $persona] = $this->createLabAndPatient();
        $expired = $this->createHistory($laboratorio->id, $persona->id, 'expired.pdf', now()->subMonths(4));
        Storage::disk('local')->put('expired.pdf', '%PDF-1.4 expired');

        $this->artisan('app:limpiar-reportes-vencidos', ['--dry-run' => true])
            ->expectsOutput('Reportes que cumplen el criterio: 1')
            ->assertExitCode(0);

        $this->assertDatabaseHas('historials', ['id' => $expired->id]);
        Storage::disk('local')->assertExists('expired.pdf');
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

        return [$laboratorio, $persona];
    }

    private function createHistory(int $laboratorioId, int $personaId, string $filename, $createdAt): Historial
    {
        $code = Str::random(21);
        $historial = Historial::create([
            'persona_id' => $personaId,
            'laboratorio_id' => $laboratorioId,
            'nombreArchivo' => $filename,
            'url_simbol' => "http://localhost/documentos/{$code}",
            'url_code' => $code,
            'url_documento' => "http://localhost/documentos/{$code}",
        ]);
        $historial->created_at = $createdAt;
        $historial->save();

        return $historial;
    }
}
