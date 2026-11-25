<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Laboratorio extends Model
{
    use HasFactory;

    protected $fillable = [
        'rif',
        'nombre',
        'direccion',
        'horario_atencion',
        'estado_id',
        'municipio_id',
        'parroquia_id',
        'ciudad_id',
        'latitud',
        'longitud',
        'google_place_id',
    ];

    protected function casts(): array
    {
        return [
            'horario_atencion' => 'array',
            'latitud' => 'decimal:7',
            'longitud' => 'decimal:7',
        ];
    }

    public function estado(): BelongsTo
    {
        return $this->belongsTo(Estado::class);
    }

    public function municipio(): BelongsTo
    {
        return $this->belongsTo(Municipio::class);
    }

    public function parroquia(): BelongsTo
    {
        return $this->belongsTo(Parroquia::class);
    }

    public function ciudad(): BelongsTo
    {
        return $this->belongsTo(Ciudad::class);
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

    public function diasNoLaborables(): HasMany
    {
        return $this->hasMany(DiaNoLaborable::class);
    }

    public function horarioParaFecha(Carbon $fecha): ?array
    {
        $horarios = $this->horario_atencion ?? [];
        $grupo = match ($fecha->dayOfWeek) {
            Carbon::SATURDAY => 'sabado',
            Carbon::SUNDAY => 'domingo',
            default => 'lunes_viernes',
        };
        $horario = $horarios[$grupo] ?? null;

        if (is_array($horario) && array_key_exists('activo', $horario)) {
            $horario['activo'] = filter_var($horario['activo'], FILTER_VALIDATE_BOOLEAN);

            return $horario;
        }

        $dia = ['domingo', 'lunes', 'martes', 'miercoles', 'jueves', 'viernes', 'sabado'][$fecha->dayOfWeek];
        $horarioAnterior = $horarios[$dia] ?? null;

        if (! is_array($horarioAnterior)) {
            return null;
        }

        return [
            'activo' => true,
            'desde' => $horarioAnterior['desde'] ?? null,
            'hasta' => $horarioAnterior['hasta'] ?? null,
        ];
    }
}
