<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Cada entrada o salida de stock queda registrada aquí (historial de movimientos).
 * No usa el trait Auditable porque esta tabla YA es un historial que nunca se modifica.
 */
class MovimientoInventario extends Model
{
    protected $table = 'movimientos_inventario';

    /** Motivos permitidos y su texto para mostrar */
    public const MOTIVOS_ENTRADA = [
        'compra' => 'Compra',
        'produccion' => 'Producción',
        'devolucion' => 'Devolución',
        'anulacion_venta' => 'Anulación de venta',
        'ajuste' => 'Ajuste de inventario',
        'otro' => 'Otro',
    ];

    public const MOTIVOS_SALIDA = [
        'venta' => 'Venta',
        'consumo_produccion' => 'Consumo en producción',
        'merma' => 'Merma / pérdida',
        'vencimiento' => 'Producto vencido',
        'ajuste' => 'Ajuste de inventario',
        'otro' => 'Otro',
    ];

    protected $fillable = [
        'producto_id', 'lote_id', 'tipo', 'motivo', 'cantidad',
        'stock_anterior', 'stock_nuevo', 'referencia_type', 'referencia_id',
        'observacion', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:2',
            'stock_anterior' => 'decimal:2',
            'stock_nuevo' => 'decimal:2',
        ];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function referencia(): MorphTo
    {
        return $this->morphTo();
    }

    public function getMotivoTextoAttribute(): string
    {
        $motivos = $this->tipo === 'entrada' ? self::MOTIVOS_ENTRADA : self::MOTIVOS_SALIDA;

        return $motivos[$this->motivo] ?? ucfirst($this->motivo);
    }
}
