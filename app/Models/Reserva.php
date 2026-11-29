<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reserva extends Model
{
    use HasFactory;

    public const ESTADO_PENDIENTE_PAGO = 'pendiente_pago';

    public const ESTADO_PENDIENTE_REVISION_LABORATORIO = 'pendiente_revision_laboratorio';

    public const ESTADO_ACEPTADA = 'aceptada';

    public const ESTADO_RECHAZADA = 'rechazada';

    public const ESTADO_CANCELADA = 'cancelada';

    public const ESTADO_EXPIRADA = 'expirada';

    public const ESTADO_COMPLETADA = 'completada';

    /**
     * Ciclo de cumplimiento: independiente del estado comercial.
     * Indica si el paciente asistió y si el resultado ya fue entregado.
     */
    public const CUMPLIMIENTO_PENDIENTE = 'pendiente';

    public const CUMPLIMIENTO_PROGRAMADA = 'programada';

    public const CUMPLIMIENTO_EN_PROCESO = 'en_proceso';

    public const CUMPLIMIENTO_RESULTADO_LISTO = 'resultado_listo';

    public const CUMPLIMIENTO_COMPLETADA = 'completada';

    public const CUMPLIMIENTO_NO_ASISTIO = 'no_asistio';

    public const CUMPLIMIENTO_CANCELADA = 'cancelada';

    protected $fillable = [
        'laboratorio_id',
        'user_id',
        'persona_id',
        'paciente_nacionalidad',
        'paciente_cedula',
        'paciente_nombres',
        'paciente_apellidos',
        'fecha_preferida',
        'hora_preferida',
        'fecha_nacimiento_paciente',
        'estado',
        'total_usd',
        'tasa_bcv',
        'total_bs',
        'tasa_observada_en',
        'cotizacion_aceptada_en',
        'cotizacion_expira_en',
        'respuesta_laboratorio_en',
        'observacion_laboratorio',
        'prueba_realizada_en',
        'estado_cumplimiento',
        'asistencia_confirmada_en',
        'atendida_por',
        'resultado_historial_id',
        'resultado_subido_en',
        'resultado_entregado_en',
        'cumplimiento_completado_en',
        'motivo_no_asistio',
    ];

    protected function casts(): array
    {
        return [
            'fecha_preferida' => 'date',
            'fecha_nacimiento_paciente' => 'date',
            'total_usd' => 'decimal:2',
            'tasa_bcv' => 'decimal:6',
            'total_bs' => 'decimal:2',
            'tasa_observada_en' => 'datetime',
            'cotizacion_aceptada_en' => 'datetime',
            'cotizacion_expira_en' => 'datetime',
            'respuesta_laboratorio_en' => 'datetime',
            'prueba_realizada_en' => 'datetime',
            'asistencia_confirmada_en' => 'datetime',
            'resultado_subido_en' => 'datetime',
            'resultado_entregado_en' => 'datetime',
            'cumplimiento_completado_en' => 'datetime',
        ];
    }

    public function laboratorio(): BelongsTo
    {
        return $this->belongsTo(Laboratorio::class);
    }

    public function comprador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'persona_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ReservaItem::class);
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(ReservaPago::class);
    }

    public function resultadoHistorial(): BelongsTo
    {
        return $this->belongsTo(Historial::class, 'resultado_historial_id');
    }

    public function atendidaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'atendida_por');
    }
}
