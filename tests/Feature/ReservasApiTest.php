<?php

namespace Tests\Feature;

use App\Mail\ResultadoDisponible;
use App\Models\Laboratorio;
use App\Models\MetodoPagoLaboratorio;
use App\Models\Reserva;
use App\Models\ReservaPago;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReservasApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_lab_can_list_and_view_only_its_reservations_with_test_codes(): void
    {
        [$user, $laboratorio] = $this->crearLaboratorio('J-11111111-1');
        [, $otroLaboratorio] = $this->crearLaboratorio('J-22222222-2');
        $reserva = $this->crearReserva($laboratorio);
        $reservaAjena = $this->crearReserva($otroLaboratorio);
        Sanctum::actingAs($user, ['read']);

        $this->getJson('/api/laboratorio/reservas')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $reserva->id)
            ->assertJsonPath('data.0.items.0.codigo_alterno', 'HEM-001')
            ->assertJsonPath('data.0.paciente.cedula', $reserva->paciente_cedula)
            ->assertJsonMissing(['email' => $reserva->comprador->email]);

        $this->getJson('/api/laboratorio/reservas/'.$reserva->id)
            ->assertOk()
            ->assertJsonPath('data.items.0.codigo_alterno', 'HEM-001');

        $this->getJson('/api/laboratorio/reservas/'.$reservaAjena->id)
            ->assertNotFound();
    }

    public function test_reservation_api_enforces_token_abilities_and_lab_scope(): void
    {
        [$firstUser, $firstLab] = $this->crearLaboratorio('J-11111111-1');
        [, $secondLab] = $this->crearLaboratorio('J-22222222-2');
        $foreignReservation = $this->crearReserva($secondLab, Reserva::ESTADO_ACEPTADA);
        Sanctum::actingAs($firstUser, ['read']);

        $this->getJson('/api/laboratorio/reservas')->assertOk();
        $this->patchJson('/api/laboratorio/reservas/'.$foreignReservation->id.'/asistencia', [
            'asistio' => true,
        ])->assertForbidden();

        Sanctum::actingAs($firstUser, ['update']);
        $this->patchJson('/api/laboratorio/reservas/'.$foreignReservation->id.'/asistencia', [
            'asistio' => true,
        ])->assertNotFound();

        $this->assertSame(Reserva::ESTADO_ACEPTADA, $foreignReservation->fresh()->estado);
        $this->assertSame($firstLab->id, $firstUser->laboratorio->id);
    }

    public function test_lab_can_accept_or_reject_only_paid_reservations(): void
    {
        [$user, $laboratorio] = $this->crearLaboratorio();
        $sinPago = $this->crearReserva($laboratorio, Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO);
        $aceptada = $this->crearReserva($laboratorio, Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO);
        $rechazada = $this->crearReserva($laboratorio, Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO);
        $pagoAceptada = $this->crearPagoVerificado($aceptada);
        $pagoRechazada = $this->crearPagoVerificado($rechazada);
        Sanctum::actingAs($user, ['update']);

        $this->patchJson('/api/laboratorio/reservas/'.$sinPago->id.'/decision', [
            'decision' => 'aceptar',
        ])->assertUnprocessable();
        $this->assertSame(Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO, $sinPago->fresh()->estado);

        $this->patchJson('/api/laboratorio/reservas/'.$aceptada->id.'/decision', [
            'decision' => 'aceptar',
        ])
            ->assertOk()
            ->assertJsonPath('data.estado', Reserva::ESTADO_ACEPTADA);
        $this->assertSame(ReservaPago::ESTADO_VERIFICADO, $pagoAceptada->fresh()->estado);

        $this->patchJson('/api/laboratorio/reservas/'.$rechazada->id.'/decision', [
            'decision' => 'rechazar',
            'observacion' => 'Sin disponibilidad para la fecha solicitada',
        ])
            ->assertOk()
            ->assertJsonPath('data.estado', Reserva::ESTADO_RECHAZADA);
        $this->assertSame(ReservaPago::ESTADO_REEMBOLSO_PENDIENTE, $pagoRechazada->fresh()->estado);
    }

    public function test_lab_cannot_accept_a_reservation_with_a_test_missing_its_code(): void
    {
        [$user, $laboratorio] = $this->crearLaboratorio();
        $reserva = $this->crearReserva($laboratorio, Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO, false);
        $this->crearPagoVerificado($reserva);
        Sanctum::actingAs($user, ['update']);

        $this->patchJson('/api/laboratorio/reservas/'.$reserva->id.'/decision', [
            'decision' => 'aceptar',
        ])->assertUnprocessable();

        $this->assertSame(Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO, $reserva->fresh()->estado);
    }

    public function test_lab_can_record_attendance_or_no_show_for_accepted_reservations(): void
    {
        [$user, $laboratorio] = $this->crearLaboratorio();
        $asistio = $this->crearReserva($laboratorio, Reserva::ESTADO_ACEPTADA);
        $noAsistio = $this->crearReserva($laboratorio, Reserva::ESTADO_ACEPTADA);
        Sanctum::actingAs($user, ['update']);

        $this->patchJson('/api/laboratorio/reservas/'.$asistio->id.'/asistencia', [
            'asistio' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.estado_cumplimiento', Reserva::CUMPLIMIENTO_EN_PROCESO);

        $this->patchJson('/api/laboratorio/reservas/'.$noAsistio->id.'/asistencia', [
            'asistio' => false,
            'motivo' => 'El paciente no se presentó',
        ])
            ->assertOk()
            ->assertJsonPath('data.estado_cumplimiento', Reserva::CUMPLIMIENTO_NO_ASISTIO);
    }

    public function test_lab_can_upload_result_for_exact_reservation_and_notify_patient_once(): void
    {
        [$user, $laboratorio] = $this->crearLaboratorio();
        $reserva = $this->crearReserva($laboratorio, Reserva::ESTADO_ACEPTADA);
        $this->app['config']->set('app.url', 'http://localhost');
        Storage::fake('local');
        Mail::fake();
        Sanctum::actingAs($user, ['create', 'update']);

        $code = Str::random(21);
        $this->postJson('/api/laboratorio/reservas/'.$reserva->id.'/resultado', [
            'file' => 'data:application/pdf;base64,'.base64_encode("%PDF-1.4\nresultado"),
            'persona_id' => $reserva->persona_id,
            'url_code' => $code,
            'url_simbol' => "http://localhost/documentos/{$code}",
        ])
            ->assertCreated()
            ->assertJsonPath('reserva_id', $reserva->id)
            ->assertJsonPath('estado_cumplimiento', Reserva::CUMPLIMIENTO_RESULTADO_LISTO);

        $reserva->refresh();
        Storage::disk('local')->assertExists($reserva->resultadoHistorial->nombreArchivo);
        $this->assertSame(Reserva::CUMPLIMIENTO_RESULTADO_LISTO, $reserva->estado_cumplimiento);

        $this->postJson('/api/laboratorio/reservas/'.$reserva->id.'/resultado/notificar')
            ->assertOk()
            ->assertJsonPath('data.estado_cumplimiento', Reserva::CUMPLIMIENTO_RESULTADO_LISTO);
        $this->postJson('/api/laboratorio/reservas/'.$reserva->id.'/resultado/notificar')->assertOk();

        Mail::assertSent(ResultadoDisponible::class, 1);
        $this->assertNotNull($reserva->fresh()->resultado_entregado_en);
    }

    private function crearLaboratorio(string $rif = 'J-12345678-9'): array
    {
        $user = User::factory()->create();
        $laboratorio = $user->laboratorio()->create([
            'rif' => $rif,
            'nombre' => 'Laboratorio de prueba',
        ]);

        return [$user, $laboratorio];
    }

    private function crearReserva(
        Laboratorio $laboratorio,
        string $estado = Reserva::ESTADO_PENDIENTE_PAGO,
        bool $conCodigo = true,
    ): Reserva {
        $numeroPrueba = $laboratorio->pruebas()->count() + 1;
        $codigo = $conCodigo ? sprintf('HEM-%03d', $numeroPrueba) : null;
        $prueba = $laboratorio->pruebas()->create([
            'codigo_alterno' => $codigo,
            'nombre' => sprintf('Hemograma %03d', $numeroPrueba),
            'precio_usd' => '12.00',
            'activa' => true,
        ]);
        $reserva = Reserva::factory()->create([
            'laboratorio_id' => $laboratorio->id,
            'estado' => $estado,
            'fecha_preferida' => today()->subDay(),
            'hora_preferida' => '08:00:00',
        ]);
        $reserva->items()->create([
            'laboratorio_id' => $laboratorio->id,
            'laboratorio_prueba_id' => $prueba->id,
            'codigo_alterno' => $prueba->codigo_alterno,
            'nombre_prueba' => $prueba->nombre,
            'precio_unitario_usd' => $prueba->precio_usd,
            'cantidad' => 1,
            'subtotal_usd' => $prueba->precio_usd,
        ]);

        return $reserva;
    }

    private function crearPagoVerificado(Reserva $reserva): ReservaPago
    {
        $metodo = MetodoPagoLaboratorio::factory()->create([
            'laboratorio_id' => $reserva->laboratorio_id,
        ]);

        return $reserva->pagos()->create([
            'laboratorio_id' => $reserva->laboratorio_id,
            'metodo_pago_laboratorio_id' => $metodo->id,
            'metodo' => $metodo->metodo,
            'monto_bs' => $reserva->total_bs,
            'estado' => ReservaPago::ESTADO_VERIFICADO,
            'verificado_en' => now(),
        ]);
    }
}
