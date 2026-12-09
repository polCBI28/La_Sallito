<?php

namespace App\Services;

use App\Exceptions\StockInsuficienteException;
use App\Models\Producto;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;

/**
 * Registro y anulación de ventas.
 * Calcula los totales y descuenta (o repone) el stock automáticamente.
 */
class VentaService
{
    public function __construct(private InventarioService $inventario) {}

    /**
     * @param  array<int, array{producto_id: int, cantidad: float}>  $items
     *
     * @throws StockInsuficienteException si algún producto no alcanza (no se guarda nada)
     */
    public function registrar(array $items, ?string $medioPago = null): Venta
    {
        if (empty($items)) {
            throw new \DomainException('La venta no tiene productos.');
        }

        return DB::transaction(function () use ($items, $medioPago) {
            $venta = Venta::create([
                'fecha' => now(),
                'user_id' => auth()->id(),
                'medio_pago' => $medioPago,
                'total' => 0,
                'estado' => 'registrada',
            ]);

            $total = 0;

            foreach ($items as $item) {
                // El precio se toma de la base de datos, nunca del navegador
                $producto = Producto::activos()->findOrFail($item['producto_id']);
                $cantidad = round((float) $item['cantidad'], 2);
                $subtotal = round($cantidad * (float) $producto->precio, 2);

                $venta->detalles()->create([
                    'producto_id' => $producto->id,
                    'cantidad' => $cantidad,
                    'precio_unitario' => $producto->precio,
                    'subtotal' => $subtotal,
                ]);

                // Descuento automático del inventario
                $this->inventario->salida($producto, $cantidad, 'venta', [
                    'referencia' => $venta,
                    'observacion' => 'Venta '.$venta->codigo,
                ]);

                $total += $subtotal;
            }

            $venta->update(['total' => round($total, 2)]);

            return $venta;
        });
    }

    /** Anula una venta y devuelve los productos al inventario */
    public function anular(Venta $venta, string $motivo): void
    {
        if ($venta->estado === 'anulada') {
            throw new \DomainException('La venta '.$venta->codigo.' ya está anulada.');
        }

        DB::transaction(function () use ($venta, $motivo) {
            foreach ($venta->detalles()->with('producto')->get() as $detalle) {
                $this->inventario->entrada($detalle->producto, (float) $detalle->cantidad, 'anulacion_venta', [
                    'referencia' => $venta,
                    'observacion' => 'Anulación de '.$venta->codigo,
                ]);
            }

            $venta->update(['estado' => 'anulada', 'motivo_anulacion' => $motivo]);
        });
    }
}
