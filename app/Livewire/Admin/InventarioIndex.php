<?php

namespace App\Livewire\Admin;

use App\Exceptions\StockInsuficienteException;
use App\Models\Lote;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Services\InventarioService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Módulo INVENTARIO: entradas, salidas, ajustes, stock disponible,
 * movimientos, alertas de poco stock y productos próximos a vencer.
 */
#[Title('Inventario')]
class InventarioIndex extends Component
{
    use WithPagination;

    /** Pestaña activa: stock | movimientos | alertas (se guarda en la URL) */
    #[Url]
    public string $pestana = 'stock';

    // ---------- Filtros ----------
    public string $buscar = '';

    public string $filtroTipo = '';

    public string $movDesde = '';

    public string $movHasta = '';

    public string $movTipo = '';

    // ---------- Formulario de operación ----------
    public bool $mostrarModal = false;

    public string $operacion = 'entrada'; // entrada | salida | ajuste

    public string $codigoEscaneado = '';

    public $producto_id = '';

    public $cantidad = '';

    public string $motivo = '';

    public string $lote = '';

    public string $fecha_vencimiento = '';

    public $lote_id = '';

    public $stock_real = '';

    public string $observacion = '';

    public function updated($propiedad): void
    {
        if (in_array($propiedad, ['buscar', 'filtroTipo', 'movDesde', 'movHasta', 'movTipo', 'pestana'])) {
            $this->resetPage();
        }
    }

    public function abrir(string $operacion, ?int $productoId = null): void
    {
        $this->limpiar();
        $this->operacion = $operacion;
        $this->motivo = $operacion === 'entrada' ? 'compra' : ($operacion === 'salida' ? 'merma' : 'ajuste');
        $this->producto_id = $productoId ?? '';
        $this->mostrarModal = true;
    }

    /** El lector de código de barras escribe el código y presiona Enter */
    public function escanear(): void
    {
        $producto = Producto::activos()->where('codigo_barras', trim($this->codigoEscaneado))->first();

        if (! $producto) {
            $this->addError('codigoEscaneado', 'No existe un producto activo con ese código.');

            return;
        }

        $this->producto_id = $producto->id;
        $this->codigoEscaneado = '';
        $this->resetErrorBag('codigoEscaneado');
    }

    public function guardar(InventarioService $inventario): void
    {
        $motivos = $this->operacion === 'entrada' ? MovimientoInventario::MOTIVOS_ENTRADA : MovimientoInventario::MOTIVOS_SALIDA;

        $this->validate([
            'producto_id' => 'required|exists:productos,id',
            'cantidad' => $this->operacion === 'ajuste' ? 'nullable' : 'required|numeric|gt:0',
            'stock_real' => $this->operacion === 'ajuste' ? 'required|numeric|min:0' : 'nullable',
            'motivo' => ['required', Rule::in(array_keys($motivos))],
            'lote' => 'nullable|string|max:50',
            'fecha_vencimiento' => 'nullable|date',
            'lote_id' => 'nullable|exists:lotes,id',
            // El ajuste siempre debe explicar el motivo (lo pide el documento)
            'observacion' => $this->operacion === 'ajuste' || $this->motivo === 'otro' ? 'required|string|max:255' : 'nullable|string|max:255',
        ], [], [
            'producto_id' => 'producto',
            'stock_real' => 'stock real contado',
            'fecha_vencimiento' => 'fecha de vencimiento',
            'observacion' => 'observación / motivo',
        ]);

        $producto = Producto::findOrFail($this->producto_id);

        try {
            match ($this->operacion) {
                'entrada' => $inventario->entrada($producto, (float) $this->cantidad, $this->motivo, [
                    'lote' => $this->lote,
                    'fecha_vencimiento' => $this->fecha_vencimiento,
                    'observacion' => $this->observacion,
                ]),
                'salida' => $inventario->salida($producto, (float) $this->cantidad, $this->motivo, [
                    'lote_id' => $this->lote_id ?: null,
                    'observacion' => $this->observacion,
                ]),
                'ajuste' => $inventario->ajustar($producto, (float) $this->stock_real, $this->observacion),
            };
        } catch (StockInsuficienteException $e) {
            $this->addError('cantidad', $e->getMessage());

            return;
        }

        $this->mostrarModal = false;
        $this->limpiar();
        $this->dispatch('alerta', icon: 'success', title: 'Movimiento registrado correctamente.');
    }

    public function cerrarModal(): void
    {
        $this->mostrarModal = false;
        $this->limpiar();
    }

    protected function limpiar(): void
    {
        $this->reset(['codigoEscaneado', 'producto_id', 'cantidad', 'motivo', 'lote', 'fecha_vencimiento', 'lote_id', 'stock_real', 'observacion']);
        $this->resetValidation();
    }

    public function render()
    {
        $datos = [
            'pocoStock' => Producto::conPocoStock()->with('categoria')->orderBy('nombre')->get(),
            'porVencer' => Lote::proximosAVencer()->with('producto')->whereHas('producto', fn ($q) => $q->where('activo', true))->orderBy('fecha_vencimiento')->get(),
            'productosActivos' => Producto::activos()->orderBy('nombre')->get(['id', 'nombre', 'unidad_medida', 'stock', 'controla_vencimiento']),
        ];

        if ($this->pestana === 'stock') {
            $datos['productos'] = Producto::with('categoria')
                ->when($this->buscar, fn ($q) => $q->where(fn ($q) => $q->where('nombre', 'like', "%{$this->buscar}%")->orWhere('codigo_barras', $this->buscar)))
                ->when($this->filtroTipo, fn ($q) => $q->where('tipo', $this->filtroTipo))
                ->where('activo', true)
                ->orderBy('nombre')
                ->paginate(15);
        }

        if ($this->pestana === 'movimientos') {
            $datos['movimientos'] = MovimientoInventario::with(['producto', 'lote', 'user'])
                ->when($this->buscar, fn ($q) => $q->whereHas('producto', fn ($q) => $q->where('nombre', 'like', "%{$this->buscar}%")))
                ->when($this->movTipo, fn ($q) => $q->where('tipo', $this->movTipo))
                ->when($this->movDesde, fn ($q) => $q->whereDate('created_at', '>=', $this->movDesde))
                ->when($this->movHasta, fn ($q) => $q->whereDate('created_at', '<=', $this->movHasta))
                ->latest('id')
                ->paginate(20);
        }

        // Datos del producto elegido en el formulario (stock actual y lotes)
        $seleccionado = $this->producto_id ? Producto::find($this->producto_id) : null;
        $datos['seleccionado'] = $seleccionado;
        $datos['lotesDisponibles'] = $seleccionado?->controla_vencimiento
            ? $seleccionado->lotes()->where('cantidad_actual', '>', 0)->orderBy('fecha_vencimiento')->get()
            : collect();

        return view('livewire.admin.inventario-index', $datos);
    }
}
