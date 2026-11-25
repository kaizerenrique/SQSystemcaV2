<?php

namespace App\Livewire\Laboratorio;

use App\Models\Banco;
use App\Models\Ciudad;
use App\Models\Estado;
use App\Models\MetodoPagoLaboratorio;
use App\Models\Municipio;
use App\Models\Parroquia;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Component;

class GestionCatalogo extends Component
{
    private const GRUPOS_HORARIO = ['lunes_viernes', 'sabado', 'domingo'];

    public string $direccion = '';

    public string $estadoId = '';

    public string $municipioId = '';

    public string $parroquiaId = '';

    public ?string $ciudadId = null;

    public ?string $latitud = null;

    public ?string $longitud = null;

    public string $googlePlaceId = '';

    public array $horarios = [];

    public string $fechaNoLaborable = '';

    public string $motivoNoLaborable = '';

    public ?int $pruebaEditandoId = null;

    public string $nombrePrueba = '';

    public string $descripcionPrueba = '';

    public string $precioUsd = '';

    public string $tipoMetodoPago = MetodoPagoLaboratorio::METODO_TRANSFERENCIA;

    public ?int $metodoPagoEditandoId = null;

    public string $titularMetodoPago = '';

    public string $tipoIdentificacionMetodoPago = 'J';

    public string $identificacionMetodoPago = '';

    public string $codigoBancoMetodoPago = '';

    public string $numeroCuentaMetodoPago = '';

    public string $telefonoMetodoPago = '';

    public function boot(): void
    {
        abort_unless(auth()->user()?->hasRole('Laboratorio') && auth()->user()->laboratorio, 403);
    }

    public function mount(): void
    {
        $laboratorio = $this->laboratorio();
        $this->direccion = $laboratorio->direccion ?? '';
        $this->estadoId = (string) ($laboratorio->estado_id ?? '');
        $this->municipioId = (string) ($laboratorio->municipio_id ?? '');
        $this->parroquiaId = (string) ($laboratorio->parroquia_id ?? '');
        $this->ciudadId = (string) ($laboratorio->ciudad_id ?? '');
        $this->latitud = (string) ($laboratorio->latitud ?? '');
        $this->longitud = (string) ($laboratorio->longitud ?? '');
        $this->googlePlaceId = $laboratorio->google_place_id ?? '';
        $this->horarios = $this->horariosIniciales($laboratorio->horario_atencion ?? []);
    }

    public function guardarUbicacion(): void
    {
        $this->ciudadId = $this->ciudadId === '' ? null : $this->ciudadId;
        $this->latitud = $this->latitud === '' ? null : $this->latitud;
        $this->longitud = $this->longitud === '' ? null : $this->longitud;

        $validated = $this->validate([
            'direccion' => ['required', 'string', 'max:2000'],
            'estadoId' => ['required', 'integer', 'exists:estados,id'],
            'municipioId' => ['required', 'integer', 'exists:municipios,id'],
            'parroquiaId' => ['required', 'integer', 'exists:parroquias,id'],
            'ciudadId' => ['nullable', 'integer', 'exists:ciudades,id'],
            'latitud' => ['nullable', 'numeric', 'between:-90,90'],
            'longitud' => ['nullable', 'numeric', 'between:-180,180'],
            'googlePlaceId' => ['nullable', 'string', 'max:255'],
            'horarios' => ['required', 'array'],
            'horarios.lunes_viernes' => ['required', 'array'],
            'horarios.sabado' => ['required', 'array'],
            'horarios.domingo' => ['required', 'array'],
            'horarios.*.activo' => ['required', 'boolean'],
            'horarios.*.desde' => ['nullable', 'date_format:H:i'],
            'horarios.*.hasta' => ['nullable', 'date_format:H:i'],
        ]);

        if (! Municipio::query()
            ->whereKey($validated['municipioId'])
            ->where('estado_id', $validated['estadoId'])
            ->exists()) {
            throw ValidationException::withMessages([
                'municipioId' => 'El municipio seleccionado no pertenece al estado indicado.',
            ]);
        }

        if (! Parroquia::query()
            ->whereKey($validated['parroquiaId'])
            ->where('municipio_id', $validated['municipioId'])
            ->exists()) {
            throw ValidationException::withMessages([
                'parroquiaId' => 'La parroquia seleccionada no pertenece al municipio indicado.',
            ]);
        }

        if ($validated['ciudadId'] !== null && ! Ciudad::query()
            ->whereKey($validated['ciudadId'])
            ->where('estado_id', $validated['estadoId'])
            ->exists()) {
            throw ValidationException::withMessages([
                'ciudadId' => 'La ciudad seleccionada no pertenece al estado indicado.',
            ]);
        }

        if (($validated['latitud'] === null) !== ($validated['longitud'] === null)) {
            throw ValidationException::withMessages([
                'latitud' => 'Indica ambas coordenadas o deja ambas vacías.',
                'longitud' => 'Indica ambas coordenadas o deja ambas vacías.',
            ]);
        }

        $horariosGuardados = [];
        foreach (self::GRUPOS_HORARIO as $grupo) {
            $activo = (bool) ($this->horarios[$grupo]['activo'] ?? false);
            $desde = $this->horarios[$grupo]['desde'] ?? '';
            $hasta = $this->horarios[$grupo]['hasta'] ?? '';

            if ($activo && ($desde === '' || $hasta === '')) {
                throw ValidationException::withMessages([
                    'horarios.'.$grupo.'.hasta' => 'Indica ambas horas para este horario.',
                ]);
            }

            if ($activo) {
                if ($desde >= $hasta) {
                    throw ValidationException::withMessages([
                        'horarios.'.$grupo.'.hasta' => 'La hora de cierre debe ser posterior a la de apertura.',
                    ]);
                }

                $horariosGuardados[$grupo] = [
                    'activo' => true,
                    'desde' => $desde,
                    'hasta' => $hasta,
                ];
            } else {
                $horariosGuardados[$grupo] = [
                    'activo' => false,
                    'desde' => null,
                    'hasta' => null,
                ];
            }
        }

        if (! collect($horariosGuardados)->contains('activo', true)) {
            throw ValidationException::withMessages([
                'horarios' => 'Activa al menos un día o grupo de atención.',
            ]);
        }

        $this->laboratorio()->update([
            'direccion' => trim($this->direccion),
            'estado_id' => $validated['estadoId'],
            'municipio_id' => $validated['municipioId'],
            'parroquia_id' => $validated['parroquiaId'],
            'ciudad_id' => $validated['ciudadId'],
            'latitud' => $validated['latitud'],
            'longitud' => $validated['longitud'],
            'google_place_id' => trim($validated['googlePlaceId'] ?? '') ?: null,
            'horario_atencion' => $horariosGuardados,
        ]);
        $this->horarios = $horariosGuardados;

        session()->flash('message', 'Dirección y horario actualizados.');
    }

    public function agregarDiaNoLaborable(): void
    {
        $this->validate([
            'fechaNoLaborable' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'motivoNoLaborable' => ['nullable', 'string', 'max:255'],
        ]);

        $laboratorio = $this->laboratorio();
        if ($laboratorio->diasNoLaborables()->whereDate('fecha', $this->fechaNoLaborable)->exists()) {
            throw ValidationException::withMessages([
                'fechaNoLaborable' => 'Esta fecha ya está registrada como no laborable.',
            ]);
        }

        $laboratorio->diasNoLaborables()->create([
            'fecha' => $this->fechaNoLaborable,
            'motivo' => trim($this->motivoNoLaborable) ?: null,
        ]);

        $this->reset(['fechaNoLaborable', 'motivoNoLaborable']);
        session()->flash('message', 'Día no laborable agregado.');
    }

    public function eliminarDiaNoLaborable(int $diaNoLaborableId): void
    {
        $this->laboratorio()->diasNoLaborables()->findOrFail($diaNoLaborableId)->delete();
        $this->resetValidation(['fechaNoLaborable']);
        session()->flash('message', 'Día no laborable eliminado.');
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

    public function guardarMetodoPago(): void
    {
        $this->validate([
            'tipoMetodoPago' => ['required', 'in:transferencia,pago_movil'],
            'titularMetodoPago' => ['required', 'string', 'max:160'],
            'tipoIdentificacionMetodoPago' => ['required', 'in:V,E,J'],
            'identificacionMetodoPago' => ['required', 'string', 'min:6', 'max:24'],
            'codigoBancoMetodoPago' => ['required', 'string', 'exists:bancos,codigo'],
            ...($this->tipoMetodoPago === MetodoPagoLaboratorio::METODO_TRANSFERENCIA
                ? ['numeroCuentaMetodoPago' => ['required', 'regex:/^[0-9]{8,32}$/']]
                : ['telefonoMetodoPago' => ['required', 'regex:/^[0-9+]{10,15}$/']]),
        ]);

        $datos = [
            'metodo' => $this->tipoMetodoPago,
            'titular' => trim($this->titularMetodoPago),
            'tipo_identificacion' => $this->tipoIdentificacionMetodoPago,
            'identificacion' => trim($this->identificacionMetodoPago),
            'codigo_banco' => $this->codigoBancoMetodoPago,
            'numero_cuenta' => $this->tipoMetodoPago === MetodoPagoLaboratorio::METODO_TRANSFERENCIA
                ? $this->numeroCuentaMetodoPago
                : null,
            'telefono' => $this->tipoMetodoPago === MetodoPagoLaboratorio::METODO_PAGO_MOVIL
                ? $this->telefonoMetodoPago
                : null,
            'activo' => true,
        ];

        $metodosPago = $this->laboratorio()->metodosPago();
        if ($this->metodoPagoEditandoId !== null) {
            $metodosPago->findOrFail($this->metodoPagoEditandoId)->update($datos);
            session()->flash('message', 'Método de pago actualizado.');
        } else {
            $metodosPago->create($datos);
            session()->flash('message', 'Método de pago agregado.');
        }

        $this->limpiarMetodoPago();
    }

    public function editarMetodoPago(int $metodoPagoId): void
    {
        $metodo = $this->laboratorio()->metodosPago()->findOrFail($metodoPagoId);
        $this->metodoPagoEditandoId = $metodo->id;
        $this->tipoMetodoPago = $metodo->metodo;
        $this->titularMetodoPago = $metodo->titular;
        $this->tipoIdentificacionMetodoPago = $metodo->tipo_identificacion;
        $this->identificacionMetodoPago = $metodo->identificacion;
        $this->codigoBancoMetodoPago = $metodo->codigo_banco;
        $this->numeroCuentaMetodoPago = $metodo->numero_cuenta ?? '';
        $this->telefonoMetodoPago = $metodo->telefono ?? '';
    }

    public function limpiarMetodoPago(): void
    {
        $this->reset([
            'metodoPagoEditandoId',
            'titularMetodoPago',
            'identificacionMetodoPago',
            'codigoBancoMetodoPago',
            'numeroCuentaMetodoPago',
            'telefonoMetodoPago',
        ]);
        $this->tipoMetodoPago = MetodoPagoLaboratorio::METODO_TRANSFERENCIA;
        $this->tipoIdentificacionMetodoPago = 'J';
        $this->resetValidation();
    }

    public function alternarMetodoPago(int $metodoPagoId): void
    {
        $metodo = $this->laboratorio()->metodosPago()->findOrFail($metodoPagoId);
        $metodo->update(['activo' => ! $metodo->activo]);
    }

    public function render(): View
    {
        $pruebas = $this->laboratorio()->pruebas()->orderBy('nombre')->get();
        $metodosPago = $this->laboratorio()->metodosPago()
            ->with('banco')
            ->orderBy('metodo')
            ->orderBy('id')
            ->get();
        $bancos = Banco::query()->orderBy('nombre')->get();
        $estados = Estado::query()->orderBy('estado')->get();
        $municipios = $this->estadoId === ''
            ? collect()
            : Municipio::query()->where('estado_id', $this->estadoId)->orderBy('municipio')->get();
        $parroquias = $this->municipioId === ''
            ? collect()
            : Parroquia::query()->where('municipio_id', $this->municipioId)->orderBy('parroquia')->get();
        $ciudades = $this->estadoId === ''
            ? collect()
            : Ciudad::query()->where('estado_id', $this->estadoId)->orderBy('ciudad')->get();
        $diasNoLaborables = $this->laboratorio()->diasNoLaborables()
            ->whereDate('fecha', '>=', today())
            ->orderBy('fecha')
            ->get();

        return view('livewire.laboratorio.gestion-catalogo', compact(
            'pruebas',
            'metodosPago',
            'bancos',
            'diasNoLaborables',
            'estados',
            'municipios',
            'parroquias',
            'ciudades',
        ));
    }

    public function updatedEstadoId(): void
    {
        $this->municipioId = '';
        $this->parroquiaId = '';
        $this->ciudadId = null;
    }

    public function updatedMunicipioId(): void
    {
        $this->parroquiaId = '';
    }

    private function laboratorio()
    {
        return auth()->user()->laboratorio()->firstOrFail();
    }

    private function horariosIniciales(array $horarios): array
    {
        if (! array_key_exists('lunes_viernes', $horarios)) {
            foreach (['lunes', 'martes', 'miercoles', 'jueves', 'viernes'] as $dia) {
                $horarioAnterior = $horarios[$dia] ?? null;
                if (
                    is_array($horarioAnterior)
                    && ($horarioAnterior['desde'] ?? '') !== ''
                    && ($horarioAnterior['hasta'] ?? '') !== ''
                ) {
                    $horarios['lunes_viernes'] = [
                        'activo' => true,
                        'desde' => $horarioAnterior['desde'],
                        'hasta' => $horarioAnterior['hasta'],
                    ];
                    break;
                }
            }
        }

        foreach (self::GRUPOS_HORARIO as $grupo) {
            $configuracion = $horarios[$grupo] ?? [];
            if (
                in_array($grupo, ['sabado', 'domingo'], true)
                && is_array($configuracion)
                && ! array_key_exists('activo', $configuracion)
            ) {
                $configuracion['activo'] = ($configuracion['desde'] ?? '') !== ''
                    && ($configuracion['hasta'] ?? '') !== '';
            }
            $horarios[$grupo] = array_merge([
                'activo' => false,
                'desde' => '',
                'hasta' => '',
            ], is_array($configuracion) ? $configuracion : []);
            $horarios[$grupo]['activo'] = filter_var($horarios[$grupo]['activo'], FILTER_VALIDATE_BOOLEAN);
        }

        return array_intersect_key($horarios, array_flip(self::GRUPOS_HORARIO));
    }
}
