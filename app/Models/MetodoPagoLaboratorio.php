<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MetodoPagoLaboratorio extends Model
{
    use HasFactory;

    public const METODO_TRANSFERENCIA = 'transferencia';

    public const METODO_PAGO_MOVIL = 'pago_movil';

    protected $table = 'metodos_pago_laboratorio';

    protected $fillable = [
        'laboratorio_id',
        'metodo',
        'titular',
        'tipo_identificacion',
        'identificacion',
        'codigo_banco',
        'numero_cuenta',
        'telefono',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function laboratorio(): BelongsTo
    {
        return $this->belongsTo(Laboratorio::class);
    }

    public function banco(): BelongsTo
    {
        return $this->belongsTo(Banco::class, 'codigo_banco', 'codigo');
    }

    public function reservaPagos(): HasMany
    {
        return $this->hasMany(ReservaPago::class);
    }
}
