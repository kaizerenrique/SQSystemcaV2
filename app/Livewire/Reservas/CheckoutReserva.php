<?php

namespace App\Livewire\Reservas;

use App\Models\Laboratorio;
use App\Services\Perfiles\CodigoVerificacionPerfilService;
use App\Services\Reservas\CrearReservaDesdeCarrito;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Component;

class CheckoutReserva extends Component
{
    public string $tipoPaciente = '';

    public string $codigoVerificacion = '';

    public bool $codigoEnviado = false;

    public bool $perfilVerificado = false;

    public string $mensajeVerificacion = '';

    public string $nacionalidad = 'V';

    public string $cedula = '';

    public string $nombres = '';

    public string $apellidos = '';

    public string $fechaNacimiento = '';

    public string $fechaPreferida = '';

    public string $horaPreferida = '';

    public function mount()
    {
        $carrito = session('catalogo_carrito');

        if (empty($carrito['laboratorio_id']) || empty($carrito['items'])) {
            return redirect()->route('catalogo.index');
        }

        $perfil = auth()->user()?->persona;
        $this->perfilVerificado = $perfil?->perfil_verificado_en !== null;

        if ($perfil === null) {
            $this->tipoPaciente = 'tercero';
        }
    }

    public function updatedTipoPaciente(string $tipoPaciente): void
    {
        if ($tipoPaciente !== 'tercero') {
            return;
        }

        $usuario = auth()->user();
        $perfil = $usuario?->persona;

        if ($perfil !== null && $perfil->perfil_verificado_en === null) {
            app(CodigoVerificacionPerfilService::class)
                ->olvidarCodigo($usuario, $perfil, 'checkout');
        }

        $this->nacionalidad = 'V';
        $this->cedula = '';
        $this->nombres = '';
        $this->apellidos = '';
        $this->fechaNacimiento = '';
        $this->codigoVerificacion = '';
        $this->codigoEnviado = false;
        $this->mensajeVerificacion = '';
        $this->resetValidation([
            'nacionalidad',
            'cedula',
            'nombres',
            'apellidos',
            'fechaNacimiento',
            'codigoVerificacion',
            'tipoPaciente',
        ]);
    }

    public function enviarCodigoPerfil(CodigoVerificacionPerfilService $verificacionPerfil): void
    {
        $usuario = auth()->user();
        $perfil = $usuario?->persona;

        if ($this->tipoPaciente !== 'perfil' || $perfil === null) {
            $this->addError('tipoPaciente', 'Selecciona un perfil registrado para solicitar el código.');

            return;
        }

        if ($perfil->perfil_verificado_en !== null) {
            $this->perfilVerificado = true;

            return;
        }

        $verificacionPerfil->enviar($usuario, $perfil, 'checkout');

        $this->codigoEnviado = true;
        $this->mensajeVerificacion = 'Enviamos un código al correo de tu cuenta. Vence en 10 minutos.';
        $this->resetValidation(['codigoVerificacion', 'tipoPaciente']);
    }

    public function verificarCodigoPerfil(CodigoVerificacionPerfilService $verificacionPerfil): void
    {
        $this->validate([
            'codigoVerificacion' => ['required', 'digits:6'],
        ]);

        $usuario = auth()->user();
        $perfil = $usuario?->persona;

        if ($this->tipoPaciente !== 'perfil' || $perfil === null) {
            $this->addError('codigoVerificacion', 'No se encontró el perfil que estás verificando.');

            return;
        }

        if ($perfil->perfil_verificado_en !== null) {
            $this->perfilVerificado = true;

            return;
        }

        $verificacionPerfil->verificar($usuario, $perfil, 'checkout', $this->codigoVerificacion);

        $perfil->forceFill(['perfil_verificado_en' => now()])->save();

        $this->perfilVerificado = true;
        $this->codigoEnviado = false;
        $this->codigoVerificacion = '';
        $this->mensajeVerificacion = 'Perfil verificado. Ya puedes usarlo en esta y futuras reservas.';
        $this->resetValidation(['codigoVerificacion', 'tipoPaciente']);
    }

    public function crearReserva(CrearReservaDesdeCarrito $crearReserva)
    {
        $comprador = auth()->user();
        $perfil = $comprador->persona;

        $this->validate([
            'tipoPaciente' => $perfil === null
                ? ['required', 'in:tercero']
                : ['required', 'in:perfil,tercero'],
            'fechaPreferida' => ['required', 'date', 'after_or_equal:today'],
            'horaPreferida' => ['required', 'date_format:H:i'],
        ]);

        if ($this->tipoPaciente === 'perfil') {
            if ($perfil === null) {
                throw ValidationException::withMessages([
                    'tipoPaciente' => 'No se encontró un perfil registrado para este cliente.',
                ]);
            }

            if ($perfil->perfil_verificado_en === null) {
                throw ValidationException::withMessages([
                    'tipoPaciente' => 'Verifica tu correo antes de usar este perfil en una reserva.',
                ]);
            }

            if ($perfil->fnacimiento === null) {
                throw ValidationException::withMessages([
                    'tipoPaciente' => 'Completa la fecha de nacimiento de tu perfil antes de continuar.',
                ]);
            }

            $paciente = [
                'nacionalidad' => $perfil->nacionalidad,
                'cedula' => $perfil->cedula,
                'nombres' => $perfil->nombres,
                'apellidos' => $perfil->apellidos,
                'fecha_nacimiento' => Carbon::parse($perfil->fnacimiento)->toDateString(),
            ];
        } else {
            $this->validate([
                'nacionalidad' => ['required', 'in:V,E'],
                'cedula' => ['required', 'string', 'min:3', 'max:12', 'regex:/^[A-Za-z0-9-]+$/'],
                'nombres' => ['required', 'string', 'min:2', 'max:120'],
                'apellidos' => ['required', 'string', 'min:2', 'max:120'],
                'fechaNacimiento' => ['required', 'date', 'before_or_equal:today'],
            ]);

            $paciente = [
                'nacionalidad' => $this->nacionalidad,
                'cedula' => $this->cedula,
                'nombres' => trim($this->nombres),
                'apellidos' => trim($this->apellidos),
                'fecha_nacimiento' => $this->fechaNacimiento,
            ];
        }

        $carrito = session('catalogo_carrito');
        $laboratorio = Laboratorio::query()->findOrFail($carrito['laboratorio_id']);

        $reserva = $crearReserva->crear(
            $comprador,
            $laboratorio,
            $carrito['items'],
            $paciente,
            $this->fechaPreferida,
            $this->horaPreferida,
        );

        session()->forget('catalogo_carrito');
        session()->flash('reserva_creada', $reserva->id);

        return redirect()->route('reservas.mias');
    }

    public function render(): View
    {
        $carrito = session('catalogo_carrito', ['laboratorio_id' => null, 'items' => []]);
        $laboratorio = Laboratorio::query()->findOrFail($carrito['laboratorio_id']);
        $pruebas = $laboratorio->pruebas()
            ->where('activa', true)
            ->whereIn('id', array_keys($carrito['items']))
            ->get();
        $diasNoLaborables = $laboratorio->diasNoLaborables()
            ->whereDate('fecha', '>=', today())
            ->orderBy('fecha')
            ->limit(10)
            ->get();
        $lineas = $pruebas->map(fn ($prueba) => [
            'prueba' => $prueba,
            'cantidad' => (int) $carrito['items'][$prueba->id],
        ]);
        $perfilPaciente = auth()->user()?->persona;
        $perfilVerificado = $perfilPaciente?->perfil_verificado_en !== null;

        return view('livewire.reservas.checkout-reserva', compact(
            'laboratorio',
            'lineas',
            'perfilPaciente',
            'perfilVerificado',
            'diasNoLaborables',
        ));
    }
}
