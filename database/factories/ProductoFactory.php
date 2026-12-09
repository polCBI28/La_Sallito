<?php

namespace Database\Factories;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Producto>
 */
class ProductoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'categoria_id' => Categoria::factory(),
            'codigo_barras' => fake()->unique()->ean13(),
            'nombre' => 'Producto '.fake()->unique()->word(),
            'descripcion' => fake()->sentence(),
            'tipo' => 'producto',
            'unidad_medida' => 'unidad',
            'presentacion' => null,
            'precio' => fake()->randomFloat(2, 2, 30),
            'stock' => 0,
            'stock_minimo' => 5,
            'controla_vencimiento' => false,
            'activo' => true,
        ];
    }

    /** Producto que es insumo */
    public function insumo(): static
    {
        return $this->state(['tipo' => 'insumo', 'codigo_barras' => null]);
    }

    /** Producto que maneja lotes con vencimiento */
    public function conVencimiento(): static
    {
        return $this->state(['controla_vencimiento' => true]);
    }
}
