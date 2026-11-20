<?php

namespace Tests\Feature;

use App\Livewire\Laboratorio\GestionCatalogo;
use App\Livewire\Laboratorio\GestionReservas;
use App\Livewire\Reservas\MisReservas;
use App\Models\Laboratorio;
use App\Models\MetodoPagoLaboratorio;
use App\Models\Reserva;
use App\Models\ReservaPago;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class LaboratorioReservasTest extends TestCase
{
    use RefreshDatabase;

    public function test_laboratory_can_configure_its_profile_catalog_and_mobile_payment_method(): void
    {
        [$usuario, $laboratorio] = $this->crearLaboratorioUsuario();

        Livewire::actingAs($usuario)->test(GestionCatalogo::class)
            ->set('direccion', 'Av. Principal, Caracas')
            ->set('horarios.lunes.desde', '08:00')
            ->set('horarios.lunes.hasta', '16:00')
            ->call('guardarUbicacion')
            ->set('nombrePrueba', 'Perfil lipídico')
            ->set('descripcionPrueba', 'Análisis de lípidos')
            ->set('precioUsd', '12.50')
            ->call('guardarPrueba')
            ->set('pagoMovil.titular', 'Laboratorio Ejemplo')
            ->set('pagoMovil.tipo_identificacion', 'J')
            ->set('pagoMovil.identificacion', 'J123456789')
            ->set('pagoMovil.codigo_banco', '0102')
            ->set('pagoMovil.telefono', '04141234567')
            ->call('guardarMetodo', MetodoPagoLaboratorio::METODO_PAGO_MOVIL)
            ->assertHasNoErrors();

        $this->assertSame('Av. Principal, Caracas', $laboratorio->fresh()->direccion);
        $this->assertSame('12.50', $laboratorio->pruebas()->first()->precio_usd);
        $this->assertDatabaseHas('metodos_pago_laboratorio', [
            'laboratorio_id' => $laboratorio->id,
            'metodo' => MetodoPagoLaboratorio::METODO_PAGO_MOVIL,
            'codigo_banco' => '0102',
            'telefono' => '04141234567',
        ]);
    }

    public function test_customer_uploads_a_private_payment_proof_for_its_reservation(): void
    {
        $this->crearRol('Usuario');
        $usuario = User::factory()->create();
        $usuario->assignRole('Usuario');
        $laboratorio = Laboratorio::factory()->create();
        $metodo = MetodoPagoLaboratorio::factory()->pagoMovil()->create([
            'laboratorio_id' => $laboratorio->id,
        ]);
        $reserva = Reserva::factory()->create([
            'laboratorio_id' => $laboratorio->id,
            'user_id' => $usuario->id,
            'estado' => Reserva::ESTADO_PENDIENTE_PAGO,
            'cotizacion_expira_en' => now()->addHours(6),
        ]);
        Storage::fake('local');

        Livewire::actingAs($usuario)->test(MisReservas::class)
            ->set('metodoPagoId', $metodo->id)
            ->set('referencia', 'REF-001')
            ->set('comprobante', UploadedFile::fake()->create('pago.pdf', 100, 'application/pdf'))
            ->call('enviarComprobante', $reserva->id)
            ->assertHasNoErrors();

        $pago = $reserva->fresh()->pagos()->firstOrFail();
        $this->assertSame(ReservaPago::ESTADO_COMPROBANTE_RECIBIDO, $pago->estado);
        $this->assertSame('REF-001', $pago->referencia);
        Storage::disk('local')->assertExists($pago->comprobante_path);

        $otroUsuario = User::factory()->create();
        $otroUsuario->assignRole('Usuario');
        $this->actingAs($otroUsuario)
            ->get(route('reservas.pagos.comprobante', $pago))
            ->assertForbidden();

        $this->actingAs($usuario)
            ->get(route('reservas.pagos.comprobante', $pago))
            ->assertOk();
    }

    public function test_customer_sees_all_active_reservations_across_laboratories(): void
    {
        $this->crearRol('Usuario');
        $cliente = User::factory()->create();
        $cliente->assignRole('Usuario');
        $laboratorioUno = Laboratorio::factory()->create(['nombre' => 'Laboratorio Activo Uno']);
        $laboratorioDos = Laboratorio::factory()->create(['nombre' => 'Laboratorio Activo Dos']);
        $laboratorioInactivo = Laboratorio::factory()->create(['nombre' => 'Laboratorio Inactivo']);

        Reserva::factory()->create([
            'user_id' => $cliente->id,
            'laboratorio_id' => $laboratorioUno->id,
            'estado' => Reserva::ESTADO_PENDIENTE_PAGO,
            'cotizacion_expira_en' => now()->addHour(),
        ]);
        Reserva::factory()->create([
            'user_id' => $cliente->id,
            'laboratorio_id' => $laboratorioDos->id,
            'estado' => Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO,
        ]);
        Reserva::factory()->create([
            'user_id' => $cliente->id,
            'laboratorio_id' => $laboratorioInactivo->id,
            'estado' => Reserva::ESTADO_CANCELADA,
        ]);
        Reserva::factory()->create([
            'user_id' => $cliente->id,
            'laboratorio_id' => $laboratorioInactivo->id,
            'estado' => Reserva::ESTADO_PENDIENTE_PAGO,
            'cotizacion_expira_en' => now()->subMinute(),
        ]);

        Livewire::actingAs($cliente)->test(MisReservas::class)
            ->assertSee('Reservas activas')
            ->assertSee('Laboratorio Activo Uno')
            ->assertSee('Laboratorio Activo Dos')
            ->assertDontSee('Laboratorio Inactivo');
    }

    public function test_laboratory_verifies_payment_rejects_reservation_and_records_manual_refund(): void
    {
        [$usuario, $laboratorio] = $this->crearLaboratorioUsuario();
        Storage::fake('local');
        $reserva = Reserva::factory()->create([
            'laboratorio_id' => $laboratorio->id,
            'estado' => Reserva::ESTADO_PENDIENTE_PAGO,
        ]);
        $metodo = MetodoPagoLaboratorio::factory()->create([
            'laboratorio_id' => $laboratorio->id,
        ]);
        $pago = $reserva->pagos()->create([
            'laboratorio_id' => $laboratorio->id,
            'metodo_pago_laboratorio_id' => $metodo->id,
            'metodo' => $metodo->metodo,
            'monto_bs' => $reserva->total_bs,
            'estado' => ReservaPago::ESTADO_COMPROBANTE_RECIBIDO,
            'referencia' => 'REF-002',
            'comprobante_path' => 'reservas/1/comprobantes/pago.pdf',
            'comprobante_enviado_en' => now(),
        ]);
        Storage::disk('local')->put($pago->comprobante_path, 'comprobante');

        Livewire::actingAs($usuario)->test(GestionReservas::class)
            ->call('verificarPago', $pago->id)
            ->assertHasNoErrors()
            ->assertSet('motivo', '')
            ->set('motivo', 'No hay disponibilidad para esa fecha')
            ->call('rechazarReserva', $reserva->id)
            ->assertHasNoErrors()
            ->set('referenciaReembolso', 'REF-DEV-002')
            ->call('registrarReembolso', $pago->id)
            ->assertHasNoErrors();

        $this->assertSame(Reserva::ESTADO_RECHAZADA, $reserva->fresh()->estado);
        $this->assertSame(ReservaPago::ESTADO_REEMBOLSADO, $pago->fresh()->estado);
        $this->assertSame('REF-DEV-002', $pago->fresh()->referencia_reembolso);
        $this->assertNotNull($pago->fresh()->reembolsado_en);
    }

    public function test_laboratory_can_reject_a_proof_and_customer_can_submit_another_before_expiry(): void
    {
        [$laboratorioUsuario, $laboratorio] = $this->crearLaboratorioUsuario();
        $this->crearRol('Usuario');
        $cliente = User::factory()->create();
        $cliente->assignRole('Usuario');
        $metodo = MetodoPagoLaboratorio::factory()->create(['laboratorio_id' => $laboratorio->id]);
        $reserva = Reserva::factory()->create([
            'laboratorio_id' => $laboratorio->id,
            'user_id' => $cliente->id,
            'estado' => Reserva::ESTADO_PENDIENTE_PAGO,
            'cotizacion_expira_en' => now()->addHours(2),
        ]);
        Storage::fake('local');
        $pago = $reserva->pagos()->create([
            'laboratorio_id' => $laboratorio->id,
            'metodo_pago_laboratorio_id' => $metodo->id,
            'metodo' => $metodo->metodo,
            'monto_bs' => $reserva->total_bs,
            'estado' => ReservaPago::ESTADO_COMPROBANTE_RECIBIDO,
            'referencia' => 'REF-003',
            'comprobante_path' => 'reservas/1/comprobantes/anterior.pdf',
            'comprobante_enviado_en' => now(),
        ]);
        Storage::disk('local')->put($pago->comprobante_path, 'comprobante');

        Livewire::actingAs($laboratorioUsuario)->test(GestionReservas::class)
            ->set('motivo', 'La imagen está borrosa')
            ->call('rechazarComprobante', $pago->id)
            ->assertHasNoErrors();

        $this->assertSame(ReservaPago::ESTADO_RECHAZADO, $pago->fresh()->estado);
        $this->assertSame('La imagen está borrosa', $pago->fresh()->observacion_rechazo);

        Livewire::actingAs($cliente)->test(MisReservas::class)
            ->set('metodoPagoId', $metodo->id)
            ->set('referencia', 'REF-004')
            ->set('comprobante', UploadedFile::fake()->create('nuevo.pdf', 100, 'application/pdf'))
            ->call('enviarComprobante', $reserva->id)
            ->assertHasNoErrors();

        $this->assertSame(2, $reserva->fresh()->pagos()->count());
        $this->assertSame(
            ReservaPago::ESTADO_COMPROBANTE_RECIBIDO,
            $reserva->fresh()->pagos()->latest('id')->firstOrFail()->estado,
        );
    }

    public function test_non_laboratory_users_cannot_open_laboratory_reservation_management(): void
    {
        $this->crearRol('Usuario');
        $usuario = User::factory()->create();
        $usuario->assignRole('Usuario');

        Livewire::actingAs($usuario)->test(GestionReservas::class)
            ->assertForbidden();
    }

    private function crearLaboratorioUsuario(): array
    {
        $this->crearRol('Laboratorio');
        $usuario = User::factory()->create();
        $usuario->assignRole('Laboratorio');
        $laboratorio = $usuario->laboratorio()->create([
            'rif' => 'J-12345678-9',
            'nombre' => 'Laboratorio Ejemplo',
            'direccion' => 'Dirección de prueba',
            'horario_atencion' => ['lunes' => ['desde' => '08:00', 'hasta' => '16:00']],
        ]);

        return [$usuario, $laboratorio];
    }

    private function crearRol(string $nombre): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::findOrCreate($nombre, 'web');
    }
}
