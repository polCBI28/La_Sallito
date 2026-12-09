<?php

namespace App\Services;

use App\Exceptions\StockInsuficienteException;
use App\Models\Lote;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Único lugar del sistema que modifica el stock.
 *
 * Producción, ventas e inventario llaman a este servicio. Así cada cambio de
 * stock siempre deja su movimiento (historial), su responsable y respeta los lotes.
 */
class InventarioService
{
    /**
     * Registra un ingreso de stock.
     *
     * @param  array{lote?: ?string, fecha_vencimiento?: ?string, observacion?: ?string, referencia?: ?Model}  $opciones
     */
    public function entrada(Producto $producto, float $cantidad, string $motivo, array $opciones = []): MovimientoInventario
    {
        $this->validarCantidad($cantidad);

        return DB::transaction(function () use ($producto, $cantidad, $motivo, $opciones) {
            // lockForUpdate: si dos personas mueven el mismo producto a la vez, una espera a la otra
            $producto = Producto::lockForUpdate()->findOrFail($producto->id);

            $lote = null;

            if ($producto->controla_vencimiento) {
                $lote = $this->obtenerLote($producto, $cantidad, $opciones['lote'] ?? null, $opciones['fecha_vencimiento'] ?? null);
            }

            return $this->moverStock($producto, 'entrada', $cantidad, $motivo, $lote, $opciones);
        });
    }

    /**
     * Registra una salida de stock. Si el producto maneja lotes, descuenta
     * primero de los lotes que vencen antes (FEFO: primero en vencer, primero en salir).
     *
     * @param  array{lote_id?: ?int, observacion?: ?string, referencia?: ?Model}  $opciones
     * @return array<MovimientoInventario>
     *
     * @throws StockInsuficienteException
     */
    public function salida(Producto $producto, float $cantidad, string $motivo, array $opciones = []): array
    {
        $this->validarCantidad($cantidad);

        return DB::transaction(function () use ($producto, $cantidad, $motivo, $opciones) {
            $producto = Producto::lockForUpdate()->findOrFail($producto->id);

            if ((float) $producto->stock + 0.0001 < $cantidad) {
                throw new StockInsuficienteException($producto, $cantidad);
            }

            if (! $producto->controla_vencimiento) {
                return [$this->moverStock($producto, 'salida', $cantidad, $motivo, null, $opciones)];
            }

            $lotes = Lote::where('producto_id', $producto->id)
                ->where('cantidad_actual', '>', 0)
                ->when($opciones['lote_id'] ?? null, fn ($q, $loteId) => $q->where('id', $loteId))
                ->orderByRaw('fecha_vencimiento IS NULL, fecha_vencimiento')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $movimientos = [];
            $pendiente = $cantidad;

            foreach ($lotes as $lote) {
                if ($pendiente <= 0) {
                    break;
                }

                $tomar = min($pendiente, (float) $lote->cantidad_actual);
                $lote->update(['cantidad_actual' => round((float) $lote->cantidad_actual - $tomar, 2)]);
                $movimientos[] = $this->moverStock($producto, 'salida', $tomar, $motivo, $lote, $opciones);
                $pendiente = round($pendiente - $tomar, 2);
            }

            // Stock que no pertenece a ningún lote (por ejemplo, stock inicial)
            if ($pendiente > 0) {
                if (! empty($opciones['lote_id'])) {
                    throw new StockInsuficienteException($producto, $cantidad, 'El lote seleccionado no tiene suficiente cantidad.');
                }

                $movimientos[] = $this->moverStock($producto, 'salida', $pendiente, $motivo, null, $opciones);
            }

            return $movimientos;
        });
    }

    /**
     * Ajuste de inventario: deja el stock igual al conteo físico real.
     */
    public function ajustar(Producto $producto, float $stockReal, string $observacion): ?MovimientoInventario
    {
        if ($stockReal < 0) {
            throw new \InvalidArgumentException('El stock real no puede ser negativo.');
        }

        $diferencia = round($stockReal - (float) $producto->fresh()->stock, 2);

        if ($diferencia == 0) {
            return null;
        }

        $opciones = ['observacion' => $observacion];

        return $diferencia > 0
            ? $this->entrada($producto, $diferencia, 'ajuste', $opciones)
            : $this->salida($producto, abs($diferencia), 'ajuste', $opciones)[0];
    }

    // ------------------------------------------------------------------

    protected function moverStock(Producto $producto, string $tipo, float $cantidad, string $motivo, ?Lote $lote, array $opciones): MovimientoInventario
    {
        $anterior = (float) $producto->stock;
        $nuevo = round($tipo === 'entrada' ? $anterior + $cantidad : $anterior - $cantidad, 2);

        $producto->update(['stock' => $nuevo]);

        $referencia = $opciones['referencia'] ?? null;

        return MovimientoInventario::create([
            'producto_id' => $producto->id,
            'lote_id' => $lote?->id,
            'tipo' => $tipo,
            'motivo' => $motivo,
            'cantidad' => $cantidad,
            'stock_anterior' => $anterior,
            'stock_nuevo' => $nuevo,
            'referencia_type' => $referencia ? $referencia::class : null,
            'referencia_id' => $referencia?->getKey(),
            'observacion' => $opciones['observacion'] ?? null,
            'user_id' => auth()->id(),
        ]);
    }

    /** Busca el lote por código (si ya existe le suma) o crea uno nuevo */
    protected function obtenerLote(Producto $producto, float $cantidad, ?string $codigo, ?string $fechaVencimiento): Lote
    {
        $codigo = filled($codigo) ? trim($codigo) : 'L'.now()->format('ymd-His');

        $lote = Lote::where('producto_id', $producto->id)->where('codigo', $codigo)->lockForUpdate()->first();

        if ($lote) {
            $lote->update([
                'cantidad_inicial' => round((float) $lote->cantidad_inicial + $cantidad, 2),
                'cantidad_actual' => round((float) $lote->cantidad_actual + $cantidad, 2),
                'fecha_vencimiento' => $fechaVencimiento ?: $lote->fecha_vencimiento,
            ]);

            return $lote;
        }

        return Lote::create([
            'producto_id' => $producto->id,
            'codigo' => $codigo,
            'fecha_vencimiento' => $fechaVencimiento ?: null,
            'cantidad_inicial' => $cantidad,
            'cantidad_actual' => $cantidad,
        ]);
    }

    protected function validarCantidad(float $cantidad): void
    {
        if ($cantidad <= 0) {
            throw new \InvalidArgumentException('La cantidad debe ser mayor que cero.');
        }
    }
}
