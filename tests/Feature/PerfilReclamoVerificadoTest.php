<?php

namespace Tests\Feature;

use App\Livewire\Usuarios\PerfilPersona;
use App\Mail\CodigoVerificacionPerfil;
use App\Models\Persona;
use App\Models\SolicitudReclamoPersona;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PerfilReclamoVerificadoTest extends TestCase
{
    use RefreshDatabase;

    public function test_unclaimed_profile_is_linked_only_after_email_code_confirmation(): void
    {
        $this->crearRol('Usuario');
        $usuario = User::factory()->create();
        $usuario->assignRole('Usuario');
        $persona = Persona::factory()->create(['cedula' => '12345678', 'user_id' => null]);
        Mail::fake();

        $formulario = Livewire::actingAs($usuario)->test(PerfilPersona::class)
            ->set('cedula', $persona->cedula)
            ->call('identificarperfil')
            ->assertHasNoErrors();

        $solicitud = SolicitudReclamoPersona::query()->sole();
        $this->assertSame(SolicitudReclamoPersona::ESTADO_PENDIENTE, $solicitud->estado);
        $this->assertNull($persona->fresh()->user_id);
        $this->assertNull($usuario->fresh()->persona);

        $codigo = null;
        Mail::assertSent(CodigoVerificacionPerfil::class, function (CodigoVerificacionPerfil $mail) use ($usuario, &$codigo): bool {
            $codigo = $mail->codigo;

            return $mail->hasTo($usuario->email);
        });
        $this->assertIsString($codigo);

        $formulario->set('codigoVerificacion', '000000')
            ->call('verificarCodigoReclamo')
            ->assertHasErrors('codigoVerificacion')
            ->set('codigoVerificacion', $codigo)
            ->call('verificarCodigoReclamo')
            ->assertHasNoErrors();

        $this->assertSame($usuario->id, $persona->fresh()->user_id);
        $this->assertNotNull($persona->fresh()->perfil_verificado_en);
        $this->assertSame(SolicitudReclamoPersona::ESTADO_APROBADA, $solicitud->fresh()->estado);
        $this->assertNull($solicitud->fresh()->verificado_por);
        $this->assertSame($persona->id, $usuario->fresh()->persona->id);
    }

    public function test_new_profile_is_not_linked_until_email_code_confirmation(): void
    {
        $this->crearRol('Usuario');
        $usuario = User::factory()->create();
        $usuario->assignRole('Usuario');
        Mail::fake();

        $formulario = Livewire::actingAs($usuario)->test(PerfilPersona::class)
            ->set('nombres', 'Ana')
            ->set('apellidos', 'Prueba')
            ->set('fnacimiento', '1990-04-12')
            ->set('sexo', 'Femenino')
            ->set('nacionalidad', 'V')
            ->set('cedula', '12345678')
            ->set('codigo_internacional', '+58')
            ->set('codigo_operador', '412')
            ->set('nrotelefono', '1234567890')
            ->set('whatsapp', '1')
            ->call('guardarperfil')
            ->assertHasNoErrors();

        $persona = Persona::query()->sole();
        $solicitud = SolicitudReclamoPersona::query()->sole();
        $this->assertNull($persona->user_id);
        $this->assertNull($usuario->fresh()->persona);
        $this->assertSame(SolicitudReclamoPersona::ESTADO_PENDIENTE, $solicitud->estado);

        $codigo = null;
        Mail::assertSent(CodigoVerificacionPerfil::class, function (CodigoVerificacionPerfil $mail) use ($usuario, &$codigo): bool {
            $codigo = $mail->codigo;

            return $mail->hasTo($usuario->email);
        });
        $this->assertIsString($codigo);

        $formulario->set('codigoVerificacion', $codigo)
            ->call('verificarCodigoReclamo')
            ->assertHasNoErrors();

        $this->assertSame($usuario->id, $persona->fresh()->user_id);
        $this->assertNotNull($persona->fresh()->telefono);
    }

    private function crearRol(string $nombre): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::findOrCreate($nombre, 'web');
    }
}
