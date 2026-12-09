<?php

namespace App\Models;

use App\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Produccion extends Model
{
    use Auditable;

    protected $table = 'producciones';

    public const ESTADOS = [
        'pendiente' => 'Pendiente',
        'en_proceso' => 'En proceso',
        'finalizada' => 'Finalizada',
        'cancelada' => 'Cancelada',
    ];

    protected $fillable = [
        'producto_id', 'cantidad_planificada', 'cantidad_obtenida', 'merma',
        'fecha_produccion', 'estado', 'responsable_id', 'lote_id', 'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'cantidad_planificada' => 'decimal:2',
            'cantidad_obtenida' => 'decimal:2',
            'merma' => 'decimal:2',
            'fecha_produccion' => 'date',
        ];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    public function lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class);
    }

    public function insumos(): HasMany
    {
        return $this->hasMany(ProduccionInsumo::class);
    }

    public function getCodigoAttribute(): string
    {
        return 'P-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function puedeAvanzar(): bool
    {
        return in_array($this->estado, ['pendiente', 'en_proceso']);
    }
}
