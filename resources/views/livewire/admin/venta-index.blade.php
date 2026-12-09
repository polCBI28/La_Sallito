<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-bold text-zinc-800 dark:text-white">Ventas</h1>
        <a href="{{ route('admin.ventas.create') }}" wire:navigate class="btn-primario">
            <flux:icon.shopping-cart class="size-4" /> Nueva venta
        </a>
    </div>

    {{-- Totales del periodo filtrado --}}
    <div class="grid gap-4 md:grid-cols-2">
        <div class="tarjeta">
            <div class="text-sm text-zinc-500">Ingresos del periodo</div>
            <div class="text-3xl font-bold text-zinc-800 dark:text-white">S/ {{ number_format($totalPeriodo, 2) }}</div>
        </div>
        <div class="tarjeta">
            <div class="text-sm text-zinc-500">Ventas registradas</div>
            <div class="text-3xl font-bold text-zinc-800 dark:text-white">{{ $cantidadPeriodo }}</div>
        </div>
    </div>

    <div class="tarjeta">
        <div class="mb-4 grid gap-3 md:grid-cols-5">
            <input type="date" wire:model.live="desde" class="campo" title="Desde">
            <input type="date" wire:model.live="hasta" class="campo" title="Hasta">
            <select wire:model.live="filtroEstado" class="campo">
                <option value="">Todos los estados</option>
                <option value="registrada">Registradas</option>
                <option value="anulada">Anuladas</option>
            </select>
            <select wire:model.live="filtroMedio" class="campo">
                <option value="">Todos los medios de pago</option>
                @foreach (\App\Models\Venta::MEDIOS_PAGO as $clave => $texto)
                    <option value="{{ $clave }}">{{ $texto }}</option>
                @endforeach
            </select>
            <select wire:model.live="filtroUsuario" class="campo">
                <option value="">Todos los vendedores</option>
                @foreach ($usuarios as $u)
                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="overflow-x-auto">
            <table class="tabla">
                <thead>
                    <tr><th>Código</th><th>Fecha</th><th>Vendedor</th><th>Medio de pago</th><th class="text-right">Productos</th><th class="text-right">Total</th><th>Estado</th><th class="text-right">Acciones</th></tr>
                </thead>
                <tbody>
                    @forelse ($ventas as $venta)
                        <tr wire:key="venta-{{ $venta->id }}" @class(['opacity-60' => $venta->estado === 'anulada'])>
                            <td class="font-mono text-xs">{{ $venta->codigo }}</td>
                            <td class="whitespace-nowrap">{{ $venta->fecha->format('d/m/Y H:i') }}</td>
                            <td>{{ $venta->user->name }}</td>
                            <td>{{ \App\Models\Venta::MEDIOS_PAGO[$venta->medio_pago] ?? '—' }}</td>
                            <td class="text-right">{{ $venta->detalles_count }}</td>
                            <td class="text-right font-semibold">S/ {{ number_format($venta->total, 2) }}</td>
                            <td><span class="{{ $venta->estado === 'registrada' ? 'insignia-verde' : 'insignia-roja' }}">{{ ucfirst($venta->estado) }}</span></td>
                            <td class="text-right whitespace-nowrap">
                                <button type="button" wire:click="verDetalle({{ $venta->id }})" title="Ver detalle" class="mr-2 inline-flex cursor-pointer text-zinc-500 hover:text-zinc-300">
                                    <flux:icon.eye class="size-5" />
                                </button>
                                @if ($venta->estado === 'registrada')
                                    <button type="button" title="Anular"
                                        x-on:click="const motivo = await pedirTexto('¿Anular la venta {{ $venta->codigo }}?', 'Motivo de la anulación'); if (motivo) $wire.anular({{ $venta->id }}, motivo)"
                                        class="inline-flex cursor-pointer text-red-500 hover:text-red-400">
                                        <flux:icon.x-circle class="size-5" />
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-8 text-center text-zinc-500">No hay ventas en este periodo</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $ventas->links() }}</div>
    </div>

    {{-- ============ MODAL: detalle de venta ============ --}}
    @if ($detalle)
        <x-sallito.modal :titulo="'Venta '.$detalle->codigo" :abierto="true">
            <div class="mb-4 grid grid-cols-2 gap-2 text-sm">
                <div><span class="text-zinc-500">Fecha:</span> <span class="text-zinc-800 dark:text-white">{{ $detalle->fecha->format('d/m/Y H:i') }}</span></div>
                <div><span class="text-zinc-500">Vendedor:</span> <span class="text-zinc-800 dark:text-white">{{ $detalle->user->name }}</span></div>
                <div><span class="text-zinc-500">Medio de pago:</span> <span class="text-zinc-800 dark:text-white">{{ \App\Models\Venta::MEDIOS_PAGO[$detalle->medio_pago] ?? '—' }}</span></div>
                <div><span class="text-zinc-500">Estado:</span> <span class="{{ $detalle->estado === 'registrada' ? 'insignia-verde' : 'insignia-roja' }}">{{ ucfirst($detalle->estado) }}</span></div>
            </div>
            @if ($detalle->estado === 'anulada')
                <p class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-700 dark:bg-red-900/30 dark:text-red-400">Motivo de anulación: {{ $detalle->motivo_anulacion }}</p>
            @endif
            <table class="tabla">
                <thead><tr><th>Producto</th><th class="text-right">Cantidad</th><th class="text-right">Precio</th><th class="text-right">Subtotal</th></tr></thead>
                <tbody>
                    @foreach ($detalle->detalles as $d)
                        <tr>
                            <td>{{ $d->producto->nombre }}</td>
                            <td class="text-right">{{ number_format($d->cantidad, 2) }}</td>
                            <td class="text-right">S/ {{ number_format($d->precio_unitario, 2) }}</td>
                            <td class="text-right">S/ {{ number_format($d->subtotal, 2) }}</td>
                        </tr>
                    @endforeach
                    <tr class="font-bold">
                        <td colspan="3" class="text-right">TOTAL</td>
                        <td class="text-right">S/ {{ number_format($detalle->total, 2) }}</td>
                    </tr>
                </tbody>
            </table>
        </x-sallito.modal>
    @endif
</div>
