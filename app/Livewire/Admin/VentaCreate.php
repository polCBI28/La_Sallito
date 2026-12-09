<?php

namespace App\Livewire\Admin;

use App\Exceptions\StockInsuficienteException;
use App\Models\Producto;
use App\Models\Venta;
use App\Services\VentaService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Pantalla de venta (punto de venta) con lector de código de barras.
 */
#[Title('Nueva venta')]
class VentaCreate extends Component
{
    /** Campo donde escribe el lector de código de barras */
    public string $codigo = '';

    /** Búsqueda manual por nombre */
    public string $buscar = '';

    /** Carrito: producto_id => ['nombre', 'precio', 'cantidad', 'stock', 'unidad'] */
    public array $carrito = [];

    public string $medio_pago = 'efectivo';

    /** El lector "escribe" el código y presiona Enter → se agrega el producto */
    public function escanear(): void
    {
        $codigo = trim($this->codigo);
        $this->codigo = '';

        if ($codigo === '') {
            return;
        }

        $producto = Producto::activos()->where('tipo', 'producto')->where('codigo_barras', $codigo)->first();

        if (! $producto) {
            $this->dispatch('alerta', icon: 'error', title: 'Producto no encontrado', text: "No hay un producto activo con el código {$codigo}.");

            return;
        }

        $this->agregar($producto->id);
    }

    public function agregar(int $productoId): void
    {
        $producto = Producto::activos()->findOrFail($productoId);

        $cantidadActual = $this->carrito[$productoId]['cantidad'] ?? 0;

        if ($cantidadActual + 1 > (float) $producto->stock) {
            $this->dispatch('alerta', icon: 'warning', title: 'Sin stock suficiente', text: "Solo hay {$producto->stock} {$producto->unidad_medida} de {$producto->nombre}.");

            return;
        }

        $this->carrito[$productoId] = [
            'nombre' => $producto->nombre.($producto->presentacion ? " ({$producto->presentacion})" : ''),
            'precio' => (float) $producto->precio,
            'cantidad' => $cantidadActual + 1,
            'stock' => (float) $producto->stock,
            'unidad' => $producto->unidad_medida,
        ];

        $this->buscar = '';
    }

    public function quitar(int $productoId): void
    {
        unset($this->carrito[$productoId]);
    }

    public function vaciar(): void
    {
        $this->carrito = [];
    }

    /** Cálculo automático del total */
    #[Computed]
    public function total(): float
    {
        return round(collect($this->carrito)->sum(fn ($item) => (float) $item['cantidad'] * $item['precio']), 2);
    }

    public function guardar(VentaService $servicio): void
    {
        $this->validate([
            'carrito' => 'required|array|min:1',
            'carrito.*.cantidad' => 'required|numeric|gt:0',
            'medio_pago' => ['required', Rule::in(array_keys(Venta::MEDIOS_PAGO))],
        ], [
            'carrito.required' => 'Agrega al menos un producto a la venta.',
            'carrito.min' => 'Agrega al menos un producto a la venta.',
        ], ['carrito.*.cantidad' => 'cantidad', 'medio_pago' => 'medio de pago']);

        $items = collect($this->carrito)
            ->map(fn ($item, $id) => ['producto_id' => $id, 'cantidad' => (float) $item['cantidad']])
            ->values()
            ->all();

        try {
            $venta = $servicio->registrar($items, $this->medio_pago);
        } catch (StockInsuficienteException|\DomainException $e) {
            $this->dispatch('alerta', icon: 'error', title: 'No se pudo registrar la venta', text: $e->getMessage());

            return;
        }

        $this->reset(['carrito', 'codigo', 'buscar']);
        $this->medio_pago = 'efectivo';
        $this->dispatch('alerta', icon: 'success', title: "Venta {$venta->codigo} registrada", text: 'Total: S/ '.number_format($venta->total, 2));
        $this->dispatch('venta-registrada'); // devuelve el foco al campo del lector
    }

    public function render()
    {
        $resultados = strlen($this->buscar) >= 2
            ? Producto::activos()->where('tipo', 'producto')->where('nombre', 'like', "%{$this->buscar}%")->orderBy('nombre')->limit(8)->get()
            : collect();

        return view('livewire.admin.venta-create', ['resultados' => $resultados]);
    }
}
