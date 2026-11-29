<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class NormalizarUrlDocumentos extends Command
{
    protected $signature = 'app:normalizar-url-documentos
                            {--dry-run : Muestra el alcance sin escribir cambios}
                            {--chunk=1000 : Filas procesadas por lote}
                            {--backup= : Ruta del CSV donde guardar los valores anteriores}
                            {--sin-backup : Ejecuta sin generar respaldo}
                            {--restore= : Restaura url_documento desde un CSV generado por este comando}';

    protected $description = 'Apunta url_documento al enlace estable /documentos/{url_code} sin mover archivos';

    public function handle(): int
    {
        $restore = $this->option('restore');

        if ($restore !== null) {
            return $this->restaurar($restore);
        }

        return $this->normalizar();
    }

    private function normalizar(): int
    {
        $base = rtrim((string) config('app.url'), '/');

        if ($base === '') {
            $this->error('APP_URL no está configurado. No se puede construir el enlace canónico.');

            return self::FAILURE;
        }

        $destino = $base.'/documentos/';

        $total = $this->consultaPendiente($destino)->count();
        $sinCodigo = DB::table('historials')
            ->where(fn ($query) => $query->whereNull('url_code')->orWhere('url_code', ''))
            ->count();

        $this->info("Enlace canónico: {$destino}{url_code}");
        $this->line("Filas por normalizar: {$total}");

        if ($sinCodigo > 0) {
            $this->warn("Filas sin url_code (se omiten y requieren revisión manual): {$sinCodigo}");
        }

        if ($total === 0) {
            $this->info('No hay nada que normalizar.');

            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $muestra = $this->consultaPendiente($destino)
                ->limit(5)
                ->get(['id', 'url_documento', 'url_code']);

            $this->table(
                ['id', 'url_documento actual', 'url_documento nuevo'],
                $muestra->map(fn ($fila): array => [
                    $fila->id,
                    $fila->url_documento ?: '(vacío)',
                    $destino.$fila->url_code,
                ])->all()
            );

            $this->info('Simulación completada. No se modificó ningún registro.');

            return self::SUCCESS;
        }

        // null => sin respaldo solicitado; false => error al crearlo.
        $handle = $this->abrirRespaldo();

        if ($handle === false) {
            return self::FAILURE;
        }

        $quote = DB::connection()->getPdo()->quote($destino);
        $procesadas = 0;
        $chunk = max(1, (int) $this->option('chunk'));

        $this->consultaPendiente($destino)
            ->select(['id', 'url_code', 'url_documento'])
            ->chunkById($chunk, function ($filas) use (&$procesadas, $quote, $handle): void {
                $ids = [];

                foreach ($filas as $fila) {
                    $ids[] = $fila->id;

                    if ($handle !== null) {
                        fputcsv($handle, [$fila->id, (string) $fila->url_documento]);
                    }
                }

                DB::table('historials')
                    ->whereIn('id', $ids)
                    ->update(['url_documento' => DB::raw($this->concat($quote, 'url_code'))]);

                $procesadas += count($ids);
                $this->output->write("\r  Procesadas: {$procesadas}");
            });

        if (is_resource($handle)) {
            fclose($handle);
        }

        $this->newLine(2);
        $this->info("Filas normalizadas: {$procesadas}");

        $restantes = $this->consultaPendiente($destino)->count();

        if ($restantes > 0) {
            $this->warn("Quedan {$restantes} filas sin normalizar (revisa url_code).");
        } else {
            $this->info('Todas las filas con url_code apuntan al enlace canónico.');
        }

        return self::SUCCESS;
    }

    private function restaurar(string $ruta): int
    {
        if (! is_file($ruta) || ! is_readable($ruta)) {
            $this->error("No se puede leer el archivo: {$ruta}");

            return self::FAILURE;
        }

        $handle = fopen($ruta, 'r');

        if ($handle === false) {
            $this->error("No se pudo abrir: {$ruta}");

            return self::FAILURE;
        }

        $cabecera = fgetcsv($handle);

        if ($cabecera === false || ($cabecera[0] ?? null) !== 'id') {
            fclose($handle);
            $this->error('El archivo no tiene el formato esperado (id,url_documento).');

            return self::FAILURE;
        }

        $restauradas = 0;
        $lote = [];

        $volcar = function () use (&$lote, &$restauradas): void {
            foreach ($lote as $id => $valor) {
                DB::table('historials')
                    ->where('id', $id)
                    ->update(['url_documento' => $valor === '' ? null : $valor]);
                $restauradas++;
            }

            $lote = [];
        };

        while (($fila = fgetcsv($handle)) !== false) {
            if (count($fila) < 2 || ! is_numeric($fila[0])) {
                continue;
            }

            $lote[(int) $fila[0]] = (string) $fila[1];

            if (count($lote) >= 500) {
                $volcar();
            }
        }

        fclose($handle);
        $volcar();

        $this->info("Filas restauradas: {$restauradas}");

        return self::SUCCESS;
    }

    private function abrirRespaldo(): mixed
    {
        if ($this->option('sin-backup')) {
            $this->warn('Ejecutando sin respaldo CSV.');

            return null;
        }

        $ruta = $this->option('backup')
            ?: storage_path('app/normalizacion-urls-'.now()->format('Ymd-His').'.csv');

        $directorio = dirname($ruta);

        if (! is_dir($directorio) && ! @mkdir($directorio, 0755, true) && ! is_dir($directorio)) {
            $this->error("No se pudo crear el directorio: {$directorio}");

            return false;
        }

        $handle = @fopen($ruta, 'w');

        if ($handle === false) {
            $this->error("No se pudo crear el respaldo: {$ruta}");

            return false;
        }

        fputcsv($handle, ['id', 'url_documento']);

        $this->info("Respaldo de valores anteriores: {$ruta}");
        $this->line('Para revertir: php artisan app:normalizar-url-documentos --restore='.$ruta);

        return $handle;
    }

    /**
     * Concatenación portable entre MySQL/MariaDB y SQLite (usado en pruebas).
     */
    private function concat(string $izquierda, string $derecha): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "({$izquierda} || {$derecha})"
            : "CONCAT({$izquierda}, {$derecha})";
    }

    /**
     * Filas cuyo url_documento no coincide con el enlace canónico.
     *
     * El destino se cita con el propio driver para evitar inyección: APP_URL
     * es configuración de la aplicación, no entrada del usuario.
     */
    private function consultaPendiente(string $destino)
    {
        $quote = DB::connection()->getPdo()->quote($destino);

        return DB::table('historials')
            ->whereNotNull('url_code')
            ->where('url_code', '<>', '')
            ->whereRaw("(url_documento IS NULL OR url_documento <> {$this->concat($quote, 'url_code')})");
    }
}
