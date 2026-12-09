<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Producto;
use App\Services\InventarioService;
use Illuminate\Database\Seeder;

/**
 * Productos e insumos de ejemplo de la planta, con stock inicial.
 * El stock se registra con InventarioService para que quede en el historial.
 */
class ProductoSeeder extends Seeder
{
    public function run(InventarioService $inventario): void
    {
        $cat = Categoria::pluck('id', 'nombre');

        // [categoría, código, nombre, tipo, unidad, presentación, precio, stock mínimo, vence, stock inicial]
        $productos = [
            ['Yogurt', '7750001000011', 'Yogurt de fresa', 'producto', 'unidad', 'Botella 1 L', 8.50, 10, true, 40],
            ['Yogurt', '7750001000028', 'Yogurt de durazno', 'producto', 'unidad', 'Botella 1 L', 8.50, 10, true, 25],
            ['Yogurt', '7750001000035', 'Yogurt natural', 'producto', 'unidad', 'Vaso 500 ml', 4.50, 10, true, 6],
            ['Leche', '7750001000042', 'Leche fresca pasteurizada', 'producto', 'unidad', 'Bolsa 1 L', 4.00, 15, true, 30],
            ['Queso', '7750001000059', 'Queso fresco', 'producto', 'kg', 'Molde 1 kg', 18.00, 5, true, 12],
            ['Queso', '7750001000066', 'Queso andino madurado', 'producto', 'kg', 'Molde 1 kg', 26.00, 3, true, 8],
            ['Mantequilla', '7750001000073', 'Mantequilla con sal', 'producto', 'unidad', 'Barra 200 g', 7.50, 8, true, 20],
            ['Insumos', null, 'Leche cruda', 'insumo', 'litro', null, 1.60, 100, false, 500],
            ['Insumos', null, 'Azúcar blanca', 'insumo', 'kg', 'Saco 50 kg', 3.80, 20, false, 80],
            ['Insumos', null, 'Fermento láctico', 'insumo', 'gramo', 'Sobre 50 g', 0.90, 100, false, 400],
            ['Insumos', null, 'Cuajo líquido', 'insumo', 'mililitro', 'Frasco 1 L', 0.15, 200, false, 1000],
            ['Insumos', null, 'Pulpa de fresa', 'insumo', 'kg', null, 9.00, 5, false, 20],
            ['Insumos', null, 'Pulpa de durazno', 'insumo', 'kg', null, 8.50, 5, false, 15],
            ['Insumos', null, 'Sal', 'insumo', 'kg', null, 1.50, 5, false, 25],
            ['Insumos', null, 'Envase botella 1 L', 'insumo', 'unidad', null, 0.60, 50, false, 300],
        ];

        foreach ($productos as [$categoria, $codigo, $nombre, $tipo, $unidad, $presentacion, $precio, $minimo, $vence, $stock]) {
            $producto = Producto::firstOrCreate(['nombre' => $nombre], [
                'categoria_id' => $cat[$categoria],
                'codigo_barras' => $codigo,
                'tipo' => $tipo,
                'unidad_medida' => $unidad,
                'presentacion' => $presentacion,
                'precio' => $precio,
                'stock_minimo' => $minimo,
                'controla_vencimiento' => $vence,
            ]);

            // Solo se agrega stock inicial a productos recién creados
            if ($producto->wasRecentlyCreated && $stock > 0) {
                $inventario->entrada($producto, $stock, 'compra', [
                    'lote' => $vence ? 'L-INICIAL' : null,
                    'fecha_vencimiento' => $vence ? now()->addDays($tipo === 'producto' && $categoria === 'Queso' ? 30 : 12)->toDateString() : null,
                    'observacion' => 'Stock inicial',
                ]);
            }
        }
    }
}
