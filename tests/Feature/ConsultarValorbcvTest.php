<?php

namespace Tests\Feature;

use App\Models\Valorbcv;
use App\Services\Reservas\TasaBcvService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ConsultarValorbcvTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_extracts_and_stores_the_rate_next_to_the_usd_label(): void
    {
        Http::fake([
            'https://www.bcv.org.ve/' => Http::response(
                '<div><span>USD</span></div>&nbsp;<div><strong>918,76620000</strong></div>'.
                '<script>var currency = "USD";</script>'
            ),
        ]);

        $this->artisan('app:consultar-valorbcv')
            ->expectsOutput('Tasa BCV consultada correctamente: 918.766')
            ->assertSuccessful();

        $this->assertDatabaseHas('valorbcvs', ['valor' => '918.766']);
        $this->assertDatabaseCount('valorbcvs', 1);
        $this->assertNotNull(Valorbcv::query()->sole()->verificado_en);

        $quote = app(TasaBcvService::class)->cotizar(100);
        $this->assertSame('918.766000', $quote['tasa_bcv']);
    }

    public function test_a_successful_poll_refreshes_verification_when_the_rate_is_unchanged(): void
    {
        $registro = Valorbcv::create([
            'valor' => '918.766',
            'verificado_en' => now()->subHours(13),
        ]);
        Http::fake([
            'https://www.bcv.org.ve/' => Http::response(
                '<div><span>USD</span></div>&nbsp;<div><strong>918,76620000</strong></div>'
            ),
        ]);

        $this->artisan('app:consultar-valorbcv')->assertSuccessful();

        $registroActualizado = $registro->fresh();
        $this->assertSame(1, Valorbcv::query()->count());
        $this->assertTrue($registroActualizado->verificado_en->isAfter(now()->subMinute()));
        $this->assertSame('918.766000', app(TasaBcvService::class)->cotizar(100)['tasa_bcv']);
    }

    public function test_command_does_not_report_success_or_store_a_rate_when_usd_cannot_be_parsed(): void
    {
        Http::fake([
            'https://www.bcv.org.ve/' => Http::response('<html>Servicio temporalmente no disponible</html>'),
        ]);

        $this->artisan('app:consultar-valorbcv')
            ->expectsOutput('No se pudo consultar una tasa USD válida del BCV. Revise la conectividad y la respuesta del sitio.')
            ->assertFailed();

        $this->assertDatabaseCount('valorbcvs', 0);
    }
}
