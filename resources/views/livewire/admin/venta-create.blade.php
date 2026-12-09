<div class="grid gap-6 lg:grid-cols-3">
    {{-- ============ Columna izquierda: agregar productos y detalle ============ --}}
    <div class="space-y-6 lg:col-span-2">
        <div class="tarjeta">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="titulo-seccion">Nueva venta</h2>
                <a href="{{ route('admin.ventas.index') }}" wire:navigate class="text-sm text-blue-500 hover:underline">Ver historial de ventas</a>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                {{-- Lector de código de barras: escribe el código y pulsa Enter --}}
                <div>
                    <label class="etiqueta">Código de barras</label>
                    <div class="relative">
                        <flux:icon.qr-code class="pointer-events-none absolute top-2.5 left-3 size-4 text-zinc-400" />
                        <input type="text" id="campo-lector" wire:model="codigo" wire:keydown.enter.prevent="escanear"
                            x-data x-init="$el.focus()" x-on:venta-registrada.window="$el.focus()"
                            class="campo pl-9 font-mono" placeholder="Escanea el producto..." autocomplete="off">
                    </div>
                    <p class="mt-1 text-xs text-zinc-500">El lector agrega el producto automáticamente. Si lo escaneas dos veces, suma 1.</p>
                </div>

                {{-- Búsqueda manual por nombre --}}
                <div class="relative">
                    <label class="etiqueta">O busca por nombre</label>
                    <input type="search" wire:model.live.debounce.300ms="buscar" class="campo" placeholder="Ej: yogurt" autocomplete="off">
                    @if ($resultados->isNotEmpty())
                        <ul class="absolute z-10 mt-1 w-full overflow-hidden rounded-lg border border-zinc-200 bg-white shadow-lg dark:border-zinc-700 dark:bg-zinc-800">
                            @foreach ($resultados as $p)
                                <li>
                                    <button type="button" wire:click="agregar({{ $p->id }})"
                                        class="flex w-full cursor-pointer justify-between px-3 py-2 text-left text-sm text-zinc-700 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-zinc-700">
                                        <span>{{ $p->nombre }} <span class="text-xs text-zinc-500">{{ $p->presentacion }}</span></span>
                                        <span class="text-xs text-zinc-500">S/ {{ number_format($p->precio, 2) }} · stock {{ number_format($p->stock, 0) }}</span>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>

        {{-- Detalle de la venta --}}
        <div class="tarjeta">
            <h3 class="mb-4 font-semibold text-zinc-800 dark:text-white">Detalle</h3>
            @error('carrito') <p class="error-campo mb-3">{{ $message }}</p> @enderror
            <div class="overflow-x-auto">
                <table class="tabla">
                    <thead>
                        <tr><th>Producto</th><th class="text-right">Precio</th><th class="w-32 text-right">Cantidad</th><th class="text-right">Subtotal</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($carrito as $id => $item)
                            <tr wire:key="item-{{ $id }}">
                                <td>
                                    <div class="font-medium">{{ $item['nombre'] }}</div>
                                    <div class="text-xs text-zinc-500">Stock: {{ number_format($item['stock'], 2) }} {{ $item['unidad'] }}</div>
                                </td>
                                <td class="text-right">S/ {{ number_format($item['precio'], 2) }}</td>
                                <td class="text-right">
                                    {{-- .live.debounce: el subtotal y el total se recalculan solos --}}
                                    <input type="number" step="0.01" min="0.01" max="{{ $item['stock'] }}"
                                        wire:model.live.debounce.400ms="carrito.{{ $id }}.cantidad" class="campo text-right">
                                    @error("carrito.$id.cantidad") <p class="error-campo">{{ $message }}</p> @enderror
                                </td>
                                <td class="text-right font-medium">S/ {{ number_format((float) $item['cantidad'] * $item['precio'], 2) }}</td>
                                <td class="text-right">
                                    <button type="button" wire:click="quitar({{ $id }})" class="cursor-pointer text-red-500"><flux:icon.trash class="size-5" /></button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-10 text-center text-zinc-500">Escanea o busca un producto para empezar</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ============ Columna derecha: total y cobro ============ --}}
    <div>
        <div class="tarjeta sticky top-6 space-y-5">
            <div>
                <div class="text-sm text-zinc-500">Total a cobrar</div>
                <div class="text-4xl font-bold text-zinc-800 dark:text-white">S/ {{ number_format($this->total, 2) }}</div>
                <div class="text-xs text-zinc-500">{{ count($carrito) }} producto(s)</div>
            </div>

            <div>
                <label class="etiqueta">Medio de pago</label>
                <select wire:model="medio_pago" class="campo">
                    @foreach (\App\Models\Venta::MEDIOS_PAGO as $clave => $texto)
                        <option value="{{ $clave }}">{{ $texto }}</option>
                    @endforeach
                </select>
                @error('medio_pago') <p class="error-campo">{{ $message }}</p> @enderror
            </div>

            <div class="text-xs text-zinc-500">
                Vendedor: <b>{{ auth()->user()->name }}</b><br>
                Fecha: {{ now()->format('d/m/Y H:i') }}
            </div>

            <button type="button" wire:click="guardar" wire:loading.attr="disabled" class="btn-primario w-full py-3 text-base" @disabled(empty($carrito))>
                <flux:icon.check class="size-5" /> Registrar venta
            </button>
            @if (! empty($carrito))
                <button type="button" x-on:click="if (await confirmar('¿Vaciar la venta?')) $wire.vaciar()" class="btn-secundario w-full">Vaciar</button>
            @endif
        </div>
    </div>
</div>
