<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class GeograficoyBanco extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->upsertRows('estados', $this->json('01_estados.json'), ['id'], ['estado', 'iso']);
            $this->upsertRows('municipios', $this->json('02_municipios.json'), ['id'], ['estado_id', 'municipio']);
            $this->upsertRows('parroquias', $this->json('03_parroquias.json'), ['id'], ['municipio_id', 'parroquia']);
            $this->upsertRows('ciudades', $this->json('04_ciudades.json'), ['id'], ['estado_id', 'ciudad', 'capital']);
            $this->upsertRows('bancos', $this->json('05_bancos.json'), ['codigo'], ['nombre', 'rif']);
        });
    }

    private function json(string $file): array
    {
        $rows = json_decode(
            File::get(base_path('database/data/'.$file)),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        if (! is_array($rows)) {
            throw new \UnexpectedValueException("El archivo {$file} debe contener una lista JSON.");
        }

        return $rows;
    }

    private function upsertRows(string $table, array $rows, array $uniqueBy, array $columns): void
    {
        foreach (array_chunk($rows, 250) as $chunk) {
            $now = now();
            $records = array_map(
                static fn (array $row): array => $row + [
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                $chunk,
            );

            DB::table($table)->upsert(
                $records,
                $uniqueBy,
                [...$columns, 'updated_at'],
            );
        }
    }
}
