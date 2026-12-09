<?php

namespace App\Livewire\Admin;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Módulo PRODUCTOS: registrar, modificar, consultar, activar/desactivar,
 * historial de precios y lotes con vencimiento.
 */
#[Title('Productos')]
class ProductoIndex extends Component
{
    use WithPagination;

    // ---------- Filtros de la tabla ----------
    public string $buscar = '';

    public string $filtroCategoria = '';

    public string $filtroTipo = '';

    // ---------- Formulario (crear / editar) ----------
    public bool $mostrarModal = false;

    public ?int $productoId = null; // null = crear, con id = editar

    public $categoria_id = '';

    public string $codigo_barras = '';

    public string $nombre = '';

    public string $descripcion = '';

    public string $tipo = 'producto';

    public string $unidad_medida = 'unidad';

    public string $presentacion = '';

    public $precio = '';

    public $stock_minimo = 0;

    public bool $controla_vencimiento = false;

    // ---------- Detalle (historial de precios y lotes) ----------
    public ?int $detalleId = null;

    protected function rules(): array
    {
        return [
            'categoria_id' => 'required|exists:categorias,id',
            'codigo_barras' => ['nullable', 'string', 'max:50', Rule::unique('productos', 'codigo_barras')->ignore($this->productoId)],
            'nombre' => 'required|string|max:150',
            'descripcion' => 'nullable|string|max:255',
            'tipo' => 'required|in:producto,insumo',
            'unidad_medida' => ['required', Rule::in(Producto::UNIDADES)],
            'presentacion' => 'nullable|string|max:100',
            'precio' => 'required|numeric|min:0|max:99999999',
            'stock_minimo' => 'required|numeric|min:0',
            'controla_vencimiento' => 'boolean',
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'categoria_id' => 'categoría',
            'codigo_barras' => 'código de barras',
            'unidad_medida' => 'unidad de medida',
            'stock_minimo' => 'stock mínimo',
        ];
    }

    /** Si cambia algún filtro, volvemos a la página 1 */
    public function updated($propiedad): void
    {
        if (in_array($propiedad, ['buscar', 'filtroCategoria', 'filtroTipo'])) {
            $this->resetPage();
        }
    }

    public function crear(): void
    {
        $this->limpiarFormulario();
        $this->mostrarModal = true;
    }

    public function editar(Producto $producto): void
    {
        $this->resetValidation();
        $this->productoId = $producto->id;
        $this->categoria_id = $producto->categoria_id;
        $this->codigo_barras = (string) $producto->codigo_barras;
        $this->nombre = $producto->nombre;
        $this->descripcion = (string) $producto->descripcion;
        $this->tipo = $producto->tipo;
        $this->unidad_medida = $producto->unidad_medida;
        $this->presentacion = (string) $producto->presentacion;
        $this->precio = $producto->precio;
        $this->stock_minimo = $producto->stock_minimo;
        $this->controla_vencimiento = $producto->controla_vencimiento;
        $this->mostrarModal = true;
    }

    public function guardar(): void
    {
        $datos = $this->validate();

        // Los campos opcionales vacíos se guardan como NULL
        $datos['codigo_barras'] = filled($datos['codigo_barras']) ? trim($datos['codigo_barras']) : null;
        $datos['descripcion'] = $datos['descripcion'] ?: null;
        $datos['presentacion'] = $datos['presentacion'] ?: null;

        if ($this->productoId) {
            Producto::findOrFail($this->productoId)->update($datos);
            $mensaje = 'Producto actualizado correctamente.';
        } else {
            Producto::create($datos);
            $mensaje = 'Producto registrado correctamente.';
        }

        $this->cerrarModal();
        $this->dispatch('alerta', icon: 'success', title: $mensaje);
    }

    /** Activar / desactivar sin eliminar el historial */
    public function cambiarEstado(Producto $producto): void
    {
        $producto->update(['activo' => ! $producto->activo]);

        $this->dispatch('alerta', icon: 'success', title: $producto->activo ? 'Producto activado.' : 'Producto desactivado.');
    }

    public function verDetalle(int $id): void
    {
        $this->detalleId = $id;
    }

    public function cerrarDetalle(): void
    {
        $this->detalleId = null;
    }

    public function cerrarModal(): void
    {
        $this->mostrarModal = false;
        $this->limpiarFormulario();
    }

    protected function limpiarFormulario(): void
    {
        $this->reset([
            'productoId', 'categoria_id', 'codigo_barras', 'nombre', 'descripcion', 'tipo',
            'unidad_medida', 'presentacion', 'precio', 'stock_minimo', 'controla_vencimiento',
        ]);
        $this->resetValidation();
    }

    public function render()
    {
        $productos = Producto::query()
            ->with('categoria')
            ->when($this->buscar, function ($query) {
                $query->where(function ($q) {
                    $q->where('nombre', 'like', "%{$this->buscar}%")
                        ->orWhere('codigo_barras', $this->buscar);
                });
            })
            ->when($this->filtroCategoria, fn ($q) => $q->where('categoria_id', $this->filtroCategoria))
            ->when($this->filtroTipo, fn ($q) => $q->where('tipo', $this->filtroTipo))
            ->orderBy('nombre')
            ->paginate(10);

        $detalle = $this->detalleId
            ? Producto::with(['historialPrecios.user', 'lotes' => fn ($q) => $q->orderBy('fecha_vencimiento')])->find($this->detalleId)
            : null;

        return view('livewire.admin.producto-index', [
            'productos' => $productos,
            'categorias' => Categoria::where('activo', true)->orderBy('nombre')->get(),
            'detalle' => $detalle,
        ]);
    }
}
