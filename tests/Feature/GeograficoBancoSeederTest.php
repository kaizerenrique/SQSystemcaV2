<?php

namespace Tests\Feature;

use App\Models\Ciudad;
use App\Models\Municipio;
use App\Models\Parroquia;
use Database\Seeders\GeograficoyBanco;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GeograficoBancoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_geographic_and_bank_json_seed_preserves_ids_and_is_repeatable(): void
    {
        $seeder = new GeograficoyBanco;
        $seeder->run();
        $seeder->run();

        $this->assertDatabaseCount('estados', 25);
        $this->assertDatabaseCount('municipios', 335);
        $this->assertDatabaseCount('parroquias', 1138);
        $this->assertDatabaseCount('ciudades', 498);
        $this->assertDatabaseCount('bancos', 30);

        $municipio = Municipio::query()->findOrFail(462);
        $this->assertSame(24, $municipio->estado_id);
        $this->assertSame(24, $municipio->estado->id);

        $parroquia = Parroquia::query()->findOrFail(1138);
        $this->assertSame(462, $parroquia->municipio_id);

        $ciudad = Ciudad::query()->findOrFail(522);
        $this->assertSame(25, $ciudad->estado_id);
        $this->assertFalse($ciudad->capital);
    }
}
