<?php

namespace App\Services;

use App\Models\Produccion;
use App\Models\Producto;
use Illuminate\Support\Facades\DB;

/**
 * Reglas del proceso de producción:
 * pendiente → en_proceso → finalizada   (o cancelada antes de finalizar)
 */
class ProduccionService
{
    public function __construct(private InventarioService $inventario) {}

    /**
     * Registra una orden de producción con sus insumos (aún no mueve stock).
     *
     * @param  array<int, array{producto_id: int, cantidad: float}>  $insumos
     */
    public function registrar(array $datos, array $insumos): Produccion
    {
        return DB::transaction(function () use ($datos, $insumos) {
            $produccion = Produccion::create($datos + ['estado' => 'pendiente']);

            foreach ($insumos as $insumo) {
                $produccion->insumos()->create($insumo);
            }

            return $produccion;
        });
    }

    public function iniciar(Produccion $produccion): void
    {
        $this->exigirEstado($produccion, ['pendiente']);

        $produccion->update(['estado' => 'en_proceso']);
    }

    /**
     * Finaliza la producción:
     *  1. Descuenta del inventario los insumos utilizados.
     *  2. Ingresa al inventario la cantidad obtenida del producto terminado (con su lote).
     *  3. Registra mermas e incidencias.
     * Si falta stock de algún insumo, no se guarda nada (transacción).
     */
    public function finalizar(Produccion $produccion, float $cantidadObtenida, float $merma = 0, ?string $observaciones = null, ?string $lote = null, ?string $fechaVencimiento = null): void
    {
        $this->exigirEstado($produccion, ['pendiente', 'en_proceso']);

        DB::transaction(function () use ($produccion, $cantidadObtenida, $merma, $observaciones, $lote, $fechaVencimiento) {
            foreach ($produccion->insumos()->with('producto')->get() as $insumo) {
                $this->inventario->salida($insumo->producto, (float) $insumo->cantidad, 'consumo_produccion', [
                    'referencia' => $produccion,
                    'observacion' => 'Producción '.$produccion->codigo,
                ]);
            }

            $loteId = null;

            if ($cantidadObtenida > 0) {
                $producto = Producto::findOrFail($produccion->producto_id);

                $movimiento = $this->inventario->entrada($producto, $cantidadObtenida, 'produccion', [
                    'lote' => $lote ?: $produccion->codigo,
                    'fecha_vencimiento' => $fechaVencimiento,
                    'referencia' => $produccion,
                    'observacion' => 'Producción '.$produccion->codigo,
                ]);

                $loteId = $movimiento->lote_id;
            }

            $produccion->update([
                'estado' => 'finalizada',
                'cantidad_obtenida' => $cantidadObtenida,
                'merma' => $merma,
                'lote_id' => $loteId,
                'observaciones' => $observaciones ?: $produccion->observaciones,
            ]);
        });
    }

    public function cancelar(Produccion $produccion, string $motivo): void
    {
        $this->exigirEstado($produccion, ['pendiente', 'en_proceso']);

        $produccion->update([
            'estado' => 'cancelada',
            'observaciones' => trim(($produccion->observaciones ? $produccion->observaciones."\n" : '').'Cancelada: '.$motivo),
        ]);
    }

    protected function exigirEstado(Produccion $produccion, array $permitidos): void
    {
        if (! in_array($produccion->estado, $permitidos)) {
            throw new \DomainException('La producción '.$produccion->codigo.' está '.Produccion::ESTADOS[$produccion->estado].' y no se puede modificar.');
        }
    }
}
