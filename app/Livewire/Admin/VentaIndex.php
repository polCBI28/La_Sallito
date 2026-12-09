<?php

namespace App\Livewire\Admin;

use App\Models\User;
use App\Models\Venta;
use App\Services\VentaService;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Consulta de ventas: historial, detalle y anulación.
 */
#[Title('Ventas')]
class VentaIndex extends Component
{
    use WithPagination;

    public string $desde = '';

    public string $hasta = '';

    public string $filtroEstado = '';

    public string $filtroMedio = '';

    public string $filtroUsuario = '';

    public ?int $detalleId = null;

    public function mount(): void
    {
        $this->desde = now()->startOfMonth()->toDateString();
        $this->hasta = now()->toDateString();
    }

    public function updated($propiedad): void
    {
        if (in_array($propiedad, ['desde', 'hasta', 'filtroEstado', 'filtroMedio', 'filtroUsuario'])) {
            $this->resetPage();
        }
    }

    public function verDetalle(int $id): void
    {
        $this->detalleId = $id;
    }

    public function cerrarModal(): void
    {
        $this->detalleId = null;
    }

    public function anular(Venta $venta, string $motivo, VentaService $servicio): void
    {
        if (blank(trim($motivo))) {
            return;
        }

        try {
            $servicio->anular($venta, trim($motivo));
        } catch (\DomainException $e) {
            $this->dispatch('alerta', icon: 'error', title: $e->getMessage());

            return;
        }

        $this->dispatch('alerta', icon: 'success', title: "Venta {$venta->codigo} anulada", text: 'Los productos volvieron al inventario.');
    }

    protected function consulta()
    {
        return Venta::query()
            ->when($this->desde, fn ($q) => $q->whereDate('fecha', '>=', $this->desde))
            ->when($this->hasta, fn ($q) => $q->whereDate('fecha', '<=', $this->hasta))
            ->when($this->filtroEstado, fn ($q) => $q->where('estado', $this->filtroEstado))
            ->when($this->filtroMedio, fn ($q) => $q->where('medio_pago', $this->filtroMedio))
            ->when($this->filtroUsuario, fn ($q) => $q->where('user_id', $this->filtroUsuario));
    }

    public function render()
    {
        return view('livewire.admin.venta-index', [
            'ventas' => $this->consulta()->with('user')->withCount('detalles')->latest('fecha')->paginate(15),
            // Solo las ventas válidas suman al total del periodo
            'totalPeriodo' => (clone $this->consulta())->where('estado', 'registrada')->sum('total'),
            'cantidadPeriodo' => (clone $this->consulta())->where('estado', 'registrada')->count(),
            'usuarios' => User::orderBy('name')->get(['id', 'name']),
            'detalle' => $this->detalleId ? Venta::with(['user', 'detalles.producto'])->find($this->detalleId) : null,
        ]);
    }
}
