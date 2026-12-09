<?php

namespace App\Livewire\Admin;

use App\Exceptions\StockInsuficienteException;
use App\Models\Produccion;
use App\Models\Producto;
use App\Models\User;
use App\Services\ProduccionService;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Módulo PRODUCCIÓN INTERNA: órdenes de producción, insumos utilizados,
 * estados, productos terminados, mermas e incidencias e historial.
 */
#[Title('Producción')]
class ProduccionIndex extends Component
{
    use WithPagination;

    // ---------- Filtros ----------
    public string $filtroEstado = '';

    public string $filtroProducto = '';

    public string $desde = '';

    public string $hasta = '';

    // ---------- Nueva orden ----------
    public bool $mostrarModal = false;

    public $producto_id = '';

    public $cantidad_planificada = '';

    public string $fecha_produccion = '';

    public $responsable_id = '';

    public string $observaciones = '';

    /** Filas de insumos: [['producto_id' => '', 'cantidad' => ''], ...] */
    public array $insumos = [];

    // ---------- Finalizar ----------
    public ?int $finalizarId = null;

    public $cantidad_obtenida = '';

    public $merma = 0;

    public string $lote = '';

    public string $fecha_vencimiento = '';

    public string $incidencias = '';

    // ---------- Detalle ----------
    public ?int $detalleId = null;

    public function updated($propiedad): void
    {
        if (in_array($propiedad, ['filtroEstado', 'filtroProducto', 'desde', 'hasta'])) {
            $this->resetPage();
        }
    }

    // ===================== Nueva orden =====================

    public function crear(): void
    {
        $this->resetValidation();
        $this->reset(['producto_id', 'cantidad_planificada', 'observaciones']);
        $this->fecha_produccion = now()->toDateString();
        $this->responsable_id = auth()->id();
        $this->insumos = [['producto_id' => '', 'cantidad' => '']];
        $this->mostrarModal = true;
    }

    public function agregarInsumo(): void
    {
        $this->insumos[] = ['producto_id' => '', 'cantidad' => ''];
    }

    public function quitarInsumo(int $indice): void
    {
        unset($this->insumos[$indice]);
        $this->insumos = array_values($this->insumos);
    }

    public function guardar(ProduccionService $servicio): void
    {
        $this->validate([
            'producto_id' => 'required|exists:productos,id',
            'cantidad_planificada' => 'required|numeric|gt:0',
            'fecha_produccion' => 'required|date',
            'responsable_id' => 'required|exists:users,id',
            'observaciones' => 'nullable|string|max:1000',
            'insumos' => 'required|array|min:1',
            'insumos.*.producto_id' => 'required|distinct|exists:productos,id',
            'insumos.*.cantidad' => 'required|numeric|gt:0',
        ], [
            'insumos.*.producto_id.distinct' => 'Un insumo está repetido.',
        ], [
            'producto_id' => 'producto',
            'cantidad_planificada' => 'cantidad a elaborar',
            'fecha_produccion' => 'fecha de producción',
            'responsable_id' => 'responsable',
            'insumos.*.producto_id' => 'insumo',
            'insumos.*.cantidad' => 'cantidad del insumo',
        ]);

        $servicio->registrar([
            'producto_id' => $this->producto_id,
            'cantidad_planificada' => $this->cantidad_planificada,
            'fecha_produccion' => $this->fecha_produccion,
            'responsable_id' => $this->responsable_id,
            'observaciones' => $this->observaciones ?: null,
        ], collect($this->insumos)->map(fn ($i) => ['producto_id' => (int) $i['producto_id'], 'cantidad' => (float) $i['cantidad']])->all());

        $this->mostrarModal = false;
        $this->dispatch('alerta', icon: 'success', title: 'Orden de producción registrada.');
    }

    // ===================== Cambios de estado =====================

    public function iniciar(Produccion $produccion, ProduccionService $servicio): void
    {
        $this->ejecutar(fn () => $servicio->iniciar($produccion), 'Producción en proceso.');
    }

    public function abrirFinalizar(Produccion $produccion): void
    {
        $this->resetValidation();
        $this->finalizarId = $produccion->id;
        $this->cantidad_obtenida = $produccion->cantidad_planificada;
        $this->merma = 0;
        $this->lote = $produccion->codigo;
        $this->fecha_vencimiento = $produccion->producto->controla_vencimiento ? now()->addDays(12)->toDateString() : '';
        $this->incidencias = '';
    }

    public function finalizar(ProduccionService $servicio): void
    {
        $this->validate([
            'cantidad_obtenida' => 'required|numeric|min:0',
            'merma' => 'required|numeric|min:0',
            'lote' => 'nullable|string|max:50',
            'fecha_vencimiento' => 'nullable|date',
            'incidencias' => 'nullable|string|max:1000',
        ], [], ['cantidad_obtenida' => 'cantidad obtenida', 'fecha_vencimiento' => 'fecha de vencimiento']);

        $produccion = Produccion::findOrFail($this->finalizarId);

        $ok = $this->ejecutar(fn () => $servicio->finalizar(
            $produccion,
            (float) $this->cantidad_obtenida,
            (float) $this->merma,
            $this->incidencias ?: null,
            $this->lote ?: null,
            $this->fecha_vencimiento ?: null,
        ), 'Producción finalizada. Stock actualizado.');

        if ($ok) {
            $this->finalizarId = null;
        }
    }

    public function cancelar(Produccion $produccion, string $motivo, ProduccionService $servicio): void
    {
        if (blank(trim($motivo))) {
            $this->dispatch('alerta', icon: 'error', title: 'Debes indicar el motivo de la cancelación.');

            return;
        }

        $this->ejecutar(fn () => $servicio->cancelar($produccion, $motivo), 'Producción cancelada.');
    }

    /** Ejecuta una acción y muestra el error de forma amigable si falla */
    protected function ejecutar(callable $accion, string $mensajeExito): bool
    {
        try {
            $accion();
        } catch (StockInsuficienteException|\DomainException $e) {
            $this->dispatch('alerta', icon: 'error', title: 'No se pudo completar', text: $e->getMessage());

            return false;
        }

        $this->dispatch('alerta', icon: 'success', title: $mensajeExito);

        return true;
    }

    public function verDetalle(int $id): void
    {
        $this->detalleId = $id;
    }

    public function cerrarModal(): void
    {
        $this->mostrarModal = false;
        $this->finalizarId = null;
        $this->detalleId = null;
    }

    public function render()
    {
        $producciones = Produccion::with(['producto', 'responsable'])
            ->when($this->filtroEstado, fn ($q) => $q->where('estado', $this->filtroEstado))
            ->when($this->filtroProducto, fn ($q) => $q->where('producto_id', $this->filtroProducto))
            ->when($this->desde, fn ($q) => $q->whereDate('fecha_produccion', '>=', $this->desde))
            ->when($this->hasta, fn ($q) => $q->whereDate('fecha_produccion', '<=', $this->hasta))
            ->latest('fecha_produccion')
            ->latest('id')
            ->paginate(10);

        return view('livewire.admin.produccion-index', [
            'producciones' => $producciones,
            'productosTerminados' => Producto::activos()->where('tipo', 'producto')->orderBy('nombre')->get(),
            'listaInsumos' => Producto::activos()->where('tipo', 'insumo')->orderBy('nombre')->get(),
            'usuarios' => User::orderBy('name')->get(['id', 'name']),
            'aFinalizar' => $this->finalizarId ? Produccion::with(['producto', 'insumos.producto'])->find($this->finalizarId) : null,
            'detalle' => $this->detalleId ? Produccion::with(['producto', 'responsable', 'lote', 'insumos.producto'])->find($this->detalleId) : null,
        ]);
    }
}
