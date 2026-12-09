<?php

namespace App\Models;

use App\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lote extends Model
{
    use Auditable;

    /** Días de anticipación para avisar que un lote está por vencer */
    public const DIAS_ALERTA_VENCIMIENTO = 7;

    protected $fillable = ['producto_id', 'codigo', 'fecha_vencimiento', 'cantidad_inicial', 'cantidad_actual'];

    protected function casts(): array
    {
        return [
            'fecha_vencimiento' => 'date',
            'cantidad_inicial' => 'decimal:2',
            'cantidad_actual' => 'decimal:2',
        ];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    /** Lotes con existencias que vencen pronto (o ya vencieron) */
    public function scopeProximosAVencer(Builder $query, int $dias = self::DIAS_ALERTA_VENCIMIENTO): void
    {
        $query->where('cantidad_actual', '>', 0)
            ->whereNotNull('fecha_vencimiento')
            ->whereDate('fecha_vencimiento', '<=', now()->addDays($dias));
    }

    public function estaVencido(): bool
    {
        return $this->fecha_vencimiento?->isPast() && ! $this->fecha_vencimiento->isToday();
    }
}
