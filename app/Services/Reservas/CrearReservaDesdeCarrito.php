<?php

namespace App\Services\Reservas;

use App\Models\Laboratorio;
use App\Models\LaboratorioPrueba;
use App\Models\Persona;
use App\Models\Reserva;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use OverflowException;

class CrearReservaDesdeCarrito
{
    public function __construct(private readonly TasaBcvService $tasaBcv) {}

    /**
     * @param  array<int, int>  $items  Mapa de ID de prueba a cantidad.
     * @param  array<string, string>  $paciente
     */
    public function crear(
        User $comprador,
        Laboratorio $laboratorio,
        array $items,
        array $paciente,
        string $fechaPreferida,
        string $horaPreferida,
    ): Reserva {
        if (trim((string) $laboratorio->direccion) === '') {
            throw ValidationException::withMessages([
                'laboratorio' => 'El laboratorio todavía no configuró su dirección de atención.',
            ]);
        }

        if (! $laboratorio->metodosPago()->where('activo', true)->exists()) {
            throw ValidationException::withMessages([
                'laboratorio' => 'El laboratorio todavía no configuró un método de pago.',
            ]);
        }

        $this->validarHorario($laboratorio, $fechaPreferida, $horaPreferida);

        $pruebas = LaboratorioPrueba::query()
            ->where('laboratorio_id', $laboratorio->id)
            ->where('activa', true)
            ->whereIn('id', array_keys($items))
            ->get()
            ->keyBy('id');

        if ($pruebas->count() !== count($items) || $items === []) {
            throw ValidationException::withMessages([
                'carrito' => 'Una o más pruebas dejaron de estar disponibles. Actualiza el carrito.',
            ]);
        }

        $totalUsdCentimos = 0;
        foreach ($items as $pruebaId => $cantidad) {
            if (! is_int($cantidad) || $cantidad < 1 || $cantidad > 50) {
                throw ValidationException::withMessages([
                    'carrito' => 'La cantidad de pruebas no es válida.',
                ]);
            }

            $precioCentimos = $this->tasaBcv->aCentimos((string) $pruebas->get($pruebaId)->precio_usd);
            if ($precioCentimos > intdiv(PHP_INT_MAX - $totalUsdCentimos, $cantidad)) {
                throw new OverflowException('El monto de la reserva excede el máximo permitido.');
            }

            $totalUsdCentimos += $precioCentimos * $cantidad;
        }

        $cotizacion = $this->tasaBcv->cotizar($totalUsdCentimos);

        return DB::transaction(function () use ($comprador, $laboratorio, $items, $paciente, $fechaPreferida, $horaPreferida, $pruebas, $cotizacion): Reserva {
            $persona = $this->resolverPersona($comprador, $paciente);

            $reserva = Reserva::create([
                'laboratorio_id' => $laboratorio->id,
                'user_id' => $comprador->id,
                'persona_id' => $persona?->id,
                'paciente_nacionalidad' => $paciente['nacionalidad'],
                'paciente_cedula' => $paciente['cedula'],
                'paciente_nombres' => $paciente['nombres'],
                'paciente_apellidos' => $paciente['apellidos'],
                'fecha_preferida' => $fechaPreferida,
                'hora_preferida' => $horaPreferida,
                'fecha_nacimiento_paciente' => $paciente['fecha_nacimiento'],
                'estado' => Reserva::ESTADO_PENDIENTE_PAGO,
                ...$cotizacion,
            ]);

            foreach ($items as $pruebaId => $cantidad) {
                $prueba = $pruebas->get($pruebaId);
                $precioCentimos = $this->tasaBcv->aCentimos((string) $prueba->precio_usd);

                $reserva->items()->create([
                    'laboratorio_id' => $laboratorio->id,
                    'laboratorio_prueba_id' => $prueba->id,
                    'codigo_alterno' => $prueba->codigo_alterno,
                    'nombre_prueba' => $prueba->nombre,
                    'precio_unitario_usd' => $prueba->precio_usd,
                    'cantidad' => $cantidad,
                    'subtotal_usd' => $this->formatearCentimos($precioCentimos * $cantidad),
                ]);
            }

            return $reserva->load('items');
        });
    }

    private function resolverPersona(User $comprador, array $paciente): ?Persona
    {
        $persona = $comprador->persona()
            ->where('cedula', $paciente['cedula'])
            ->first()
            ?? Persona::query()->where('cedula', $paciente['cedula'])->first();

        if ($persona === null) {
            return Persona::create([
                'nacionalidad' => $paciente['nacionalidad'],
                'cedula' => $paciente['cedula'],
                'nombres' => $paciente['nombres'],
                'apellidos' => $paciente['apellidos'],
                'fnacimiento' => $paciente['fecha_nacimiento'],
                'user_id' => null,
            ]);
        }

        if ($persona->user_id !== null && (int) $persona->user_id !== (int) $comprador->id) {
            return null;
        }

        if (
            (int) $persona->user_id === (int) $comprador->id
            && $persona->perfil_verificado_en === null
        ) {
            throw ValidationException::withMessages([
                'tipoPaciente' => 'Verifica tu correo antes de usar este perfil en una reserva.',
            ]);
        }

        $fechaNacimiento = $persona->fnacimiento === null
            ? null
            : Carbon::parse($persona->fnacimiento)->toDateString();

        if (
            $persona->nacionalidad !== $paciente['nacionalidad']
            || mb_strtolower($persona->nombres) !== mb_strtolower($paciente['nombres'])
            || mb_strtolower($persona->apellidos) !== mb_strtolower($paciente['apellidos'])
            || $fechaNacimiento !== $paciente['fecha_nacimiento']
        ) {
            throw ValidationException::withMessages([
                'paciente.cedula' => 'No se pudo asociar el perfil. Verifica los datos del paciente.',
            ]);
        }

        return $persona;
    }

    private function validarHorario(Laboratorio $laboratorio, string $fecha, string $hora): void
    {
        $fechaCarbon = Carbon::parse($fecha);
        if ($laboratorio->diasNoLaborables()->whereDate('fecha', $fechaCarbon->toDateString())->exists()) {
            throw ValidationException::withMessages([
                'fechaPreferida' => 'El laboratorio no atenderá en la fecha seleccionada.',
            ]);
        }

        $horario = $laboratorio->horarioParaFecha($fechaCarbon);
        if (! is_array($horario) || ! ($horario['activo'] ?? false)) {
            throw ValidationException::withMessages([
                'fechaPreferida' => 'El laboratorio no tiene atención configurada para el día seleccionado.',
            ]);
        }

        $hora = substr($hora, 0, 5);
        $desde = substr((string) ($horario['desde'] ?? ''), 0, 5);
        $hasta = substr((string) ($horario['hasta'] ?? ''), 0, 5);

        if (
            $desde === ''
            || $hasta === ''
            || $hora < $desde
            || $hora > $hasta
            || ($fechaCarbon->isToday() && $hora <= now()->format('H:i'))
        ) {
            throw ValidationException::withMessages([
                'hora_preferida' => 'La hora propuesta debe estar dentro del horario publicado por el laboratorio.',
            ]);
        }
    }

    private function formatearCentimos(int $centimos): string
    {
        return intdiv($centimos, 100).'.'.str_pad((string) ($centimos % 100), 2, '0', STR_PAD_LEFT);
    }
}
