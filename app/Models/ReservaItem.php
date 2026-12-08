<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReservaItem extends Model
{
    use HasFactory;

    protected $table = 'reserva_items';

    protected $fillable = [
        'laboratorio_id',
        'reserva_id',
        'laboratorio_prueba_id',
        'codigo_alterno',
        'nombre_prueba',
        'precio_unitario_usd',
        'cantidad',
        'subtotal_usd',
    ];

    protected function casts(): array
    {
        return [
            'precio_unitario_usd' => 'decimal:2',
            'cantidad' => 'integer',
            'subtotal_usd' => 'decimal:2',
        ];
    }

    public function reserva(): BelongsTo
    {
        return $this->belongsTo(Reserva::class);
    }

    public function prueba(): BelongsTo
    {
        return $this->belongsTo(LaboratorioPrueba::class, 'laboratorio_prueba_id');
    }
}
