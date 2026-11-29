<?php

namespace Tests\Feature;

use App\Models\Historial;
use App\Models\Reserva;
use App\Services\Reservas\VincularResultadoAutomatico;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class VincularResultadoAutomaticoTest extends TestCase
{
    use RefreshDatabase;

    private function reserva(array $atributos = []): Reserva
    {
        return Reserva::factory()->create(array_merge([
            'estado' => Reserva::ESTADO_ACEPTADA,
            'estado_cumplimiento' => Reserva::CUMPLIMIENTO_PROGRAMADA,
            'fecha_preferida' => now()->subDays(2)->toDateString(),
            'hora_preferida' => '08:00:00',
        ], $atributos));
    }

    private function historialPara(Reserva $reserva): Historial
    {
        $codigo = Str::random(21);

        return Historial::create([
            'persona_id' => $reserva->persona_id,
            'laboratorio_id' => $reserva->laboratorio_id,
            'nombreArchivo' => 'resultado-'.Str::random(6).'.pdf',
            'url_simbol' => config('app.url').'/documentos/'.$codigo,
            'url_code' => $codigo,
            'url_documento' => config('app.url').'/documentos/'.$codigo,
        ]);
    }

    public function test_links_the_only_matching_reservation(): void
    {
        $reserva = $this->reserva();
        $historial = $this->historialPara($reserva);

        $vinculada = app(VincularResultadoAutomatico::class)->intentar($historial);

        $this->assertNotNull($vinculada);
        $this->assertSame($reserva->id, $vinculada->id);
        $this->assertSame($historial->id, $reserva->fresh()->resultado_historial_id);
        $this->assertSame(Reserva::CUMPLIMIENTO_RESULTADO_LISTO, $reserva->fresh()->estado_cumplimiento);
    }

    public function test_does_not_link_when_two_reservations_are_equally_compatible(): void
    {
        $primera = $this->reserva();
        $segunda = $this->reserva([
            'persona_id' => $primera->persona_id,
            'laboratorio_id' => $primera->laboratorio_id,
        ]);

        $historial = $this->historialPara($primera);

        $this->assertNull(app(VincularResultadoAutomatico::class)->intentar($historial));
        $this->assertNull($primera->fresh()->resultado_historial_id);
        $this->assertNull($segunda->fresh()->resultado_historial_id);
    }

    public function test_prefers_the_reservation_with_confirmed_attendance(): void
    {
        $sinAsistencia = $this->reserva();
        $conAsistencia = $this->reserva([
            'persona_id' => $sinAsistencia->persona_id,
            'laboratorio_id' => $sinAsistencia->laboratorio_id,
            'estado_cumplimiento' => Reserva::CUMPLIMIENTO_EN_PROCESO,
            'asistencia_confirmada_en' => now()->subDay(),
        ]);

        $historial = $this->historialPara($sinAsistencia);

        $vinculada = app(VincularResultadoAutomatico::class)->intentar($historial);

        $this->assertNotNull($vinculada);
        $this->assertSame($conAsistencia->id, $vinculada->id);
        $this->assertNull($sinAsistencia->fresh()->resultado_historial_id);
    }

    public function test_ignores_appointments_older_than_thirty_days(): void
    {
        $reserva = $this->reserva(['fecha_preferida' => now()->subDays(45)->toDateString()]);
        $historial = $this->historialPara($reserva);

        $this->assertNull(app(VincularResultadoAutomatico::class)->intentar($historial));
        $this->assertNull($reserva->fresh()->resultado_historial_id);
    }

    public function test_ignores_reservations_that_already_have_a_result(): void
    {
        $reserva = $this->reserva();
        $anterior = $this->historialPara($reserva);
        $reserva->update([
            'resultado_historial_id' => $anterior->id,
            'resultado_subido_en' => now()->subDay(),
            'estado_cumplimiento' => Reserva::CUMPLIMIENTO_RESULTADO_LISTO,
        ]);

        $nuevo = $this->historialPara($reserva);

        $this->assertNull(app(VincularResultadoAutomatico::class)->intentar($nuevo));
        $this->assertSame($anterior->id, $reserva->fresh()->resultado_historial_id);
    }

    public function test_ignores_reservations_from_another_laboratory(): void
    {
        $reserva = $this->reserva();
        $otroLaboratorio = $this->reserva([
            'persona_id' => $reserva->persona_id,
        ]);
        $historial = $this->historialPara($otroLaboratorio);

        $vinculada = app(VincularResultadoAutomatico::class)->intentar($historial);

        $this->assertNotNull($vinculada);
        $this->assertSame($otroLaboratorio->id, $vinculada->id);
        $this->assertNull($reserva->fresh()->resultado_historial_id);
    }
}
