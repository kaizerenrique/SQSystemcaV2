<?php

namespace Tests\Feature;

use App\Models\Historial;
use App\Models\Laboratorio;
use App\Models\Persona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class NormalizarUrlDocumentosTest extends TestCase
{
    use RefreshDatabase;

    private function historialConUrl(?string $urlDocumento, ?string $codigo = null): Historial
    {
        $codigo ??= Str::random(21);

        return Historial::create([
            'persona_id' => Persona::factory()->create()->id,
            'laboratorio_id' => Laboratorio::factory()->create()->id,
            'nombreArchivo' => Str::random(40).'.pdf',
            'url_simbol' => config('app.url').'/documentos/'.$codigo,
            'url_code' => $codigo,
            'url_documento' => $urlDocumento,
        ]);
    }

    public function test_dry_run_reports_scope_without_writing(): void
    {
        $legacy = $this->historialConUrl('https://sitio.com/storage/viejo.pdf');

        $this->artisan('app:normalizar-url-documentos', ['--dry-run' => true])
            ->expectsOutputToContain('Filas por normalizar: 1')
            ->assertSuccessful();

        $this->assertSame('https://sitio.com/storage/viejo.pdf', $legacy->fresh()->url_documento);
    }

    public function test_command_normalizes_legacy_links_and_writes_backup(): void
    {
        $legacy = $this->historialConUrl('https://sitio.com/storage/viejo.pdf');
        $roto = $this->historialConUrl(config('app.url').'/documentos/archivo/'.Str::random(21));
        $backup = storage_path('app/testing/normalizacion.csv');

        $this->artisan('app:normalizar-url-documentos', ['--backup' => $backup])
            ->expectsOutputToContain('Filas normalizadas: 2')
            ->assertSuccessful();

        $esperado = fn (Historial $h): string => rtrim(config('app.url'), '/').'/documentos/'.$h->url_code;

        $this->assertSame($esperado($legacy), $legacy->fresh()->url_documento);
        $this->assertSame($esperado($roto), $roto->fresh()->url_documento);
        $this->assertFileExists($backup);

        $lineas = file($backup, FILE_IGNORE_NEW_LINES);
        $this->assertSame('id,url_documento', $lineas[0]);
        $this->assertCount(3, $lineas);

        @unlink($backup);
    }

    public function test_command_is_idempotent(): void
    {
        $this->historialConUrl('https://sitio.com/storage/viejo.pdf');

        $this->artisan('app:normalizar-url-documentos', ['--sin-backup' => true])->assertSuccessful();
        $this->artisan('app:normalizar-url-documentos', ['--sin-backup' => true])
            ->expectsOutputToContain('No hay nada que normalizar')
            ->assertSuccessful();
    }

    public function test_rows_without_code_are_skipped_and_reported(): void
    {
        $sinCodigo = Historial::create([
            'persona_id' => Persona::factory()->create()->id,
            'laboratorio_id' => Laboratorio::factory()->create()->id,
            'nombreArchivo' => Str::random(40).'.pdf',
            'url_simbol' => null,
            'url_code' => null,
            'url_documento' => 'https://sitio.com/storage/huerfano.pdf',
        ]);

        $this->artisan('app:normalizar-url-documentos', ['--sin-backup' => true])
            ->expectsOutputToContain('Filas sin url_code')
            ->assertSuccessful();

        $this->assertSame('https://sitio.com/storage/huerfano.pdf', $sinCodigo->fresh()->url_documento);
    }

    public function test_restore_reverts_values_from_backup(): void
    {
        $original = 'https://sitio.com/storage/viejo.pdf';
        $historial = $this->historialConUrl($original);
        $backup = storage_path('app/testing/normalizacion-restore.csv');

        $this->artisan('app:normalizar-url-documentos', ['--backup' => $backup])->assertSuccessful();
        $this->assertNotSame($original, $historial->fresh()->url_documento);

        $this->artisan('app:normalizar-url-documentos', ['--restore' => $backup])
            ->expectsOutputToContain('Filas restauradas: 1')
            ->assertSuccessful();

        $this->assertSame($original, $historial->fresh()->url_documento);

        @unlink($backup);
    }

    public function test_restore_rejects_unknown_format(): void
    {
        $archivo = storage_path('app/testing/invalido.csv');
        file_put_contents($archivo, "otro,formato\n1,2\n");

        $this->artisan('app:normalizar-url-documentos', ['--restore' => $archivo])
            ->expectsOutputToContain('no tiene el formato esperado')
            ->assertFailed();

        @unlink($archivo);
    }

    public function test_command_does_not_touch_files(): void
    {
        $historial = $this->historialConUrl('https://sitio.com/storage/viejo.pdf');

        $this->artisan('app:normalizar-url-documentos', ['--sin-backup' => true])->assertSuccessful();

        $this->assertDatabaseHas('historials', [
            'id' => $historial->id,
            'nombreArchivo' => $historial->nombreArchivo,
        ]);
        $this->assertSame(
            $historial->nombreArchivo,
            DB::table('historials')->where('id', $historial->id)->value('nombreArchivo')
        );
    }
}
