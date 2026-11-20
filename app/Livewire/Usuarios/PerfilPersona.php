<?php

namespace App\Livewire\Usuarios;

use App\Models\Historial;
use App\Models\Persona;
use App\Models\SolicitudReclamoPersona;
use App\Models\User;
use App\Services\Perfiles\CodigoVerificacionPerfilService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class PerfilPersona extends Component
{
    use WithPagination;

    public bool $modalagregarperfil = false;

    public string $titulo = '';

    public string $nombres = '';

    public string $apellidos = '';

    public string $fnacimiento = '';

    public string $sexo = '';

    public string $nacionalidad = 'V';

    public string $cedula = '';

    public string $codigo_internacional = '+58';

    public string $codigo_operador = '';

    public string $nrotelefono = '';

    public string $whatsapp = '';

    public string $codigoVerificacion = '';

    public bool $modalbuscarperfil = false;

    public function render()
    {
        $usuario = auth()->user();
        $persona = $usuario->persona;
        $solicitud = $usuario->solicitudesReclamo()->latest()->first();
        $historiales = $persona
            ? Historial::query()->where('persona_id', $persona->id)->latest()->paginate(5)
            : new \Illuminate\Pagination\LengthAwarePaginator(collect(), 0, 5, 1);

        return view('livewire.usuarios.perfil-persona', compact('persona', 'historiales', 'solicitud'));
    }

    public function buscarperfil(): void
    {
        if (auth()->user()->persona()->exists()) {
            return;
        }

        $this->reset('cedula', 'codigoVerificacion');
        $this->titulo = 'Vincular perfil';
        $this->modalbuscarperfil = true;
    }

    public function identificarperfil(CodigoVerificacionPerfilService $verificacionPerfil): void
    {
        $this->validate([
            'cedula' => ['required', 'string', 'min:3', 'max:12', 'regex:/^[A-Za-z0-9-]+$/'],
        ]);

        $persona = Persona::query()->where('cedula', $this->cedula)->first();

        if ($persona === null) {
            $this->desplegarmodalderegistro($this->cedula);

            return;
        }

        if ($persona->user_id !== null) {
            session()->flash('message', 'No se pudo asociar el perfil. Verifica los datos ingresados o contacta a soporte.');
            $this->modalbuscarperfil = false;

            return;
        }

        $solicitud = $this->crearSolicitudPendiente($persona);
        $this->enviarCodigoSolicitud($solicitud, $verificacionPerfil);
        $this->modalbuscarperfil = false;
        $this->codigoVerificacion = '';
        session()->flash('message', 'Enviamos un código al correo de tu cuenta. Confírmalo para vincular el perfil.');
    }

    public function desplegarmodalderegistro(?string $cedulaInicial = null): void
    {
        $this->modalbuscarperfil = false;
        $this->reset([
            'nombres',
            'apellidos',
            'fnacimiento',
            'sexo',
            'codigo_operador',
            'nrotelefono',
            'whatsapp',
        ]);
        $this->nacionalidad = 'V';
        $this->codigo_internacional = '+58';
        $this->cedula = $cedulaInicial ?? '';
        $this->titulo = 'Crear perfil y confirmar correo';
        $this->modalagregarperfil = true;
    }

    public function guardarperfil(CodigoVerificacionPerfilService $verificacionPerfil): void
    {
        $this->validate([
            'nombres' => ['required', 'string', 'min:2', 'max:120'],
            'apellidos' => ['required', 'string', 'min:2', 'max:120'],
            'fnacimiento' => ['required', 'date', 'before_or_equal:today'],
            'sexo' => ['nullable', 'in:Femenino,Masculino'],
            'nacionalidad' => ['required', 'in:V,E'],
            'cedula' => ['required', 'string', 'min:3', 'max:12', 'regex:/^[A-Za-z0-9-]+$/'],
            'codigo_internacional' => ['required', 'string', 'min:3', 'max:5'],
            'codigo_operador' => ['required', 'string', 'min:3', 'max:4'],
            'nrotelefono' => ['required', 'string', 'min:7', 'max:11'],
            'whatsapp' => ['required', 'boolean'],
        ]);

        $solicitud = DB::transaction(function (): SolicitudReclamoPersona {
            $usuario = User::query()->lockForUpdate()->findOrFail(auth()->id());

            if ($usuario->persona()->exists()) {
                throw ValidationException::withMessages([
                    'cedula' => 'Esta cuenta ya tiene un perfil asociado.',
                ]);
            }

            $persona = Persona::query()
                ->where('cedula', $this->cedula)
                ->lockForUpdate()
                ->first();

            if ($persona !== null && $persona->user_id !== null) {
                throw ValidationException::withMessages([
                    'cedula' => 'No se pudo asociar el perfil. Verifica los datos ingresados o contacta a soporte.',
                ]);
            }

            if ($persona === null) {
                $persona = Persona::create([
                    'nacionalidad' => $this->nacionalidad,
                    'cedula' => $this->cedula,
                    'nombres' => trim($this->nombres),
                    'apellidos' => trim($this->apellidos),
                    'fnacimiento' => $this->fnacimiento,
                    'sexo' => $this->sexo ?: null,
                    'user_id' => null,
                ]);

                $persona->telefono()->create([
                    'codigo_internacional' => $this->codigo_internacional,
                    'codigo_operador' => $this->codigo_operador,
                    'nrotelefono' => $this->nrotelefono,
                    'whatsapp' => $this->whatsapp,
                ]);
            }

            return $this->crearSolicitudPendiente($persona);
        });

        $this->enviarCodigoSolicitud($solicitud, $verificacionPerfil);
        $this->modalagregarperfil = false;
        $this->codigoVerificacion = '';
        session()->flash('message', 'Enviamos un código al correo de tu cuenta. Confírmalo para vincular el perfil.');
    }

    public function reenviarCodigoReclamo(CodigoVerificacionPerfilService $verificacionPerfil): void
    {
        $solicitud = auth()->user()->solicitudesReclamo()
            ->where('estado', SolicitudReclamoPersona::ESTADO_PENDIENTE)
            ->with('persona')
            ->latest()
            ->first();

        if ($solicitud === null || $solicitud->persona === null || $solicitud->persona->user_id !== null) {
            throw ValidationException::withMessages([
                'codigoVerificacion' => 'No hay un perfil pendiente de confirmación.',
            ]);
        }

        $this->enviarCodigoSolicitud($solicitud, $verificacionPerfil);
        $this->codigoVerificacion = '';
        $this->resetValidation('codigoVerificacion');
        session()->flash('message', 'Enviamos un nuevo código al correo de tu cuenta.');
    }

    public function verificarCodigoReclamo(CodigoVerificacionPerfilService $verificacionPerfil): void
    {
        $this->validate([
            'codigoVerificacion' => ['required', 'digits:6'],
        ]);

        DB::transaction(function () use ($verificacionPerfil): void {
            $usuario = User::query()->lockForUpdate()->findOrFail(auth()->id());
            $solicitud = $usuario->solicitudesReclamo()
                ->where('estado', SolicitudReclamoPersona::ESTADO_PENDIENTE)
                ->lockForUpdate()
                ->latest()
                ->first();

            if ($solicitud === null) {
                throw ValidationException::withMessages([
                    'codigoVerificacion' => 'No hay un perfil pendiente de confirmación.',
                ]);
            }

            $persona = Persona::query()->lockForUpdate()->findOrFail($solicitud->persona_id);

            if ($usuario->persona()->exists() || $persona->user_id !== null) {
                throw ValidationException::withMessages([
                    'codigoVerificacion' => 'El perfil ya fue vinculado o la cuenta ya tiene un perfil.',
                ]);
            }

            $verificacionPerfil->verificar($usuario, $persona, 'reclamo', $this->codigoVerificacion);

            $persona->forceFill([
                'user_id' => $usuario->id,
                'perfil_verificado_en' => now(),
            ])->save();
            $solicitud->update([
                'estado' => SolicitudReclamoPersona::ESTADO_APROBADA,
                'verificado_en' => now(),
                'observacion' => 'Vinculada tras confirmar el código enviado al correo de la cuenta.',
            ]);
        });

        $this->reset('codigoVerificacion');
        $this->resetValidation('codigoVerificacion');
        session()->flash('message', 'Perfil vinculado y correo confirmado correctamente.');
    }

    private function crearSolicitudPendiente(Persona $persona): SolicitudReclamoPersona
    {
        return DB::transaction(function () use ($persona): SolicitudReclamoPersona {
            $usuario = User::query()->lockForUpdate()->findOrFail(auth()->id());
            $persona = Persona::query()->lockForUpdate()->findOrFail($persona->id);

            if ($usuario->persona()->exists()) {
                throw ValidationException::withMessages([
                    'cedula' => 'Esta cuenta ya tiene un perfil asociado.',
                ]);
            }

            if ($persona->user_id !== null) {
                throw ValidationException::withMessages([
                    'cedula' => 'No se pudo asociar el perfil. Verifica los datos ingresados o contacta a soporte.',
                ]);
            }

            $solicitudPendiente = $usuario->solicitudesReclamo()
                ->where('estado', SolicitudReclamoPersona::ESTADO_PENDIENTE)
                ->lockForUpdate()
                ->first();

            if ($solicitudPendiente !== null) {
                if ((int) $solicitudPendiente->persona_id !== (int) $persona->id) {
                    throw ValidationException::withMessages([
                        'cedula' => 'Ya tienes otro perfil pendiente de confirmación.',
                    ]);
                }

                return $solicitudPendiente;
            }

            return SolicitudReclamoPersona::create([
                'user_id' => $usuario->id,
                'persona_id' => $persona->id,
                'estado' => SolicitudReclamoPersona::ESTADO_PENDIENTE,
            ]);
        });
    }

    private function enviarCodigoSolicitud(
        SolicitudReclamoPersona $solicitud,
        CodigoVerificacionPerfilService $verificacionPerfil,
    ): void {
        $usuario = auth()->user();
        $persona = $solicitud->persona()->firstOrFail();

        $verificacionPerfil->enviar($usuario, $persona, 'reclamo');
    }
}
