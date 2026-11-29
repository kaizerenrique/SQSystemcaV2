<?php

namespace App\Console\Commands;

use App\Models\Historial;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class LimpiarReportesVencidos extends Command
{
    protected $signature = 'app:limpiar-reportes-vencidos {--dry-run}';

    protected $description = 'Elimina historiales y archivos según la política de retención configurada';

    public function handle(): int
    {
        if (! config('reportes.retencion.activa', true)) {
            $this->warn('La retención está desactivada (REPORTES_RETENCION_ACTIVA=false). Nada que hacer.');

            return self::SUCCESS;
        }

        $meses = max(1, (int) config('reportes.retencion.meses', 3));
        $cutoff = now()->subMonths($meses);
        $piso = null;

        // Piso no retroactivo: nunca se elimina nada creado antes de esta fecha.
        $desde = config('reportes.retencion.desde');

        if (filled($desde)) {
            $piso = Carbon::parse($desde)->startOfDay();
        }

        $this->line("Retención: {$meses} meses. Se elimina lo anterior a {$cutoff->toDateTimeString()}.");

        if ($piso !== null) {
            $this->line("Piso aplicado: se conserva todo lo creado antes de {$piso->toDateString()}.");
        }

        $query = Historial::query()
            ->where('created_at', '<', $cutoff)
            ->when($piso !== null, fn ($builder) => $builder->where('created_at', '>=', $piso));

        if ($this->option('dry-run')) {
            $this->info("Reportes que cumplen el criterio: {$query->count()}");

            return self::SUCCESS;
        }

        $deleted = 0;
        $failed = 0;

        $query->chunkById(100, function ($historiales) use (&$deleted, &$failed): void {
            foreach ($historiales as $historial) {
                $archivoCompartido = Historial::query()
                    ->where('nombreArchivo', $historial->nombreArchivo)
                    ->where('id', '!=', $historial->id)
                    ->exists();

                if (! $archivoCompartido) {
                    $archivoEliminado = true;

                    foreach (['local', 'public'] as $diskName) {
                        $disk = Storage::disk($diskName);

                        if ($disk->exists($historial->nombreArchivo)
                            && ! $disk->delete($historial->nombreArchivo)) {
                            $message = "No se pudo eliminar {$historial->nombreArchivo} del disco {$diskName}.";
                            $this->error($message);
                            Log::error($message, ['historial_id' => $historial->id]);
                            $archivoEliminado = false;
                        }
                    }

                    if (! $archivoEliminado) {
                        $failed++;

                        continue;
                    }
                }

                if (! $historial->delete()) {
                    $message = "No se pudo eliminar el historial {$historial->id}.";
                    $this->error($message);
                    Log::error($message);
                    $failed++;

                    continue;
                }

                $deleted++;
            }
        });

        $this->info("Reportes eliminados: {$deleted}");

        if ($failed > 0) {
            $this->error("Reportes no eliminados por errores: {$failed}");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
