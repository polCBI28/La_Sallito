<?php

namespace App\Models;

use App\Concerns\Auditable;
use Database\Factories\CategoriaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Categoria extends Model
{
    /** @use HasFactory<CategoriaFactory> */
    use Auditable, HasFactory;

    protected $fillable = [
        'nombre',
        'descripcion',
        'activo',
    ];

    /**
     * Convierte columnas a tipos de PHP (activo: 1/0 → true/false).
     */
    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    /** Una categoría tiene muchos productos */
    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class);
    }
}
