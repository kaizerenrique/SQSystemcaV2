<?php

namespace Tests\Feature;

use App\Models\Laboratorio;
use App\Models\LaboratorioPrueba;
use App\Models\MetodoPagoLaboratorio;
use App\Models\Persona;
use App\Models\Reserva;
use App\Models\ReservaItem;
use App\Models\ReservaPago;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationDomainModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_keeps_a_quote_and_test_price_snapshot_for_a_reservation(): void
    {
        $laboratorio = Laboratorio::factory()->create();
        $comprador = User::factory()->create();
        $paciente = Persona::factory()->create(['fnacimiento' => '1990-04-12']);
        $prueba = LaboratorioPrueba::factory()->create([
            'laboratorio_id' => $laboratorio->id,
            'nombre' => 'Hemograma completo',
            'precio_usd' => 12.50,
        ]);
        $cotizadaEn = now()->startOfSecond();

        $reserva = Reserva::factory()->create([
            'laboratorio_id' => $laboratorio->id,
            'user_id' => $comprador->id,
            'persona_id' => $paciente->id,
            'fecha_nacimiento_paciente' => $paciente->fnacimiento,
            'total_usd' => 12.50,
            'tasa_bcv' => 36.500000,
            'total_bs' => 456.25,
            'tasa_observada_en' => $cotizadaEn,
            'cotizacion_aceptada_en' => $cotizadaEn,
            'cotizacion_expira_en' => $cotizadaEn->copy()->addHours(6),
        ]);
        $item = ReservaItem::create([
            'laboratorio_id' => $laboratorio->id,
            'reserva_id' => $reserva->id,
            'laboratorio_prueba_id' => $prueba->id,
            'nombre_prueba' => $prueba->nombre,
            'precio_unitario_usd' => $prueba->precio_usd,
            'cantidad' => 1,
            'subtotal_usd' => 12.50,
        ]);

        $prueba->update(['precio_usd' => 15.00]);

        $this->assertSame('12.50', $reserva->fresh()->total_usd);
        $this->assertSame('456.25', $reserva->fresh()->total_bs);
        $this->assertSame('12.50', $item->fresh()->precio_unitario_usd);
        $this->assertEquals(6, $reserva->fresh()->cotizacion_aceptada_en->diffInHours(
            $reserva->fresh()->cotizacion_expira_en
        ));
        $this->assertTrue($reserva->fresh()->paciente->is($paciente));
    }

    public function test_a_reservation_cannot_contain_a_test_from_another_laboratory(): void
    {
        $laboratorioUno = Laboratorio::factory()->create();
        $laboratorioDos = Laboratorio::factory()->create();
        $reserva = Reserva::factory()->create(['laboratorio_id' => $laboratorioUno->id]);
        $pruebaOtroLaboratorio = LaboratorioPrueba::factory()->create([
            'laboratorio_id' => $laboratorioDos->id,
        ]);

        $this->expectException(QueryException::class);

        ReservaItem::create([
            'laboratorio_id' => $laboratorioUno->id,
            'reserva_id' => $reserva->id,
            'laboratorio_prueba_id' => $pruebaOtroLaboratorio->id,
            'nombre_prueba' => $pruebaOtroLaboratorio->nombre,
            'precio_unitario_usd' => $pruebaOtroLaboratorio->precio_usd,
            'cantidad' => 1,
            'subtotal_usd' => $pruebaOtroLaboratorio->precio_usd,
        ]);
    }

    public function test_manual_payment_records_keep_the_selected_method_and_are_not_verified_automatically(): void
    {
        $laboratorio = Laboratorio::factory()->create();
        $reserva = Reserva::factory()->create(['laboratorio_id' => $laboratorio->id]);
        $metodoPago = MetodoPagoLaboratorio::factory()->pagoMovil()->create([
            'laboratorio_id' => $laboratorio->id,
            'codigo_banco' => '0102',
            'telefono' => '04141234567',
            'identificacion' => '12345678',
        ]);

        $pago = ReservaPago::create([
            'laboratorio_id' => $laboratorio->id,
            'reserva_id' => $reserva->id,
            'metodo_pago_laboratorio_id' => $metodoPago->id,
            'metodo' => $metodoPago->metodo,
            'destino_snapshot' => [
                'codigo_banco' => $metodoPago->codigo_banco,
                'telefono' => $metodoPago->telefono,
                'identificacion' => $metodoPago->identificacion,
            ],
            'monto_bs' => $reserva->total_bs,
            'estado' => 'pendiente_comprobante',
        ]);

        $this->assertSame('pago_movil', $pago->fresh()->metodo);
        $this->assertSame('0102', $pago->fresh()->destino_snapshot['codigo_banco']);
        $this->assertNull($pago->fresh()->verificado_en);
    }
}
