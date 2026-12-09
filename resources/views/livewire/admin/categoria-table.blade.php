<div x-data="categoriaTabla()" class="rounded-xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <h2 class="text-xl font-bold text-zinc-800 dark:text-white">Lista de categorías</h2>

        {{-- Buscador: wire:model.live filtra mientras escribes (sin recargar la página) --}}
        <input type="search" wire:model.live.debounce.300ms="buscar" placeholder="Buscar categoría..."
            class="w-64 rounded-lg border border-zinc-300 bg-white px-4 py-2 text-sm text-zinc-900 placeholder-zinc-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-zinc-100 text-left text-xs uppercase text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                <tr>
                    <th class="px-4 py-3">#</th>
                    <th class="px-4 py-3">Nombre</th>
                    <th class="px-4 py-3">Descripción</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 text-zinc-700 dark:divide-zinc-800 dark:text-zinc-300">
                @forelse ($categorias as $categoria)
                    <tr wire:key="categoria-{{ $categoria->id }}">
                        <td class="px-4 py-3">{{ $categorias->firstItem() + $loop->index }}</td>
                        <td class="px-4 py-3 font-medium">{{ $categoria->nombre }}</td>
                        <td class="px-4 py-3">{{ $categoria->descripcion ? Str::limit($categoria->descripcion, 50) : 'Sin descripción' }}</td>
                        <td class="px-4 py-3">
                            @if ($categoria->activo)
                                <span class="rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-700 dark:bg-green-900/40 dark:text-green-400">Activa</span>
                            @else
                                <span class="rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-700 dark:bg-red-900/40 dark:text-red-400">Inactiva</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            {{-- Editar: abre el modal con los datos de la fila --}}
                            <button type="button" title="Editar"
                                @click="abrirModal(@js($categoria->id), @js($categoria->nombre), @js($categoria->descripcion ?? ''))"
                                class="mr-2 inline-flex text-blue-500 hover:text-blue-400">
                                <flux:icon.pencil-square class="size-5" />
                            </button>

                            {{-- Activar / desactivar: pide confirmación con SweetAlert2 --}}
                            <button type="button" title="{{ $categoria->activo ? 'Desactivar' : 'Activar' }}"
                                onclick="confirmarAccion('estado-categoria-{{ $categoria->id }}', '{{ $categoria->activo ? '¿Desactivar categoría?' : '¿Activar categoría?' }}', '{{ $categoria->activo ? 'Sí, desactivar' : 'Sí, activar' }}')"
                                class="inline-flex {{ $categoria->activo ? 'text-red-500 hover:text-red-400' : 'text-green-500 hover:text-green-400' }}">
                                @if ($categoria->activo)
                                    <flux:icon.no-symbol class="size-5" />
                                @else
                                    <flux:icon.check-circle class="size-5" />
                                @endif
                            </button>

                            {{-- Formulario oculto que envía el DELETE al controlador --}}
                            <form id="estado-categoria-{{ $categoria->id }}" method="POST" class="hidden"
                                action="{{ route('admin.categorias.destroy', $categoria) }}">
                                @csrf
                                @method('DELETE')
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-zinc-500">No hay categorías registradas</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($categorias->hasPages())
        <div class="mt-6">{{ $categorias->links() }}</div>
    @endif

    {{-- MODAL DE EDICIÓN (Alpine.js) --}}
    <div x-show="abierto" x-cloak x-transition.opacity @keydown.escape.window="cerrarModal()"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4">
        <div @click.outside="cerrarModal()"
            class="w-full max-w-lg rounded-xl border border-zinc-200 bg-white shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
            {{-- La URL se arma con el id de la categoría elegida --}}
            <form :action="urlBase + '/' + id" method="POST">
                @csrf
                @method('PUT')

                <div class="flex items-center justify-between border-b border-zinc-200 px-6 py-4 dark:border-zinc-700">
                    <h3 class="text-lg font-semibold text-zinc-800 dark:text-white">Editar categoría</h3>
                    <button type="button" @click="cerrarModal()" class="text-zinc-400 hover:text-zinc-600 dark:hover:text-white">
                        <flux:icon.x-mark class="size-6" />
                    </button>
                </div>

                <div class="space-y-4 px-6 py-5">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-zinc-700 dark:text-zinc-300">
                            Nombre <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="nombre" x-model="nombre" maxlength="100" required
                            class="w-full rounded-lg border border-zinc-300 bg-white px-4 py-2.5 text-zinc-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-zinc-700 dark:text-zinc-300">Descripción</label>
                        <textarea name="descripcion" x-model="descripcion" rows="3" maxlength="255"
                            class="w-full resize-none rounded-lg border border-zinc-300 bg-white px-4 py-2.5 text-zinc-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"></textarea>
                    </div>
                </div>

                <div class="flex justify-end gap-3 border-t border-zinc-200 px-6 py-4 dark:border-zinc-700">
                    <button type="button" @click="cerrarModal()"
                        class="rounded-lg bg-zinc-200 px-5 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-300 dark:bg-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-600">
                        Cancelar
                    </button>
                    <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-medium text-white hover:bg-blue-700">
                        Guardar cambios
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@script
<script>
    // Datos y funciones del modal (Alpine.js)
    Alpine.data('categoriaTabla', () => ({
        abierto: false,
        urlBase: @js(url('admin/categorias')),
        id: null,
        nombre: '',
        descripcion: '',

        abrirModal(id, nombre, descripcion) {
            this.id = id;
            this.nombre = nombre;
            this.descripcion = descripcion;
            this.abierto = true;
        },

        cerrarModal() {
            this.abierto = false;
        },
    }));
</script>
@endscript
