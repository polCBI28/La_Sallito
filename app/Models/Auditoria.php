<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Auditoria extends Model
{
    protected $fillable = [
        'user_id',
        'accion',
        'auditable_type',
        'auditable_id',
        'valores_anteriores',
        'valores_nuevos',
        'ip',
    ];

    protected function casts(): array
    {
        return [
            'valores_anteriores' => 'array',
            'valores_nuevos' => 'array',
        ];
    }

    /** Nombre legible del módulo para mostrar en pantalla */
    public const MODULOS = [
        Categoria::class => 'Categoría',
        Producto::class => 'Producto',
        Lote::class => 'Lote',
        MovimientoInventario::class => 'Movimiento de inventario',
        Produccion::class => 'Producción',
        Venta::class => 'Venta',
        User::class => 'Usuario',
    ];

    public static function registrar(Model $modelo, string $accion, ?array $anteriores, ?array $nuevos): void
    {
        static::create([
            'user_id' => auth()->id(),
            'accion' => $accion,
            'auditable_type' => $modelo::class,
            'auditable_id' => $modelo->getKey(),
            'valores_anteriores' => $anteriores,
            'valores_nuevos' => $nuevos,
            'ip' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    public function getModuloAttribute(): string
    {
        return self::MODULOS[$this->auditable_type] ?? class_basename($this->auditable_type);
    }
}
