<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Laboratorio extends Model
{
    use HasFactory;

    protected $fillable = [
        'rif',
        'nombre',
        'direccion',
        'horario_atencion',
    ];

    protected function casts(): array
    {
        return [
            'horario_atencion' => 'array',
        ];
    }

    /**
     * Relación con tabla de user.
     * Persona pertenece a un usuario.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function telefono()
    {
        return $this->hasOne(Phone::class);
    }

    public function historial()
    {
        return $this->hasMany(Historial::class);
    }

    public function personas()
    {
        return $this->belongsToMany(Persona::class)->withTimestamps();
    }

    public function pruebas(): HasMany
    {
        return $this->hasMany(LaboratorioPrueba::class);
    }

    public function metodosPago(): HasMany
    {
        return $this->hasMany(MetodoPagoLaboratorio::class);
    }

    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class);
    }
}
