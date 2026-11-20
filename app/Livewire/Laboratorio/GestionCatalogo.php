<?php

namespace App\Livewire\Laboratorio;

use App\Models\MetodoPagoLaboratorio;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Component;

class GestionCatalogo extends Component
{
    private const DIAS = ['lunes', 'martes', 'miercoles', 'jueves', 'viernes', 'sabado', 'domingo'];

    public string $direccion = '';

    public array $horarios = [];

    public ?int $pruebaEditandoId = null;

    public string $nombrePrueba = '';

    public string $descripcionPrueba = '';

    public string $precioUsd = '';

    public array $transferencia = [];

    public array $pagoMovil = [];

    public function boot(): void
    {
        abort_unless(auth()->user()?->hasRole('Laboratorio') && auth()->user()->laboratorio, 403);
    }

    public function mount(): void
    {
        $laboratorio = $this->laboratorio();
        $this->direccion = $laboratorio->direccion ?? '';
        $this->horarios = $this->horariosIniciales($laboratorio->horario_atencion ?? []);
        $this->transferencia = $this->metodoInicial(MetodoPagoLaboratorio::METODO_TRANSFERENCIA);
        $this->pagoMovil = $this->metodoInicial(MetodoPagoLaboratorio::METODO_PAGO_MOVIL);
    }

    public function guardarUbicacion(): void
    {
        $this->validate([
            'direccion' => ['required', 'string', 'max:2000'],
            'horarios' => ['required', 'array'],
            'horarios.*.desde' => ['nullable', 'date_format:H:i'],
            'horarios.*.hasta' => ['nullable', 'date_format:H:i'],
        ]);

        $horariosGuardados = [];
        foreach (self::DIAS as $dia) {
            $desde = $this->horarios[$dia]['desde'] ?? '';
            $hasta = $this->horarios[$dia]['hasta'] ?? '';

            if (($desde === '') !== ($hasta === '')) {
                throw ValidationException::withMessages([
                    'horarios.'.$dia.'.hasta' => 'Indica ambas horas o deja el día cerrado.',
                ]);
            }

            if ($desde !== '') {
                if ($desde >= $hasta) {
                    throw ValidationException::withMessages([
                        'horarios.'.$dia.'.hasta' => 'La hora de cierre debe ser posterior a la de apertura.',
                    ]);
                }

                $horariosGuardados[$dia] = ['desde' => $desde, 'hasta' => $hasta];
            }
        }

        if ($horariosGuardados === []) {
            throw ValidationException::withMessages([
                'horarios' => 'Configura al menos un día de atención.',
            ]);
        }

        $this->laboratorio()->update([
            'direccion' => trim($this->direccion),
            'horario_atencion' => $horariosGuardados,
        ]);

        session()->flash('message', 'Dirección y horario actualizados.');
    }

    public function guardarPrueba(): void
    {
        $this->validate([
            'nombrePrueba' => ['required', 'string', 'min:2', 'max:160'],
            'descripcionPrueba' => ['nullable', 'string', 'max:5000'],
            'precioUsd' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
        ]);

        $laboratorio = $this->laboratorio();
        $datos = [
            'nombre' => trim($this->nombrePrueba),
            'descripcion' => trim($this->descripcionPrueba) ?: null,
            'precio_usd' => number_format((float) $this->precioUsd, 2, '.', ''),
        ];

        if ($this->pruebaEditandoId !== null) {
            $laboratorio->pruebas()->findOrFail($this->pruebaEditandoId)->update($datos);
        } else {
            $laboratorio->pruebas()->create($datos + ['activa' => true]);
        }

        $this->limpiarPrueba();
        session()->flash('message', 'Prueba guardada.');
    }

    public function editarPrueba(int $pruebaId): void
    {
        $prueba = $this->laboratorio()->pruebas()->findOrFail($pruebaId);
        $this->pruebaEditandoId = $prueba->id;
        $this->nombrePrueba = $prueba->nombre;
        $this->descripcionPrueba = $prueba->descripcion ?? '';
        $this->precioUsd = $prueba->precio_usd;
    }

    public function limpiarPrueba(): void
    {
        $this->reset(['pruebaEditandoId', 'nombrePrueba', 'descripcionPrueba', 'precioUsd']);
        $this->resetValidation();
    }

    public function alternarPrueba(int $pruebaId): void
    {
        $prueba = $this->laboratorio()->pruebas()->findOrFail($pruebaId);
        $prueba->update(['activa' => ! $prueba->activa]);
    }

    public function guardarMetodo(string $tipo): void
    {
        if (! in_array($tipo, [MetodoPagoLaboratorio::METODO_TRANSFERENCIA, MetodoPagoLaboratorio::METODO_PAGO_MOVIL], true)) {
            abort(404);
        }

        $propiedad = $tipo === MetodoPagoLaboratorio::METODO_TRANSFERENCIA ? 'transferencia' : 'pagoMovil';
        $this->validate([
            $propiedad.'.titular' => ['required', 'string', 'max:160'],
            $propiedad.'.tipo_identificacion' => ['required', 'in:V,E,J'],
            $propiedad.'.identificacion' => ['required', 'string', 'min:6', 'max:24'],
            $propiedad.'.codigo_banco' => ['required', 'regex:/^[0-9]{4}$/'],
            ...($tipo === MetodoPagoLaboratorio::METODO_TRANSFERENCIA
                ? [$propiedad.'.numero_cuenta' => ['required', 'regex:/^[0-9]{8,32}$/']]
                : [$propiedad.'.telefono' => ['required', 'regex:/^[0-9+]{10,15}$/']]),
        ]);

        $datos = $this->{$propiedad};
        $this->laboratorio()->metodosPago()->updateOrCreate(
            ['metodo' => $tipo],
            [
                'titular' => trim($datos['titular']),
                'tipo_identificacion' => $datos['tipo_identificacion'],
                'identificacion' => trim($datos['identificacion']),
                'codigo_banco' => $datos['codigo_banco'],
                'numero_cuenta' => $tipo === MetodoPagoLaboratorio::METODO_TRANSFERENCIA ? $datos['numero_cuenta'] : null,
                'telefono' => $tipo === MetodoPagoLaboratorio::METODO_PAGO_MOVIL ? $datos['telefono'] : null,
                'activo' => true,
            ],
        );

        session()->flash('message', 'Método de pago actualizado.');
    }

    public function desactivarMetodo(string $tipo): void
    {
        $this->laboratorio()->metodosPago()->where('metodo', $tipo)->update(['activo' => false]);
        session()->flash('message', 'Método de pago desactivado.');
    }

    public function render(): View
    {
        $pruebas = $this->laboratorio()->pruebas()->orderBy('nombre')->get();
        $metodos = $this->laboratorio()->metodosPago()->get()->keyBy('metodo');

        return view('livewire.laboratorio.gestion-catalogo', compact('pruebas', 'metodos'));
    }

    private function laboratorio()
    {
        return auth()->user()->laboratorio()->firstOrFail();
    }

    private function horariosIniciales(array $horarios): array
    {
        foreach (self::DIAS as $dia) {
            $horarios[$dia] ??= ['desde' => '', 'hasta' => ''];
        }

        return $horarios;
    }

    private function metodoInicial(string $tipo): array
    {
        $metodo = $this->laboratorio()->metodosPago()->where('metodo', $tipo)->first();

        return [
            'titular' => $metodo?->titular ?? '',
            'tipo_identificacion' => $metodo?->tipo_identificacion ?? 'J',
            'identificacion' => $metodo?->identificacion ?? '',
            'codigo_banco' => $metodo?->codigo_banco ?? '',
            'numero_cuenta' => $metodo?->numero_cuenta ?? '',
            'telefono' => $metodo?->telefono ?? '',
        ];
    }
}
