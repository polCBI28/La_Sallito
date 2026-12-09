<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProduccionInsumo extends Model
{
    protected $table = 'produccion_insumos';

    protected $fillable = ['produccion_id', 'producto_id', 'cantidad'];

    protected function casts(): array
    {
        return ['cantidad' => 'decimal:2'];
    }

    public function produccion(): BelongsTo
    {
        return $this->belongsTo(Produccion::class);
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }
}
