<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReservaPago extends Model
{
    use HasFactory;

    public const ESTADO_PENDIENTE_COMPROBANTE = 'pendiente_comprobante';

    public const ESTADO_COMPROBANTE_RECIBIDO = 'comprobante_recibido';

    public const ESTADO_VERIFICADO = 'verificado';

    public const ESTADO_RECHAZADO = 'rechazado';

    public const ESTADO_REEMBOLSO_PENDIENTE = 'reembolso_pendiente';

    public const ESTADO_REEMBOLSADO = 'reembolsado';

    protected $table = 'reserva_pagos';

    protected $fillable = [
        'laboratorio_id',
        'reserva_id',
        'metodo_pago_laboratorio_id',
        'revisado_por',
        'metodo',
        'destino_snapshot',
        'monto_bs',
        'estado',
        'referencia',
        'comprobante_path',
        'comprobante_enviado_en',
        'verificado_en',
        'rechazado_en',
        'observacion_rechazo',
        'referencia_reembolso',
        'reembolsado_en',
    ];

    protected function casts(): array
    {
        return [
            'destino_snapshot' => 'array',
            'monto_bs' => 'decimal:2',
            'comprobante_enviado_en' => 'datetime',
            'verificado_en' => 'datetime',
            'rechazado_en' => 'datetime',
            'reembolsado_en' => 'datetime',
        ];
    }

    public function reserva(): BelongsTo
    {
        return $this->belongsTo(Reserva::class);
    }

    public function metodoPagoLaboratorio(): BelongsTo
    {
        return $this->belongsTo(MetodoPagoLaboratorio::class);
    }

    public function revisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revisado_por');
    }
}
