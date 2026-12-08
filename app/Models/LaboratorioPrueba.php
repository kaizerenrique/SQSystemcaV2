<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LaboratorioPrueba extends Model
{
    use HasFactory;

    protected $table = 'laboratorio_pruebas';

    protected $fillable = [
        'laboratorio_id',
        'codigo_alterno',
        'nombre',
        'descripcion',
        'precio_usd',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'precio_usd' => 'decimal:2',
            'activa' => 'boolean',
        ];
    }

    public function laboratorio(): BelongsTo
    {
        return $this->belongsTo(Laboratorio::class);
    }

    public function reservaItems(): HasMany
    {
        return $this->hasMany(ReservaItem::class);
    }
}
