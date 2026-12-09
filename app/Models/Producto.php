<?php

namespace App\Models;

use App\Concerns\Auditable;
use Database\Factories\ProductoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Producto extends Model
{
    /** @use HasFactory<ProductoFactory> */
    use Auditable, HasFactory;

    /** Unidades de medida disponibles en los formularios */
    public const UNIDADES = ['unidad', 'litro', 'mililitro', 'kg', 'gramo', 'paquete', 'caja'];

    protected $fillable = [
        'categoria_id',
        'codigo_barras',
        'nombre',
        'descripcion',
        'tipo',
        'unidad_medida',
        'presentacion',
        'precio',
        'stock',
        'stock_minimo',
        'controla_vencimiento',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'stock' => 'decimal:2',
            'stock_minimo' => 'decimal:2',
            'controla_vencimiento' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Historial de precios: se guarda solo cada vez que el precio cambia
        static::created(function (Producto $producto) {
            $producto->historialPrecios()->create([
                'precio_anterior' => null,
                'precio_nuevo' => $producto->precio,
                'user_id' => auth()->id(),
            ]);
        });

        static::updated(function (Producto $producto) {
            if ($producto->wasChanged('precio')) {
                $producto->historialPrecios()->create([
                    'precio_anterior' => $producto->getOriginal('precio'),
                    'precio_nuevo' => $producto->precio,
                    'user_id' => auth()->id(),
                ]);
            }
        });
    }

    // ---------- Relaciones ----------

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    public function historialPrecios(): HasMany
    {
        return $this->hasMany(HistorialPrecio::class)->latest('id');
    }

    public function lotes(): HasMany
    {
        return $this->hasMany(Lote::class);
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoInventario::class);
    }

    // ---------- Consultas reutilizables (scopes) ----------

    public function scopeActivos(Builder $query): void
    {
        $query->where('activo', true);
    }

    /** Productos cuyo stock llegó al mínimo definido */
    public function scopeConPocoStock(Builder $query): void
    {
        $query->where('activo', true)
            ->where('stock_minimo', '>', 0)
            ->whereColumn('stock', '<=', 'stock_minimo');
    }

    public function tienePocoStock(): bool
    {
        return $this->stock_minimo > 0 && $this->stock <= $this->stock_minimo;
    }
}
