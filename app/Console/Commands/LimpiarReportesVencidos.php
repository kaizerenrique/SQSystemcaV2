<?php

namespace App\Console\Commands;

use App\Models\Historial;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class LimpiarReportesVencidos extends Command
{
    protected $signature = 'app:limpiar-reportes-vencidos {--dry-run}';

    protected $description = 'Elimina historiales y archivos con más de tres meses de antigüedad';

    public function handle(): int
    {
        $cutoff = now()->subMonths(3);
        $query = Historial::query()->where('created_at', '<', $cutoff);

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
