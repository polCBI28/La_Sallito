<?php

namespace App\Exceptions;

use App\Models\Producto;
use RuntimeException;

/**
 * Se lanza cuando se intenta sacar más stock del que hay.
 */
class StockInsuficienteException extends RuntimeException
{
    public function __construct(public Producto $producto, public float $solicitado, ?string $mensaje = null)
    {
        parent::__construct($mensaje ?? sprintf(
            'Stock insuficiente de "%s": hay %s %s y se necesitan %s.',
            $producto->nombre,
            number_format((float) $producto->stock, 2),
            $producto->unidad_medida,
            number_format($solicitado, 2),
        ));
    }
}
