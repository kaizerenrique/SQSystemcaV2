<?php

namespace Tests\Feature;

use App\Livewire\Catalogo\ListaLaboratorios;
use App\Livewire\Catalogo\PerfilLaboratorio;
use App\Livewire\Reservas\CheckoutReserva;
use App\Mail\CodigoVerificacionPerfil;
use App\Models\Estado;
use App\Models\Laboratorio;
use App\Models\LaboratorioPrueba;
use App\Models\MetodoPagoLaboratorio;
use App\Models\Persona;
use App\Models\Reserva;
use App\Models\ReservaPago;
use App\Models\User;
use App\Models\Valorbcv;
use App\Services\Reservas\CrearReservaDesdeCarrito;
use App\Services\Reservas\TasaBcvService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CatalogoReservasTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_catalog_and_laboratory_pages_render(): void
    {
        $laboratorio = Laboratorio::factory()->create();

        $this->get(route('catalogo.index'))->assertOk();
        $this->get(route('catalogo.laboratorio', $laboratorio))->assertOk();
    }

    public function test_laboratory_profile_displays_saved_per_day_schedule(): void
    {
        $laboratorio = Laboratorio::factory()->create([
            'horario_atencion' => [
                'lunes' => ['desde' => '08:00', 'hasta' => '16:00'],
                'martes' => ['desde' => '09:00', 'hasta' => '17:00'],
            ],
        ]);

        $this->get(route('catalogo.laboratorio', $laboratorio))
            ->assertOk()
            ->assertSee('Lunes:')
            ->assertSee('08:00–16:00')
            ->assertSee('Martes:')
            ->assertSee('09:00–17:00');
    }

    public function test_catalog_treats_string_false_as_a_disabled_day(): void
    {
        $laboratorio = Laboratorio::factory()->create([
            'horario_atencion' => [
                'lunes_viernes' => ['activo' => true, 'desde' => '08:00', 'hasta' => '16:00'],
                'sabado' => ['activo' => false, 'desde' => null, 'hasta' => null],
                'domingo' => ['activo' => 'false', 'desde' => '09:00', 'hasta' => '13:00'],
            ],
        ]);

        $this->get(route('catalogo.laboratorio', $laboratorio))
            ->assertOk()
            ->assertSee('Cerrado')
            ->assertDontSee('09:00–13:00');
    }

    public function test_authenticated_users_without_a_role_can_access_reservation_pages(): void
    {
        Permission::findOrCreate('menuAdmin', 'web');
        Permission::findOrCreate('documentoslab', 'web');
        $usuario = User::factory()->create();
        $laboratorio = Laboratorio::factory()->create();
        $prueba = LaboratorioPrueba::factory()->create(['laboratorio_id' => $laboratorio->id]);

        $this->actingAs($usuario)
            ->withSession(['catalogo_carrito' => [
                'laboratorio_id' => $laboratorio->id,
                'items' => [$prueba->id => 1],
            ]])
            ->get(route('reservas.checkout'))
            ->assertOk()
            ->assertSee('Fecha de nacimiento');

        $this->get(route('reservas.mias'))
            ->assertOk()
            ->assertSee('Mis reservas');
    }

    public function test_reservation_rejects_non_working_weekends_and_exception_dates(): void
    {
        $comprador = User::factory()->create();
        $laboratorio = Laboratorio::factory()->create([
            'horario_atencion' => [
                'lunes_viernes' => ['activo' => true, 'desde' => '08:00', 'hasta' => '16:00'],
                'sabado' => ['activo' => false, 'desde' => null, 'hasta' => null],
                'domingo' => ['activo' => false, 'desde' => null, 'hasta' => null],
            ],
        ]);
        $prueba = LaboratorioPrueba::factory()->create(['laboratorio_id' => $laboratorio->id]);
        MetodoPagoLaboratorio::factory()->create(['laboratorio_id' => $laboratorio->id]);

        $fechaLaborable = Carbon::tomorrow();
        while ($fechaLaborable->isWeekend()) {
            $fechaLaborable->addDay();
        }
        $laboratorio->diasNoLaborables()->create(['fecha' => $fechaLaborable->toDateString()]);

        $this->assertReservaRechazadaParaFecha(
            $comprador,
            $laboratorio,
            $prueba->id,
            $fechaLaborable->toDateString(),
            'El laboratorio no atenderá en la fecha seleccionada.',
        );
        $this->assertReservaRechazadaParaFecha(
            $comprador,
            $laboratorio,
            $prueba->id,
            Carbon::today()->next(Carbon::SATURDAY)->toDateString(),
            'El laboratorio no tiene atención configurada para el día seleccionado.',
        );
    }

    public function test_reservation_uses_saved_per_day_schedule_until_it_is_updated(): void
    {
        $comprador = User::factory()->create();
        $fecha = Carbon::tomorrow();
        while ($fecha->isWeekend()) {
            $fecha->addDay();
        }
        $dia = ['domingo', 'lunes', 'martes', 'miercoles', 'jueves', 'viernes', 'sabado'][$fecha->dayOfWeek];
        $laboratorio = Laboratorio::factory()->create([
            'horario_atencion' => [
                $dia => ['desde' => '08:00', 'hasta' => '16:00'],
            ],
        ]);
        $prueba = LaboratorioPrueba::factory()->create(['laboratorio_id' => $laboratorio->id]);
        MetodoPagoLaboratorio::factory()->create(['laboratorio_id' => $laboratorio->id]);
        Valorbcv::create(['valor' => '36.500', 'verificado_en' => now()]);

        $reserva = app(CrearReservaDesdeCarrito::class)->crear(
            $comprador,
            $laboratorio,
            [$prueba->id => 1],
            [
                'nacionalidad' => 'V',
                'cedula' => '12345678',
                'nombres' => 'Ana',
                'apellidos' => 'Prueba',
                'fecha_nacimiento' => '1990-01-01',
            ],
            $fecha->toDateString(),
            '09:30',
        );

        $this->assertSame($fecha->toDateString(), $reserva->fecha_preferida->toDateString());
    }

    public function test_checkout_lets_a_customer_use_their_registered_persona_without_reentering_details(): void
    {
        $this->crearRol('Usuario');
        $comprador = User::factory()->create();
        $comprador->assignRole('Usuario');
        $persona = Persona::factory()->create([
            'nacionalidad' => 'V',
            'cedula' => '12345678',
            'nombres' => 'Ana',
            'apellidos' => 'Prueba',
            'fnacimiento' => '1990-04-12',
            'user_id' => $comprador->id,
        ]);
        $persona->forceFill(['perfil_verificado_en' => now()])->save();
        $laboratorio = $this->crearLaboratorioConHorario();
        $prueba = LaboratorioPrueba::factory()->create(['laboratorio_id' => $laboratorio->id]);
        MetodoPagoLaboratorio::factory()->create(['laboratorio_id' => $laboratorio->id]);
        Valorbcv::create(['valor' => '36.500', 'verificado_en' => now()]);
        session(['catalogo_carrito' => [
            'laboratorio_id' => $laboratorio->id,
            'items' => [$prueba->id => 1],
        ]]);

        Livewire::actingAs($comprador)->test(CheckoutReserva::class)
            ->assertSee('Usar mi perfil registrado')
            ->set('tipoPaciente', 'perfil')
            ->assertSee('Ana Prueba')
            ->set('fechaPreferida', now()->addDays(2)->toDateString())
            ->set('horaPreferida', '09:30')
            ->call('crearReserva')
            ->assertHasNoErrors();

        $reserva = Reserva::query()->sole();
        $this->assertSame($persona->id, $reserva->persona_id);
        $this->assertSame('12345678', $reserva->paciente_cedula);
    }

    public function test_registered_profile_requires_one_email_code_then_can_be_reused(): void
    {
        $this->crearRol('Usuario');
        $comprador = User::factory()->create();
        $comprador->assignRole('Usuario');
        $persona = Persona::factory()->create([
            'nacionalidad' => 'V',
            'cedula' => '12345678',
            'nombres' => 'Ana',
            'apellidos' => 'Prueba',
            'fnacimiento' => '1990-04-12',
            'user_id' => $comprador->id,
        ]);
        $laboratorio = $this->crearLaboratorioConHorario();
        $prueba = LaboratorioPrueba::factory()->create(['laboratorio_id' => $laboratorio->id]);
        MetodoPagoLaboratorio::factory()->create(['laboratorio_id' => $laboratorio->id]);
        Valorbcv::create(['valor' => '36.500', 'verificado_en' => now()]);
        Mail::fake();
        session(['catalogo_carrito' => [
            'laboratorio_id' => $laboratorio->id,
            'items' => [$prueba->id => 1],
        ]]);

        $checkout = Livewire::actingAs($comprador)->test(CheckoutReserva::class)
            ->set('tipoPaciente', 'perfil')
            ->set('fechaPreferida', now()->addDays(2)->toDateString())
            ->set('horaPreferida', '09:30')
            ->call('crearReserva')
            ->assertHasErrors('tipoPaciente')
            ->call('enviarCodigoPerfil')
            ->assertSet('codigoEnviado', true);

        $codigo = null;
        $contenidoCorreo = null;
        Mail::assertSent(CodigoVerificacionPerfil::class, function (CodigoVerificacionPerfil $mail) use ($comprador, &$codigo, &$contenidoCorreo): bool {
            $codigo = $mail->codigo;
            $contenidoCorreo = $mail->render();

            return $mail->hasTo($comprador->email);
        });
        $this->assertIsString($codigo);
        $this->assertStringContainsString('Qslab Sistemas', $contenidoCorreo);
        $this->assertStringContainsString($codigo, $contenidoCorreo);
        $this->assertStringContainsString('El código vence en 10 minutos', $contenidoCorreo);

        $checkout->set('codigoVerificacion', '000000')
            ->call('verificarCodigoPerfil')
            ->assertHasErrors('codigoVerificacion')
            ->set('codigoVerificacion', $codigo)
            ->call('verificarCodigoPerfil')
            ->assertHasNoErrors()
            ->assertSet('perfilVerificado', true)
            ->call('crearReserva')
            ->assertHasNoErrors();

        $this->assertNotNull($persona->fresh()->perfil_verificado_en);
        $this->assertSame($persona->id, Reserva::query()->sole()->persona_id);

        $otroLaboratorio = $this->crearLaboratorioConHorario();
        $otraPrueba = LaboratorioPrueba::factory()->create(['laboratorio_id' => $otroLaboratorio->id]);
        MetodoPagoLaboratorio::factory()->create(['laboratorio_id' => $otroLaboratorio->id]);
        session(['catalogo_carrito' => [
            'laboratorio_id' => $otroLaboratorio->id,
            'items' => [$otraPrueba->id => 1],
        ]]);

        Livewire::actingAs($comprador)->test(CheckoutReserva::class)
            ->set('tipoPaciente', 'perfil')
            ->set('fechaPreferida', now()->addDays(2)->toDateString())
            ->set('horaPreferida', '09:30')
            ->call('crearReserva')
            ->assertHasNoErrors();

        Mail::assertSent(CodigoVerificacionPerfil::class, 1);
        $this->assertSame(2, Reserva::query()->count());
    }

    public function test_selecting_third_party_clears_an_unverified_profile_code(): void
    {
        $comprador = User::factory()->create();
        $persona = Persona::factory()->create(['user_id' => $comprador->id]);
        $laboratorio = Laboratorio::factory()->create();
        $prueba = LaboratorioPrueba::factory()->create(['laboratorio_id' => $laboratorio->id]);
        session(['catalogo_carrito' => [
            'laboratorio_id' => $laboratorio->id,
            'items' => [$prueba->id => 1],
        ]]);
        $cacheKey = "perfil.otp.checkout.{$comprador->id}.{$persona->id}";
        Cache::put($cacheKey, 'verification-hash');

        Livewire::actingAs($comprador)->test(CheckoutReserva::class)
            ->set('tipoPaciente', 'perfil')
            ->set('codigoVerificacion', '123456')
            ->set('tipoPaciente', 'tercero')
            ->assertSet('codigoVerificacion', '')
            ->assertSet('codigoEnviado', false);

        $this->assertFalse(Cache::has($cacheKey));
    }

    public function test_catalog_cart_rejects_products_from_a_second_laboratory(): void
    {
        $laboratorioUno = Laboratorio::factory()->create();
        $laboratorioDos = Laboratorio::factory()->create();
        $pruebaUno = LaboratorioPrueba::factory()->create(['laboratorio_id' => $laboratorioUno->id]);
        $pruebaDos = LaboratorioPrueba::factory()->create(['laboratorio_id' => $laboratorioDos->id]);

        Livewire::test(PerfilLaboratorio::class, ['laboratorio' => $laboratorioUno])
            ->call('agregarPrueba', $pruebaUno->id);

        Livewire::test(PerfilLaboratorio::class, ['laboratorio' => $laboratorioDos])
            ->call('agregarPrueba', $pruebaDos->id)
            ->assertHasErrors('carrito');

        $carrito = session('catalogo_carrito');
        $this->assertSame($laboratorioUno->id, $carrito['laboratorio_id']);
        $this->assertArrayNotHasKey($pruebaDos->id, $carrito['items']);
    }

    public function test_customer_quote_uses_a_fresh_bcv_rate_and_creates_an_unclaimed_beneficiary(): void
    {
        $this->crearRol('Usuario');
        $comprador = User::factory()->create();
        $comprador->assignRole('Usuario');
        $laboratorio = $this->crearLaboratorioConHorario();
        $prueba = LaboratorioPrueba::factory()->create([
            'laboratorio_id' => $laboratorio->id,
            'precio_usd' => '10.01',
            'codigo_alterno' => 'ANA-1001',
        ]);
        MetodoPagoLaboratorio::factory()->create(['laboratorio_id' => $laboratorio->id]);
        Valorbcv::create(['valor' => '36.500', 'verificado_en' => now()]);

        $reserva = app(CrearReservaDesdeCarrito::class)->crear(
            $comprador,
            $laboratorio,
            [$prueba->id => 2],
            [
                'nacionalidad' => 'V',
                'cedula' => '12345678',
                'nombres' => 'Ana',
                'apellidos' => 'Prueba',
                'fecha_nacimiento' => '1990-04-12',
            ],
            now()->addDays(2)->toDateString(),
            '09:30',
        );

        $this->assertSame(Reserva::ESTADO_PENDIENTE_PAGO, $reserva->estado);
        $this->assertSame('20.02', $reserva->total_usd);
        $this->assertSame('730.73', $reserva->total_bs);
        $this->assertSame('36.500000', $reserva->tasa_bcv);
        $this->assertSame('20.02', $reserva->items->first()->subtotal_usd);
        $this->assertSame('ANA-1001', $reserva->items->first()->codigo_alterno);
        $this->assertNull($reserva->paciente->user_id);
        $this->assertSame('Ana', $reserva->paciente_nombres);
        $this->assertEquals(
            $reserva->cotizacion_aceptada_en->copy()->addHours(6),
            $reserva->cotizacion_expira_en,
        );
    }

    public function test_a_beneficiary_linked_to_another_account_is_only_kept_as_a_reservation_snapshot(): void
    {
        $comprador = User::factory()->create();
        $otroUsuario = User::factory()->create();
        $laboratorio = $this->crearLaboratorioConHorario();
        $prueba = LaboratorioPrueba::factory()->create(['laboratorio_id' => $laboratorio->id]);
        MetodoPagoLaboratorio::factory()->create(['laboratorio_id' => $laboratorio->id]);
        $persona = Persona::factory()->create([
            'cedula' => '87654321',
            'user_id' => $otroUsuario->id,
        ]);
        Valorbcv::create(['valor' => '36.500', 'verificado_en' => now()]);

        $reserva = app(CrearReservaDesdeCarrito::class)->crear(
            $comprador,
            $laboratorio,
            [$prueba->id => 1],
            [
                'nacionalidad' => $persona->nacionalidad,
                'cedula' => $persona->cedula,
                'nombres' => $persona->nombres,
                'apellidos' => $persona->apellidos,
                'fecha_nacimiento' => $persona->fnacimiento,
            ],
            now()->addDays(2)->toDateString(),
            '09:30',
        );

        $this->assertNull($reserva->persona_id);
        $this->assertSame($otroUsuario->id, $persona->fresh()->user_id);
        $this->assertSame($persona->cedula, $reserva->paciente_cedula);
    }

    public function test_reservation_links_the_buyers_registered_persona_when_patient_data_matches(): void
    {
        $comprador = User::factory()->create();
        $persona = Persona::factory()->create([
            'nacionalidad' => 'V',
            'cedula' => '12345678',
            'nombres' => 'Ana',
            'apellidos' => 'Prueba',
            'fnacimiento' => '1990-04-12',
            'user_id' => $comprador->id,
        ]);
        $persona->forceFill(['perfil_verificado_en' => now()])->save();
        $laboratorio = $this->crearLaboratorioConHorario();
        $prueba = LaboratorioPrueba::factory()->create(['laboratorio_id' => $laboratorio->id]);
        MetodoPagoLaboratorio::factory()->create(['laboratorio_id' => $laboratorio->id]);
        Valorbcv::create(['valor' => '36.500', 'verificado_en' => now()]);

        $reserva = app(CrearReservaDesdeCarrito::class)->crear(
            $comprador,
            $laboratorio,
            [$prueba->id => 1],
            [
                'nacionalidad' => 'V',
                'cedula' => $persona->cedula,
                'nombres' => $persona->nombres,
                'apellidos' => $persona->apellidos,
                'fecha_nacimiento' => '1990-04-12',
            ],
            now()->addDays(2)->toDateString(),
            '09:30',
        );

        $this->assertSame($persona->id, $reserva->persona_id);
        $this->assertSame($persona->id, $reserva->paciente->id);
    }

    public function test_stale_bcv_rate_blocks_new_quotes_and_rounds_half_up_to_two_decimals(): void
    {
        Valorbcv::create(['valor' => '36.500', 'verificado_en' => now()->subHours(12)->subSecond()]);

        try {
            app(TasaBcvService::class)->cotizar(100);
            $this->fail('A stale BCV rate must not be used for a new quote.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('cotizacion', $exception->errors());
        }

        Valorbcv::query()->delete();
        Valorbcv::create(['valor' => '0.500', 'verificado_en' => now()]);

        $quote = app(TasaBcvService::class)->cotizar(1);

        $this->assertSame('0.01', $quote['total_bs']);
    }

    public function test_zero_bcv_rate_is_rejected_without_division_by_zero(): void
    {
        Valorbcv::create(['valor' => '0.000', 'verificado_en' => now()]);

        try {
            app(TasaBcvService::class)->cotizar(100);
            $this->fail('A zero BCV rate cannot be used for a quote.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('cotizacion', $exception->errors());
        }
    }

    public function test_failed_bcv_poll_does_not_refresh_the_last_successful_check(): void
    {
        $verificadoEn = now()->subHours(11);
        $registro = Valorbcv::create(['valor' => '36.500', 'verificado_en' => $verificadoEn]);
        Http::fake(['https://www.bcv.org.ve/' => Http::response('', 503)]);

        $this->artisan('app:consultar-valorbcv')->assertExitCode(1);

        $this->assertEquals($verificadoEn->toDateTimeString(), $registro->fresh()->verificado_en->toDateTimeString());
    }

    public function test_expiration_command_keeps_reservations_with_timely_payment_proofs(): void
    {
        $sinComprobante = Reserva::factory()->create([
            'cotizacion_expira_en' => now()->subSecond(),
        ]);
        $conComprobante = Reserva::factory()->create([
            'cotizacion_expira_en' => now()->subSecond(),
        ]);
        $metodo = MetodoPagoLaboratorio::factory()->create([
            'laboratorio_id' => $conComprobante->laboratorio_id,
        ]);
        $conComprobante->pagos()->create([
            'laboratorio_id' => $conComprobante->laboratorio_id,
            'metodo_pago_laboratorio_id' => $metodo->id,
            'metodo' => $metodo->metodo,
            'monto_bs' => $conComprobante->total_bs,
            'estado' => ReservaPago::ESTADO_COMPROBANTE_RECIBIDO,
            'referencia' => 'REF-TEMPRANA',
            'comprobante_path' => 'reservas/1/comprobantes/pago.pdf',
            'comprobante_enviado_en' => now()->subMinute(),
        ]);

        $this->artisan('app:expirar-cotizaciones')->assertSuccessful();

        $this->assertSame(Reserva::ESTADO_EXPIRADA, $sinComprobante->fresh()->estado);
        $this->assertSame(Reserva::ESTADO_PENDIENTE_PAGO, $conComprobante->fresh()->estado);
    }

    public function test_catalog_filters_laboratories_by_name_and_state(): void
    {
        $estadoA = Estado::query()->firstOrCreate(['iso' => 'VE-AAA'], ['estado' => 'Estado Alfa']);
        $estadoB = Estado::query()->firstOrCreate(['iso' => 'VE-BBB'], ['estado' => 'Estado Beta']);

        $alfa = Laboratorio::factory()->create(['nombre' => 'Laboratorio Alfa', 'estado_id' => $estadoA->id]);
        $beta = Laboratorio::factory()->create(['nombre' => 'Laboratorio Beta', 'estado_id' => $estadoB->id]);

        LaboratorioPrueba::factory()->create(['laboratorio_id' => $alfa->id]);
        LaboratorioPrueba::factory()->create(['laboratorio_id' => $beta->id]);

        Livewire::test(ListaLaboratorios::class)
            ->set('buscar', 'Alfa')
            ->assertSee('Laboratorio Alfa')
            ->assertDontSee('Laboratorio Beta')
            ->set('buscar', '')
            ->set('estadoId', (string) $estadoB->id)
            ->assertSee('Laboratorio Beta')
            ->assertDontSee('Laboratorio Alfa')
            ->call('limpiarFiltros')
            ->assertSee('Laboratorio Alfa')
            ->assertSee('Laboratorio Beta');
    }

    public function test_catalog_orders_laboratories_by_lowest_price(): void
    {
        $barato = Laboratorio::factory()->create(['nombre' => 'Laboratorio Barato']);
        $caro = Laboratorio::factory()->create(['nombre' => 'Laboratorio Caro']);

        LaboratorioPrueba::factory()->create(['laboratorio_id' => $barato->id, 'precio_usd' => 5]);
        LaboratorioPrueba::factory()->create(['laboratorio_id' => $caro->id, 'precio_usd' => 500]);

        Livewire::test(ListaLaboratorios::class)
            ->set('orden', 'precio')
            ->assertSeeInOrder(['Laboratorio Barato', 'Laboratorio Caro']);
    }

    public function test_catalog_shows_the_lowest_price_of_each_laboratory(): void
    {
        $laboratorio = Laboratorio::factory()->create(['nombre' => 'Laboratorio Precios']);
        LaboratorioPrueba::factory()->create(['laboratorio_id' => $laboratorio->id, 'precio_usd' => 120]);
        LaboratorioPrueba::factory()->create(['laboratorio_id' => $laboratorio->id, 'precio_usd' => 35]);

        Livewire::test(ListaLaboratorios::class)
            ->assertSee('$35.00');
    }

    public function test_catalog_cart_can_decrease_and_clear_items(): void
    {
        $laboratorio = Laboratorio::factory()->create();
        $prueba = LaboratorioPrueba::factory()->create(['laboratorio_id' => $laboratorio->id]);

        Livewire::test(PerfilLaboratorio::class, ['laboratorio' => $laboratorio])
            ->call('agregarPrueba', $prueba->id)
            ->call('agregarPrueba', $prueba->id)
            ->call('quitarPrueba', $prueba->id);

        $this->assertSame(1, session('catalogo_carrito')['items'][$prueba->id]);

        Livewire::test(PerfilLaboratorio::class, ['laboratorio' => $laboratorio])
            ->call('quitarPrueba', $prueba->id);

        $this->assertNull(session('catalogo_carrito'));
    }

    public function test_laboratory_profile_shows_cart_total(): void
    {
        $laboratorio = Laboratorio::factory()->create();
        $prueba = LaboratorioPrueba::factory()->create([
            'laboratorio_id' => $laboratorio->id,
            'precio_usd' => 12,
        ]);

        $this->withSession(['catalogo_carrito' => [
            'laboratorio_id' => $laboratorio->id,
            'items' => [$prueba->id => 2],
        ]]);

        Livewire::test(PerfilLaboratorio::class, ['laboratorio' => $laboratorio])
            ->assertSee('$24.00')
            ->assertSee('Continuar con la reserva');
    }

    private function crearRol(string $nombre): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::findOrCreate($nombre, 'web');
    }

    private function crearLaboratorioConHorario(): Laboratorio
    {
        $fecha = Carbon::today()->addDays(2);
        $grupo = match ($fecha->dayOfWeek) {
            Carbon::SATURDAY => 'sabado',
            Carbon::SUNDAY => 'domingo',
            default => 'lunes_viernes',
        };
        $horario = [
            'lunes_viernes' => ['activo' => false, 'desde' => null, 'hasta' => null],
            'sabado' => ['activo' => false, 'desde' => null, 'hasta' => null],
            'domingo' => ['activo' => false, 'desde' => null, 'hasta' => null],
        ];
        $horario[$grupo] = ['activo' => true, 'desde' => '08:00', 'hasta' => '16:00'];

        return Laboratorio::factory()->create([
            'horario_atencion' => $horario,
        ]);
    }

    private function assertReservaRechazadaParaFecha(
        User $comprador,
        Laboratorio $laboratorio,
        int $pruebaId,
        string $fecha,
        string $mensaje,
    ): void {
        try {
            app(CrearReservaDesdeCarrito::class)->crear(
                $comprador,
                $laboratorio,
                [$pruebaId => 1],
                [
                    'nacionalidad' => 'V',
                    'cedula' => '12345678',
                    'nombres' => 'Ana',
                    'apellidos' => 'Prueba',
                    'fecha_nacimiento' => '1990-01-01',
                ],
                $fecha,
                '09:30',
            );
            $this->fail('La reserva debió rechazarse para esta fecha.');
        } catch (ValidationException $exception) {
            $this->assertSame($mensaje, $exception->errors()['fechaPreferida'][0] ?? null);
        }
    }
}
