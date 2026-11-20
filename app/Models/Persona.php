<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Persona extends Model
{
    use HasFactory;

    protected $fillable = [
        'nacionalidad',
        'cedula',
        'nombres',
        'apellidos',
        'fnacimiento',
        'sexo',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'perfil_verificado_en' => 'datetime',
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

    public function laboratorios()
    {
        return $this->belongsToMany(Laboratorio::class)->withTimestamps();
    }

    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class);
    }
}
