<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Valorbcv extends Model
{
    use HasFactory;

    /**
     * Los atributos que son asignables en masa.
     */
    protected $fillable = [
        'valor',
        'verificado_en',
    ];

    protected function casts(): array
    {
        return [
            'valor' => 'decimal:3',
            'verificado_en' => 'datetime',
        ];
    }
}
