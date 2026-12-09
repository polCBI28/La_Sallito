<?php

namespace App\Livewire\Admin;

use App\Models\Categoria;
use Livewire\Component;
use Livewire\WithPagination;

class CategoriaTable extends Component
{
    use WithPagination;

    /** Texto del buscador (se actualiza mientras el usuario escribe) */
    public string $buscar = '';

    /** Al cambiar la búsqueda, volvemos a la página 1 */
    public function updatedBuscar(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $categorias = Categoria::query()
            ->when($this->buscar, fn ($query) => $query->where('nombre', 'like', "%{$this->buscar}%"))
            ->orderBy('nombre')
            ->paginate(10);

        return view('livewire.admin.categoria-table', compact('categorias'));
    }
}
