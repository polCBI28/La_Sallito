{{--
    Modal reutilizable para componentes Livewire.
    Uso: <x-sallito.modal titulo="Editar" :abierto="$mostrarModal" cerrar="cerrarModal"> ... </x-sallito.modal>
--}}
@props(['titulo', 'abierto' => false, 'cerrar' => 'cerrarModal', 'ancho' => 'max-w-2xl'])

@if ($abierto)
    <div class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/70 p-4"
        x-data x-on:keydown.escape.window="$wire.{{ $cerrar }}()">
        <div class="w-full {{ $ancho }} rounded-xl border border-zinc-200 bg-white shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex items-center justify-between border-b border-zinc-200 px-6 py-4 dark:border-zinc-700">
                <h3 class="text-lg font-semibold text-zinc-800 dark:text-white">{{ $titulo }}</h3>
                <button type="button" wire:click="{{ $cerrar }}" class="cursor-pointer text-zinc-400 hover:text-zinc-600 dark:hover:text-white">
                    <flux:icon.x-mark class="size-6" />
                </button>
            </div>

            <div class="max-h-[70vh] overflow-y-auto px-6 py-5">
                {{ $slot }}
            </div>

            @isset($pie)
                <div class="flex justify-end gap-3 border-t border-zinc-200 px-6 py-4 dark:border-zinc-700">
                    {{ $pie }}
                </div>
            @endisset
        </div>
    </div>
@endif
