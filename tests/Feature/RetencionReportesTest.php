<?php

namespace Tests\Feature;

use App\Models\Historial;
use App\Models\Laboratorio;
use App\Models\Persona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class RetencionReportesTest extends TestCase
{
    use RefreshDatabase;

    private function historialHace(int $dias): Historial
    {
        $codigo = Str::random(21);
        $nombre = Str::random(40).'.pdf';
        Storage::disk('local')->put($nombre, '%PDF-1.4');

        $historial = Historial::create([
            'persona_id' => Persona::factory()->create()->id,
            'laboratorio_id' => Laboratorio::factory()->create()->id,
            'nombreArchivo' => $nombre,
            'url_simbol' => config('app.url').'/documentos/'.$codigo,
            'url_code' => $codigo,
            'url_documento' => config('app.url').'/documentos/'.$codigo,
        ]);

        $historial->forceFill(['created_at' => now()->subDays($dias)])->save();

        return $historial;
    }

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        config([
            'reportes.retencion.activa' => true,
            'reportes.retencion.meses' => 3,
            'reportes.retencion.desde' => null,
        ]);
    }

    public function test_retention_can_be_disabled(): void
    {
        $viejo = $this->historialHace(200);

        config(['reportes.retencion.activa' => false]);

        $this->artisan('app:limpiar-reportes-vencidos')
            ->expectsOutputToContain('desactivada')
            ->assertSuccessful();

        $this->assertDatabaseHas('historials', ['id' => $viejo->id]);
    }

    public function test_retention_deletes_reports_older_than_the_configured_window(): void
    {
        $viejo = $this->historialHace(120);
        $reciente = $this->historialHace(10);

        $this->artisan('app:limpiar-reportes-vencidos')->assertSuccessful();

        $this->assertDatabaseMissing('historials', ['id' => $viejo->id]);
        $this->assertDatabaseHas('historials', ['id' => $reciente->id]);
        Storage::disk('local')->assertMissing($viejo->nombreArchivo);
    }

    public function test_floor_date_protects_previous_history(): void
    {
        $heredado = $this->historialHace(400);
        $posterior = $this->historialHace(120);

        // El piso es posterior al histórico heredado pero anterior al postrero.
        config(['reportes.retencion.desde' => now()->subDays(300)->toDateString()]);

        $this->artisan('app:limpiar-reportes-vencidos')->assertSuccessful();

        $this->assertDatabaseHas('historials', ['id' => $heredado->id]);
        $this->assertDatabaseMissing('historials', ['id' => $posterior->id]);
    }

    public function test_dry_run_never_deletes(): void
    {
        $viejo = $this->historialHace(400);

        $this->artisan('app:limpiar-reportes-vencidos', ['--dry-run' => true])
            ->expectsOutputToContain('Reportes que cumplen el criterio: 1')
            ->assertSuccessful();

        $this->assertDatabaseHas('historials', ['id' => $viejo->id]);
        Storage::disk('local')->assertExists($viejo->nombreArchivo);
    }

    public function test_retention_removes_files_from_both_disks(): void
    {
        $viejo = $this->historialHace(200);

        Storage::disk('public')->put($viejo->nombreArchivo, '%PDF-1.4');

        $this->artisan('app:limpiar-reportes-vencidos')->assertSuccessful();

        Storage::disk('local')->assertMissing($viejo->nombreArchivo);
        Storage::disk('public')->assertMissing($viejo->nombreArchivo);
        $this->assertDatabaseMissing('historials', ['id' => $viejo->id]);
    }
}
