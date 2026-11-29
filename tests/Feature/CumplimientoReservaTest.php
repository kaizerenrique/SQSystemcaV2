<?php

namespace Tests\Feature;

use App\Models\Historial;
use App\Models\Reserva;
use App\Models\User;
use App\Services\Reservas\CumplimientoReserva;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CumplimientoReservaTest extends TestCase
{
    use RefreshDatabase;

    private Reserva $reserva;

    private CumplimientoReserva $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->servicio = app(CumplimientoReserva::class);

        $this->reserva = Reserva::factory()->create([
            'estado' => Reserva::ESTADO_ACEPTADA,
            'fecha_preferida' => now()->subDay()->toDateString(),
            'hora_preferida' => '08:00:00',
            'estado_cumplimiento' => Reserva::CUMPLIMIENTO_PROGRAMADA,
        ]);
    }

    private function resultado(): Historial
    {
        return Historial::create([
            'persona_id' => $this->reserva->persona_id,
            'laboratorio_id' => $this->reserva->laboratorio_id,
            'nombreArchivo' => 'resultado-'.Str::random(6).'.pdf',
            'url_simbol' => config('app.url').'/documentos/'.($codigo = Str::random(21)),
            'url_code' => $codigo,
            'url_documento' => config('app.url').'/documentos/'.$codigo,
        ]);
    }

    public function test_new_reservation_starts_pending(): void
    {
        $nueva = Reserva::factory()->create(['estado' => Reserva::ESTADO_PENDIENTE_PAGO]);

        $this->servicio->recalcular($nueva);

        $this->assertSame(Reserva::CUMPLIMIENTO_PENDIENTE, $nueva->fresh()->estado_cumplimiento);
    }

    public function test_accepted_reservation_becomes_scheduled(): void
    {
        $this->servicio->recalcular($this->reserva);

        $this->assertSame(Reserva::CUMPLIMIENTO_PROGRAMADA, $this->reserva->fresh()->estado_cumplimiento);
    }

    public function test_confirming_attendance_moves_to_in_progress(): void
    {
        $this->servicio->confirmarAsistencia($this->reserva, User::factory()->create());

        $reserva = $this->reserva->fresh();

        $this->assertSame(Reserva::CUMPLIMIENTO_EN_PROCESO, $reserva->estado_cumplimiento);
        $this->assertNotNull($reserva->asistencia_confirmada_en);
        $this->assertNotNull($reserva->atendida_por);
    }

    public function test_attendance_cannot_be_confirmed_before_the_appointment(): void
    {
        $futura = Reserva::factory()->create([
            'estado' => Reserva::ESTADO_ACEPTADA,
            'fecha_preferida' => now()->addDays(3)->toDateString(),
            'hora_preferida' => '09:00:00',
        ]);

        $this->expectException(ValidationException::class);

        $this->servicio->confirmarAsistencia($futura);
    }

    public function test_attaching_result_marks_it_ready(): void
    {
        $this->servicio->confirmarAsistencia($this->reserva);
        $this->servicio->vincularResultado($this->reserva, $this->resultado());

        $reserva = $this->reserva->fresh();

        $this->assertSame(Reserva::CUMPLIMIENTO_RESULTADO_LISTO, $reserva->estado_cumplimiento);
        $this->assertNotNull($reserva->resultado_subido_en);
        $this->assertNull($reserva->resultado_entregado_en);
        $this->assertNull($reserva->cumplimiento_completado_en);
    }

    public function test_delivering_result_completes_the_reservation(): void
    {
        $this->servicio->confirmarAsistencia($this->reserva);
        $this->servicio->vincularResultado($this->reserva, $this->resultado());
        $this->servicio->entregarResultado($this->reserva);

        $reserva = $this->reserva->fresh();

        $this->assertSame(Reserva::CUMPLIMIENTO_COMPLETADA, $reserva->estado_cumplimiento);
        $this->assertNotNull($reserva->resultado_entregado_en);
        $this->assertNotNull($reserva->cumplimiento_completado_en);
    }

    public function test_delivered_result_without_attendance_does_not_complete(): void
    {
        $this->servicio->vincularResultado($this->reserva, $this->resultado());
        $this->servicio->entregarResultado($this->reserva);

        $reserva = $this->reserva->fresh();

        $this->assertSame(Reserva::CUMPLIMIENTO_RESULTADO_LISTO, $reserva->estado_cumplimiento);
        $this->assertNull($reserva->cumplimiento_completado_en);
    }

    public function test_result_cannot_be_delivered_without_a_document(): void
    {
        $this->expectException(ValidationException::class);

        $this->servicio->entregarResultado($this->reserva);
    }

    public function test_result_must_belong_to_the_same_laboratory(): void
    {
        $ajeno = Reserva::factory()->create(['estado' => Reserva::ESTADO_ACEPTADA]);
        $historialAjeno = $this->resultado();
        $historialAjeno->update(['laboratorio_id' => $ajeno->laboratorio_id]);

        $this->expectException(ValidationException::class);

        $this->servicio->vincularResultado($this->reserva, $historialAjeno);
    }

    public function test_laboratory_can_mark_no_show(): void
    {
        $this->servicio->marcarNoAsistio($this->reserva, 'El paciente no se presentó');

        $reserva = $this->reserva->fresh();

        $this->assertSame(Reserva::CUMPLIMIENTO_NO_ASISTIO, $reserva->estado_cumplimiento);
        $this->assertSame('El paciente no se presentó', $reserva->motivo_no_asistio);
    }

    public function test_no_show_cannot_be_marked_after_attendance(): void
    {
        $this->servicio->confirmarAsistencia($this->reserva);

        $this->expectException(ValidationException::class);

        $this->servicio->marcarNoAsistio($this->reserva, 'Llegó tarde');
    }

    public function test_cancelled_reservation_freezes_fulfillment(): void
    {
        $this->servicio->confirmarAsistencia($this->reserva);
        $this->reserva->update(['estado' => Reserva::ESTADO_CANCELADA]);

        $this->servicio->recalcular($this->reserva);

        $this->assertSame(Reserva::CUMPLIMIENTO_CANCELADA, $this->reserva->fresh()->estado_cumplimiento);
    }

    public function test_recalculating_is_idempotent(): void
    {
        $this->servicio->confirmarAsistencia($this->reserva);
        $this->servicio->vincularResultado($this->reserva, $this->resultado());
        $this->servicio->entregarResultado($this->reserva);

        $primera = $this->reserva->fresh();

        $this->servicio->recalcular($this->reserva);
        $this->servicio->recalcular($this->reserva);

        $segunda = $this->reserva->fresh();

        $this->assertSame($primera->estado_cumplimiento, $segunda->estado_cumplimiento);
        $this->assertTrue($primera->cumplimiento_completado_en->equalTo($segunda->cumplimiento_completado_en));
    }

    public function test_replacing_a_delivered_result_requires_a_new_delivery(): void
    {
        $this->servicio->confirmarAsistencia($this->reserva);
        $this->servicio->vincularResultado($this->reserva, $this->resultado());
        $this->servicio->entregarResultado($this->reserva);

        $this->assertSame(Reserva::CUMPLIMIENTO_COMPLETADA, $this->reserva->fresh()->estado_cumplimiento);

        $this->servicio->vincularResultado($this->reserva, $this->resultado());

        $reserva = $this->reserva->fresh();

        $this->assertSame(Reserva::CUMPLIMIENTO_RESULTADO_LISTO, $reserva->estado_cumplimiento);
        $this->assertNull($reserva->resultado_entregado_en);
    }

    public function test_completed_fulfillment_survives_report_retention(): void
    {
        $this->servicio->confirmarAsistencia($this->reserva);
        $historial = $this->resultado();
        $this->servicio->vincularResultado($this->reserva, $historial);
        $this->servicio->entregarResultado($this->reserva);

        $historial->delete();

        $reserva = $this->reserva->fresh();

        $this->assertNull($reserva->resultado_historial_id);
        $this->assertNotNull($reserva->resultado_entregado_en);
        $this->assertSame(Reserva::CUMPLIMIENTO_COMPLETADA, $reserva->estado_cumplimiento);
    }
}
