<?php

namespace Tests\Feature;

use App\Livewire\Laboratorio\GestionCatalogo;
use App\Livewire\Laboratorio\GestionPruebas;
use App\Livewire\Laboratorio\GestionReservas;
use App\Livewire\Reservas\MisReservas;
use App\Mail\ReembolsoRegistrado;
use App\Mail\ReservaCancelada;
use App\Mail\ResultadoDisponible;
use App\Models\Banco;
use App\Models\Estado;
use App\Models\Laboratorio;
use App\Models\MetodoPagoLaboratorio;
use App\Models\Municipio;
use App\Models\Parroquia;
use App\Models\Reserva;
use App\Models\ReservaPago;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class LaboratorioReservasTest extends TestCase
{
    use RefreshDatabase;

    public function test_laboratory_can_configure_its_profile_catalog_and_mobile_payment_method(): void
    {
        [$usuario, $laboratorio] = $this->crearLaboratorioUsuario();
        $estado = Estado::query()->findOrFail($laboratorio->estado_id);
        $municipio = Municipio::query()->findOrFail($laboratorio->municipio_id);
        $parroquia = Parroquia::query()->findOrFail($laboratorio->parroquia_id);

        $gestion = Livewire::actingAs($usuario)->test(GestionCatalogo::class)
            ->assertSeeHtml('wire:model.change="horarios.lunes_viernes.activo"');

        $gestion
            ->set('direccion', 'Av. Principal, Caracas')
            ->set('estadoId', (string) $estado->id)
            ->set('municipioId', (string) $municipio->id)
            ->set('parroquiaId', (string) $parroquia->id)
            ->set('latitud', '10.5000000')
            ->set('longitud', '-66.9000000')
            ->set('googlePlaceId', 'ChIJ-test-place-id')
            ->set('horarios.lunes_viernes.activo', true)
            ->set('horarios.lunes_viernes.desde', '08:00')
            ->set('horarios.lunes_viernes.hasta', '16:00')
            ->set('horarios.sabado.activo', true)
            ->set('horarios.sabado.desde', '09:00')
            ->set('horarios.sabado.hasta', '13:00')
            ->set('horarios.domingo.activo', false)
            ->call('guardarUbicacion')
            ->assertHasNoErrors()
            ->assertSet('direccion', 'Av. Principal, Caracas');

        $this->assertDatabaseHas('laboratorios', [
            'id' => $laboratorio->id,
            'direccion' => 'Av. Principal, Caracas',
        ]);

        Livewire::actingAs($usuario)->test(GestionPruebas::class)
            ->assertSee('Publicar una prueba')
            ->set('nombrePrueba', 'Perfil lipídico')
            ->set('descripcionPrueba', 'Análisis de lípidos')
            ->set('precioUsd', '12.50')
            ->call('guardarPrueba')
            ->assertHasNoErrors();

        $this->assertSame('Av. Principal, Caracas', $laboratorio->fresh()->direccion);
        $this->assertSame($estado->id, $laboratorio->fresh()->estado_id);
        $this->assertSame($municipio->id, $laboratorio->fresh()->municipio_id);
        $this->assertSame($parroquia->id, $laboratorio->fresh()->parroquia_id);
        $this->assertSame('10.5000000', $laboratorio->fresh()->latitud);
        $this->assertSame('-66.9000000', $laboratorio->fresh()->longitud);
        $this->assertSame('ChIJ-test-place-id', $laboratorio->fresh()->google_place_id);
        $this->assertSame(
            ['activo' => true, 'desde' => '08:00', 'hasta' => '16:00'],
            $laboratorio->fresh()->horario_atencion['lunes_viernes'],
        );
        $this->assertSame(
            ['activo' => true, 'desde' => '09:00', 'hasta' => '13:00'],
            $laboratorio->fresh()->horario_atencion['sabado'],
        );
        $this->assertFalse($laboratorio->fresh()->horario_atencion['domingo']['activo']);
        $this->get(route('catalogo.laboratorio', $laboratorio))
            ->assertOk()
            ->assertSee('Domingo:')
            ->assertSee('Cerrado');
        $this->assertSame('12.50', $laboratorio->pruebas()->first()->precio_usd);
    }

    public function test_laboratory_can_register_multiple_payment_destinations_per_type_from_bank_catalog(): void
    {
        [$usuario, $laboratorio] = $this->crearLaboratorioUsuario();
        Banco::create(['codigo' => '0102', 'nombre' => 'Banco de Venezuela', 'rif' => 'G200099999']);
        Banco::create(['codigo' => '0105', 'nombre' => 'Banco Mercantil', 'rif' => 'G200088888']);

        $gestion = Livewire::actingAs($usuario)->test(GestionCatalogo::class)
            ->assertSee('0102 · Banco de Venezuela')
            ->set('tipoMetodoPago', MetodoPagoLaboratorio::METODO_PAGO_MOVIL)
            ->set('titularMetodoPago', 'Laboratorio Ejemplo')
            ->set('tipoIdentificacionMetodoPago', 'J')
            ->set('identificacionMetodoPago', 'J123456789')
            ->set('codigoBancoMetodoPago', '0102')
            ->set('telefonoMetodoPago', '04141234567')
            ->call('guardarMetodoPago')
            ->assertHasNoErrors()
            ->set('tipoMetodoPago', MetodoPagoLaboratorio::METODO_PAGO_MOVIL)
            ->set('titularMetodoPago', 'Laboratorio Ejemplo')
            ->set('tipoIdentificacionMetodoPago', 'J')
            ->set('identificacionMetodoPago', 'J123456789')
            ->set('codigoBancoMetodoPago', '0105')
            ->set('telefonoMetodoPago', '04141234568')
            ->call('guardarMetodoPago')
            ->assertHasNoErrors()
            ->set('tipoMetodoPago', MetodoPagoLaboratorio::METODO_TRANSFERENCIA)
            ->set('titularMetodoPago', 'Laboratorio Ejemplo')
            ->set('tipoIdentificacionMetodoPago', 'J')
            ->set('identificacionMetodoPago', 'J123456789')
            ->set('codigoBancoMetodoPago', '0102')
            ->set('numeroCuentaMetodoPago', '01020000000000000000')
            ->call('guardarMetodoPago')
            ->assertHasNoErrors()
            ->assertSee('Banco Mercantil')
            ->assertSee('04141234568');

        $metodosMoviles = $laboratorio->metodosPago()
            ->where('metodo', MetodoPagoLaboratorio::METODO_PAGO_MOVIL)
            ->orderBy('id')
            ->get();
        $gestion->call('alternarMetodoPago', $metodosMoviles[0]->id)
            ->assertHasNoErrors()
            ->call('editarMetodoPago', $metodosMoviles[1]->id)
            ->assertSet('metodoPagoEditandoId', $metodosMoviles[1]->id)
            ->set('telefonoMetodoPago', '04141234569')
            ->call('guardarMetodoPago')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('metodos_pago_laboratorio', 3);
        $this->assertSame(
            2,
            $laboratorio->metodosPago()->where('metodo', MetodoPagoLaboratorio::METODO_PAGO_MOVIL)->count(),
        );
        $this->assertSame(
            1,
            $laboratorio->metodosPago()->where('metodo', MetodoPagoLaboratorio::METODO_TRANSFERENCIA)->count(),
        );
        $this->assertFalse($metodosMoviles[0]->fresh()->activo);
        $this->assertTrue($metodosMoviles[1]->fresh()->activo);
        $this->assertSame('04141234569', $metodosMoviles[1]->fresh()->telefono);
    }

    public function test_laboratory_catalog_and_configuration_are_separate_pages(): void
    {
        [$usuario] = $this->crearLaboratorioUsuario();
        Permission::findOrCreate('menuAdmin', 'web');
        Permission::findOrCreate('documentoslab', 'web');

        $this->actingAs($usuario)
            ->get(route('laboratorio.catalogo'))
            ->assertOk()
            ->assertSee('Publicar una prueba')
            ->assertSeeHtml('id="nombrePrueba"')
            ->assertDontSee('Dirección y horario')
            ->assertDontSee('Días no laborables');

        $this->get(route('laboratorio.configuracion-catalogo'))
            ->assertOk()
            ->assertSee('Configuración de catálogo')
            ->assertSee('Dirección y horario')
            ->assertSee('Días no laborables')
            ->assertDontSeeHtml('id="nombrePrueba"');
    }

    public function test_payment_destination_requires_a_bank_from_the_catalog(): void
    {
        [$usuario, $laboratorio] = $this->crearLaboratorioUsuario();

        Livewire::actingAs($usuario)->test(GestionCatalogo::class)
            ->set('tipoMetodoPago', MetodoPagoLaboratorio::METODO_PAGO_MOVIL)
            ->set('titularMetodoPago', 'Laboratorio Ejemplo')
            ->set('tipoIdentificacionMetodoPago', 'J')
            ->set('identificacionMetodoPago', 'J123456789')
            ->set('codigoBancoMetodoPago', '9999')
            ->set('telefonoMetodoPago', '04141234567')
            ->call('guardarMetodoPago')
            ->assertHasErrors('codigoBancoMetodoPago');

        $this->assertSame(0, $laboratorio->metodosPago()->count());
    }

    public function test_location_rejects_municipality_from_another_state(): void
    {
        [$usuario] = $this->crearLaboratorioUsuario();
        $estado = Estado::create(['estado' => 'Estado A', 'iso' => 'VE-A']);
        $otroEstado = Estado::create(['estado' => 'Estado B', 'iso' => 'VE-B']);
        $municipio = $otroEstado->municipios()->create(['municipio' => 'Municipio B']);
        $parroquia = $municipio->parroquias()->create(['parroquia' => 'Parroquia B']);

        Livewire::actingAs($usuario)->test(GestionCatalogo::class)
            ->set('direccion', 'Dirección')
            ->set('estadoId', (string) $estado->id)
            ->set('municipioId', (string) $municipio->id)
            ->set('parroquiaId', (string) $parroquia->id)
            ->call('guardarUbicacion')
            ->assertHasErrors('municipioId');
    }

    public function test_laboratory_can_add_and_remove_a_non_working_date(): void
    {
        [$usuario, $laboratorio] = $this->crearLaboratorioUsuario();
        $fecha = today()->addDay()->toDateString();

        $gestion = Livewire::actingAs($usuario)->test(GestionCatalogo::class)
            ->set('fechaNoLaborable', $fecha)
            ->set('motivoNoLaborable', 'Mantenimiento')
            ->call('agregarDiaNoLaborable')
            ->assertHasNoErrors();

        $diaNoLaborable = $laboratorio->diasNoLaborables()->sole();
        $this->assertSame($fecha, $diaNoLaborable->fecha->toDateString());
        $this->assertSame('Mantenimiento', $diaNoLaborable->motivo);
        $gestion->set('fechaNoLaborable', $fecha)
            ->call('agregarDiaNoLaborable')
            ->assertHasErrors('fechaNoLaborable')
            ->call('eliminarDiaNoLaborable', $diaNoLaborable->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('dias_no_laborables', ['id' => $diaNoLaborable->id]);
    }

    public function test_active_schedule_requires_both_opening_and_closing_times(): void
    {
        [$usuario] = $this->crearLaboratorioUsuario();

        Livewire::actingAs($usuario)->test(GestionCatalogo::class)
            ->set('horarios.lunes_viernes.activo', true)
            ->set('horarios.lunes_viernes.desde', '08:00')
            ->set('horarios.lunes_viernes.hasta', '')
            ->call('guardarUbicacion')
            ->assertHasErrors('horarios.lunes_viernes.hasta');
    }

    public function test_schedule_editor_initializes_missing_fields_from_saved_schedule(): void
    {
        [$usuario, $laboratorio] = $this->crearLaboratorioUsuario();
        $laboratorio->update([
            'horario_atencion' => [
                'lunes_viernes' => ['desde' => '08:00', 'hasta' => '16:00'],
                'sabado' => ['desde' => '09:00'],
                'domingo' => null,
            ],
        ]);

        Livewire::actingAs($usuario)->test(GestionCatalogo::class)
            ->assertSet('horarios.lunes_viernes.activo', false)
            ->assertSet('horarios.lunes_viernes.desde', '08:00')
            ->assertSet('horarios.sabado.activo', false)
            ->assertSet('horarios.sabado.hasta', '')
            ->assertSet('horarios.domingo.activo', false)
            ->assertHasNoErrors();
    }

    public function test_schedule_editor_migrates_saved_daily_hours_to_grouped_fields(): void
    {
        [$usuario, $laboratorio] = $this->crearLaboratorioUsuario();
        $laboratorio->update([
            'horario_atencion' => [
                'lunes' => ['desde' => '08:00', 'hasta' => '16:00'],
                'martes' => ['desde' => '09:00', 'hasta' => '17:00'],
                'sabado' => ['desde' => '10:00', 'hasta' => '14:00'],
            ],
        ]);

        Livewire::actingAs($usuario)->test(GestionCatalogo::class)
            ->assertSet('horarios.lunes_viernes.activo', true)
            ->assertSet('horarios.lunes_viernes.desde', '08:00')
            ->assertSet('horarios.lunes_viernes.hasta', '16:00')
            ->assertSet('horarios.sabado.activo', true)
            ->assertSet('horarios.sabado.desde', '10:00')
            ->assertSet('horarios.domingo.activo', false)
            ->assertHasNoErrors();
    }

    public function test_deactivating_a_legacy_weekend_schedule_persists_as_closed_in_catalog(): void
    {
        [$usuario, $laboratorio] = $this->crearLaboratorioUsuario();
        $laboratorio->update([
            'horario_atencion' => [
                'lunes' => ['desde' => '08:00', 'hasta' => '16:00'],
                'domingo' => ['desde' => '09:00', 'hasta' => '13:00'],
            ],
        ]);

        Livewire::actingAs($usuario)->test(GestionCatalogo::class)
            ->assertSet('horarios.domingo.activo', true)
            ->set('horarios.domingo.activo', false)
            ->call('guardarUbicacion')
            ->assertHasNoErrors()
            ->assertSet('horarios.domingo.activo', false);

        $this->assertFalse($laboratorio->fresh()->horario_atencion['domingo']['activo']);
        $this->assertSame(
            ['activo' => true, 'desde' => '08:00', 'hasta' => '16:00'],
            $laboratorio->fresh()->horario_atencion['lunes_viernes'],
        );
        $this->get(route('catalogo.laboratorio', $laboratorio))
            ->assertOk()
            ->assertDontSee('09:00–13:00');
    }

    public function test_customer_uploads_a_private_payment_proof_for_its_reservation(): void
    {
        $this->crearRol('Usuario');
        $usuario = User::factory()->create();
        $usuario->assignRole('Usuario');
        $laboratorio = Laboratorio::factory()->create();
        $banco = Banco::create([
            'codigo' => '0102',
            'nombre' => 'Banco de Prueba',
            'rif' => 'G200077777',
        ]);
        $metodo = MetodoPagoLaboratorio::factory()->pagoMovil()->create([
            'laboratorio_id' => $laboratorio->id,
            'codigo_banco' => $banco->codigo,
        ]);
        $reserva = Reserva::factory()->create([
            'laboratorio_id' => $laboratorio->id,
            'user_id' => $usuario->id,
            'estado' => Reserva::ESTADO_PENDIENTE_PAGO,
            'cotizacion_expira_en' => now()->addHours(6),
        ]);
        Storage::fake('local');

        Livewire::actingAs($usuario)->test(MisReservas::class)
            ->assertSee('Banco de Prueba')
            ->set('metodoPagoId', $metodo->id)
            ->set('referencia', 'REF-001')
            ->set('comprobante', UploadedFile::fake()->create('pago.pdf', 100, 'application/pdf'))
            ->call('enviarComprobante', $reserva->id)
            ->assertHasNoErrors();

        $pago = $reserva->fresh()->pagos()->firstOrFail();
        $this->assertSame(ReservaPago::ESTADO_COMPROBANTE_RECIBIDO, $pago->estado);
        $this->assertSame('REF-001', $pago->referencia);
        $this->assertSame('Banco de Prueba', $pago->destino_snapshot['banco_nombre']);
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
        Mail::fake();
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
            ->set('motivosRechazoReserva.'.$reserva->id, 'No hay disponibilidad para esa fecha')
            ->call('rechazarReserva', $reserva->id)
            ->assertHasNoErrors()
            ->set('referenciasReembolso.'.$pago->id, 'REF-DEV-002')
            ->call('registrarReembolso', $pago->id)
            ->assertHasNoErrors();

        $this->assertSame(Reserva::ESTADO_RECHAZADA, $reserva->fresh()->estado);
        $this->assertSame(ReservaPago::ESTADO_REEMBOLSADO, $pago->fresh()->estado);
        $this->assertSame('REF-DEV-002', $pago->fresh()->referencia_reembolso);
        $this->assertNotNull($pago->fresh()->reembolsado_en);
        Mail::assertSent(ReembolsoRegistrado::class, function (ReembolsoRegistrado $mail) use ($reserva): bool {
            $contenido = $mail->render();

            return $mail->hasTo($reserva->comprador->email)
                && str_contains($contenido, 'REF-DEV-002')
                && str_contains($contenido, 'Qslab Sistemas');
        });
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
            ->set('motivosComprobante.'.$pago->id, 'La imagen está borrosa')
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

    public function test_laboratory_cancellation_emails_the_customer(): void
    {
        [$laboratorioUsuario, $laboratorio] = $this->crearLaboratorioUsuario();
        $cliente = User::factory()->create();
        $reserva = Reserva::factory()->create([
            'laboratorio_id' => $laboratorio->id,
            'user_id' => $cliente->id,
            'estado' => Reserva::ESTADO_ACEPTADA,
        ]);
        Mail::fake();

        Livewire::actingAs($laboratorioUsuario)->test(GestionReservas::class)
            ->set('motivosCancelacion.'.$reserva->id, 'No hay disponibilidad')
            ->call('cancelarReserva', $reserva->id)
            ->assertHasNoErrors();

        $this->assertSame(Reserva::ESTADO_CANCELADA, $reserva->fresh()->estado);
        Mail::assertSent(ReservaCancelada::class, function (ReservaCancelada $mail) use ($cliente): bool {
            $contenido = $mail->render();

            return $mail->hasTo($cliente->email)
                && str_contains($contenido, 'Reserva cancelada')
                && str_contains($contenido, 'No hay disponibilidad')
                && str_contains($contenido, 'Qslab Sistemas');
        });
    }

    public function test_customer_cancellation_emails_the_customer(): void
    {
        $cliente = User::factory()->create();
        $reserva = Reserva::factory()->create([
            'user_id' => $cliente->id,
            'estado' => Reserva::ESTADO_PENDIENTE_PAGO,
        ]);
        Mail::fake();

        Livewire::actingAs($cliente)->test(MisReservas::class)
            ->call('cancelar', $reserva->id)
            ->assertHasNoErrors();

        $this->assertSame(Reserva::ESTADO_CANCELADA, $reserva->fresh()->estado);
        Mail::assertSent(ReservaCancelada::class, fn (ReservaCancelada $mail): bool => $mail->hasTo($cliente->email));
    }

    public function test_repeated_payment_and_reservation_fields_keep_independent_values(): void
    {
        [$usuario, $laboratorio] = $this->crearLaboratorioUsuario();
        $metodo = MetodoPagoLaboratorio::factory()->create(['laboratorio_id' => $laboratorio->id]);
        $reservas = collect([
            Reserva::factory()->create([
                'laboratorio_id' => $laboratorio->id,
                'estado' => Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO,
            ]),
            Reserva::factory()->create([
                'laboratorio_id' => $laboratorio->id,
                'estado' => Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO,
            ]),
        ]);
        $pagos = $reservas->map(fn (Reserva $reserva) => $reserva->pagos()->create([
            'laboratorio_id' => $laboratorio->id,
            'metodo_pago_laboratorio_id' => $metodo->id,
            'metodo' => $metodo->metodo,
            'monto_bs' => $reserva->total_bs,
            'estado' => ReservaPago::ESTADO_REEMBOLSO_PENDIENTE,
        ]));
        [$reservaUno, $reservaDos] = $reservas;
        [$pagoUno, $pagoDos] = $pagos;

        Livewire::actingAs($usuario)->test(GestionReservas::class)
            ->call('abrirDetalle', $reservaUno->id)
            ->assertSeeHtml('wire:model="motivosRechazoReserva.'.$reservaUno->id.'"')
            ->assertSeeHtml('wire:model="referenciasReembolso.'.$pagoUno->id.'"')
            ->call('abrirDetalle', $reservaDos->id)
            ->assertSeeHtml('wire:model="motivosRechazoReserva.'.$reservaDos->id.'"')
            ->assertSeeHtml('wire:model="referenciasReembolso.'.$pagoDos->id.'"')
            ->set('motivosRechazoReserva.'.$reservaUno->id, 'Motivo uno')
            ->set('motivosRechazoReserva.'.$reservaDos->id, 'Motivo dos')
            ->set('motivosCancelacion.'.$reservaUno->id, 'Cancelación uno')
            ->set('motivosCancelacion.'.$reservaDos->id, 'Cancelación dos')
            ->set('referenciasReembolso.'.$pagoUno->id, 'REF-UNO')
            ->set('referenciasReembolso.'.$pagoDos->id, 'REF-DOS')
            ->assertSet('motivosRechazoReserva.'.$reservaUno->id, 'Motivo uno')
            ->assertSet('motivosRechazoReserva.'.$reservaDos->id, 'Motivo dos')
            ->assertSet('referenciasReembolso.'.$pagoUno->id, 'REF-UNO')
            ->assertSet('referenciasReembolso.'.$pagoDos->id, 'REF-DOS');
    }

    public function test_laboratory_reservations_are_shown_with_their_status_and_next_action(): void
    {
        [$usuario, $laboratorio] = $this->crearLaboratorioUsuario();
        $reserva = Reserva::factory()->create([
            'laboratorio_id' => $laboratorio->id,
            'estado' => Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO,
        ]);
        $otraReserva = Reserva::factory()->create([
            'laboratorio_id' => Laboratorio::factory()->create()->id,
        ]);

        Livewire::actingAs($usuario)->test(GestionReservas::class)
            ->assertSee('Reserva #'.$reserva->id)
            ->assertSee('Pendiente de revisión del laboratorio')
            ->assertSee('Revisar pago')
            ->assertDontSee('Reserva #'.$otraReserva->id);
    }

    public function test_laboratory_cards_show_the_next_fulfillment_action(): void
    {
        [$usuario, $laboratorio] = $this->crearLaboratorioUsuario();

        $porAsistencia = Reserva::factory()->create([
            'laboratorio_id' => $laboratorio->id,
            'estado' => Reserva::ESTADO_ACEPTADA,
            'estado_cumplimiento' => Reserva::CUMPLIMIENTO_PROGRAMADA,
            'fecha_preferida' => now()->subDay()->toDateString(),
            'hora_preferida' => '08:00:00',
        ]);

        Livewire::actingAs($usuario)->test(GestionReservas::class)
            ->assertSee('Confirmar asistencia')
            ->call('confirmarAsistencia', $porAsistencia->id)
            ->assertHasNoErrors()
            ->assertSet('filtro', 'todas');

        $porNotificar = Reserva::factory()->create([
            'laboratorio_id' => $laboratorio->id,
            'estado' => Reserva::ESTADO_ACEPTADA,
            'estado_cumplimiento' => Reserva::CUMPLIMIENTO_RESULTADO_LISTO,
            'asistencia_confirmada_en' => now()->subDay(),
            'resultado_subido_en' => now()->subDay(),
        ]);

        Livewire::actingAs($usuario)->test(GestionReservas::class)
            ->assertSee('Notificar resultado')
            ->call('abrirDetalle', $porNotificar->id)
            ->assertSet('mostrarDetalle', true);
    }

    public function test_non_laboratory_users_cannot_open_laboratory_reservation_management(): void
    {
        $this->crearRol('Usuario');
        $usuario = User::factory()->create();
        $usuario->assignRole('Usuario');

        Livewire::actingAs($usuario)->test(GestionReservas::class)
            ->assertForbidden();
    }


    public function test_laboratory_completes_the_reservation_after_delivering_the_result(): void
    {
        [$usuario, $laboratorio] = $this->crearLaboratorioUsuario();
        Mail::fake();
        Storage::fake('local');

        $reserva = Reserva::factory()->create([
            'laboratorio_id' => $laboratorio->id,
            'estado' => Reserva::ESTADO_ACEPTADA,
            'estado_cumplimiento' => Reserva::CUMPLIMIENTO_PROGRAMADA,
            'fecha_preferida' => now()->subDay()->toDateString(),
            'hora_preferida' => '08:00:00',
        ]);

        Livewire::actingAs($usuario)->test(GestionReservas::class)
            ->call('abrirDetalle', $reserva->id)
            ->assertSet('mostrarDetalle', true)
            ->call('confirmarAsistencia', $reserva->id)
            ->assertHasNoErrors();

        $this->assertSame(Reserva::CUMPLIMIENTO_EN_PROCESO, $reserva->fresh()->estado_cumplimiento);

        // El PDF llega desde la aplicación de laboratorio por la API.
        config(['app.url' => 'http://localhost']);
        $codigo = Str::random(21);
        Sanctum::actingAs($usuario);

        $this->postJson('/api/subir-documento', [
            'file' => 'data:application/pdf;base64,'.base64_encode("%PDF-1.4\nresultado"),
            'persona_id' => $reserva->persona_id,
            'url_code' => $codigo,
            'url_simbol' => "http://localhost/documentos/{$codigo}",
        ])->assertCreated();

        $this->app['auth']->forgetGuards();

        $reserva->refresh();

        $this->assertSame(Reserva::CUMPLIMIENTO_RESULTADO_LISTO, $reserva->estado_cumplimiento);
        $this->assertNotNull($reserva->resultadoHistorial);
        Storage::disk('local')->assertExists($reserva->resultadoHistorial->nombreArchivo);

        Livewire::actingAs($usuario)->test(GestionReservas::class)
            ->call('abrirDetalle', $reserva->id)
            ->call('notificarResultado', $reserva->id)
            ->assertHasNoErrors();

        $reserva->refresh();

        $this->assertSame(Reserva::CUMPLIMIENTO_COMPLETADA, $reserva->estado_cumplimiento);
        $this->assertNotNull($reserva->cumplimiento_completado_en);

        Mail::assertSent(ResultadoDisponible::class, fn ($mail) => $mail->reserva->is($reserva));
    }

    public function test_laboratory_can_mark_the_reservation_as_no_show(): void
    {
        [$usuario, $laboratorio] = $this->crearLaboratorioUsuario();

        $reserva = Reserva::factory()->create([
            'laboratorio_id' => $laboratorio->id,
            'estado' => Reserva::ESTADO_ACEPTADA,
            'estado_cumplimiento' => Reserva::CUMPLIMIENTO_PROGRAMADA,
        ]);

        Livewire::actingAs($usuario)->test(GestionReservas::class)
            ->call('abrirDetalle', $reserva->id)
            ->set('motivoInasistencia', 'El paciente no se presentó')
            ->call('marcarInasistencia')
            ->assertHasNoErrors();

        $reserva->refresh();

        $this->assertSame(Reserva::CUMPLIMIENTO_NO_ASISTIO, $reserva->estado_cumplimiento);
        $this->assertSame('El paciente no se presentó', $reserva->motivo_no_asistio);
    }


    public function test_laboratory_can_filter_reservations_by_fulfillment_queue(): void
    {
        [$usuario, $laboratorio] = $this->crearLaboratorioUsuario();

        $programada = Reserva::factory()->create([
            'laboratorio_id' => $laboratorio->id,
            'estado' => Reserva::ESTADO_ACEPTADA,
            'estado_cumplimiento' => Reserva::CUMPLIMIENTO_PROGRAMADA,
            'fecha_preferida' => now()->subDay()->toDateString(),
            'hora_preferida' => '08:00:00',
        ]);

        $porNotificar = Reserva::factory()->create([
            'laboratorio_id' => $laboratorio->id,
            'estado' => Reserva::ESTADO_ACEPTADA,
            'estado_cumplimiento' => Reserva::CUMPLIMIENTO_RESULTADO_LISTO,
            'asistencia_confirmada_en' => now()->subDay(),
            'resultado_subido_en' => now()->subDay(),
        ]);

        Livewire::actingAs($usuario)->test(GestionReservas::class)
            ->set('filtro', 'por_asistencia')
            ->assertSee('Reserva #'.$programada->id)
            ->assertDontSee('Reserva #'.$porNotificar->id)
            ->set('filtro', 'por_notificar')
            ->assertSee('Reserva #'.$porNotificar->id)
            ->assertDontSee('Reserva #'.$programada->id);
    }

    private function crearLaboratorioUsuario(): array
    {
        $this->crearRol('Laboratorio');
        $usuario = User::factory()->create();
        $usuario->assignRole('Laboratorio');
        $estado = Estado::query()->firstOrCreate(
            ['iso' => 'VE-TST'],
            ['estado' => 'Estado de prueba'],
        );
        $municipio = $estado->municipios()->firstOrCreate(['municipio' => 'Municipio de prueba']);
        $parroquia = $municipio->parroquias()->firstOrCreate(['parroquia' => 'Parroquia de prueba']);
        $laboratorio = $usuario->laboratorio()->create([
            'rif' => 'J-12345678-9',
            'nombre' => 'Laboratorio Ejemplo',
            'direccion' => 'Dirección de prueba',
            'estado_id' => $estado->id,
            'municipio_id' => $municipio->id,
            'parroquia_id' => $parroquia->id,
            'horario_atencion' => [
                'lunes_viernes' => ['activo' => true, 'desde' => '08:00', 'hasta' => '16:00'],
                'sabado' => ['activo' => false, 'desde' => null, 'hasta' => null],
                'domingo' => ['activo' => false, 'desde' => null, 'hasta' => null],
            ],
        ]);

        return [$usuario, $laboratorio];
    }

    private function crearRol(string $nombre): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::findOrCreate($nombre, 'web');
    }
}
