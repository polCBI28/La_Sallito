<?php

namespace App\Livewire\Admin;

use App\Models\Auditoria;
use App\Models\User;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Módulo AUDITORÍA Y TRAZABILIDAD: quién hizo qué, cuándo,
 * y qué valores cambiaron (anterior → nuevo).
 */
#[Title('Auditoría')]
class AuditoriaIndex extends Component
{
    use WithPagination;

    public string $filtroUsuario = '';

    public string $filtroModulo = '';

    public string $filtroAccion = '';

    public string $desde = '';

    public string $hasta = '';

    public ?int $detalleId = null;

    public function updated($propiedad): void
    {
        if ($propiedad !== 'detalleId') {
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

    public function render()
    {
        $registros = Auditoria::with('user')
            ->when($this->filtroUsuario, fn ($q) => $q->where('user_id', $this->filtroUsuario))
            ->when($this->filtroModulo, fn ($q) => $q->where('auditable_type', $this->filtroModulo))
            ->when($this->filtroAccion, fn ($q) => $q->where('accion', $this->filtroAccion))
            ->when($this->desde, fn ($q) => $q->whereDate('created_at', '>=', $this->desde))
            ->when($this->hasta, fn ($q) => $q->whereDate('created_at', '<=', $this->hasta))
            ->latest('id')
            ->paginate(20);

        return view('livewire.admin.auditoria-index', [
            'registros' => $registros,
            'usuarios' => User::orderBy('name')->get(['id', 'name']),
            'acciones' => Auditoria::distinct()->orderBy('accion')->pluck('accion'),
            'detalle' => $this->detalleId ? Auditoria::with('user')->find($this->detalleId) : null,
        ]);
    }
}
