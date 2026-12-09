<div class="space-y-6">
    {{-- Encabezado y selección del periodo --}}
    <div class="tarjeta no-imprimir">
        <div class="flex flex-wrap items-end gap-4">
            <div>
                <label class="etiqueta">Periodo</label>
                <select wire:model.live="periodo" class="campo">
                    <option value="hoy">Hoy</option>
                    <option value="semana">Esta semana</option>
                    <option value="mes">Este mes</option>
                    <option value="personalizado">Personalizado</option>
                </select>
            </div>
            <div>
                <label class="etiqueta">Desde</label>
                <input type="date" wire:model.live="desde" class="campo">
            </div>
            <div>
                <label class="etiqueta">Hasta</label>
                <input type="date" wire:model.live="hasta" class="campo">
            </div>
            <button type="button" onclick="window.print()" class="btn-secundario ml-auto">
                <flux:icon.printer class="size-4" /> Imprimir / Guardar PDF
            </button>
        </div>
    </div>

    <div>
        <h1 class="text-2xl font-bold text-zinc-800 dark:text-white">Reporte La Sallito</h1>
        <p class="text-sm text-zinc-500">
            Del {{ \Illuminate\Support\Carbon::parse($desde)->format('d/m/Y') }} al {{ \Illuminate\Support\Carbon::parse($hasta)->format('d/m/Y') }}
            · generado el {{ now()->format('d/m/Y H:i') }}
        </p>
    </div>

    {{-- Indicadores --}}
    <div class="grid gap-4 md:grid-cols-3">
        <div class="tarjeta">
            <div class="text-sm text-zinc-500">Ingresos del periodo</div>
            <div class="text-3xl font-bold text-zinc-800 dark:text-white">S/ {{ number_format($ingresos, 2) }}</div>
        </div>
        <div class="tarjeta">
            <div class="text-sm text-zinc-500">Número de ventas</div>
            <div class="text-3xl font-bold text-zinc-800 dark:text-white">{{ $numeroVentas }}</div>
        </div>
        <div class="tarjeta">
            <div class="text-sm text-zinc-500">Venta promedio</div>
            <div class="text-3xl font-bold text-zinc-800 dark:text-white">S/ {{ number_format($ticketPromedio, 2) }}</div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Ventas por día --}}
        <div class="tarjeta">
            <h2 class="mb-4 font-semibold text-zinc-800 dark:text-white">Ventas por día</h2>
            <table class="tabla">
                <thead><tr><th>Día</th><th class="text-right">Ventas</th><th class="text-right">Total</th><th class="w-1/3"></th></tr></thead>
                <tbody>
                    @forelse ($ventasPorDia as $dia)
                        <tr>
                            <td class="whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($dia->dia)->translatedFormat('D d/m') }}</td>
                            <td class="text-right">{{ $dia->cantidad }}</td>
                            <td class="text-right font-medium">S/ {{ number_format($dia->total, 2) }}</td>
                            <td>
                                <div class="h-2 rounded-full bg-blue-500" style="width: {{ max(2, round($dia->total / $maxDia * 100)) }}%"></div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-4 text-center text-zinc-500">Sin ventas en el periodo</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Productos más vendidos --}}
        <div class="tarjeta">
            <h2 class="mb-4 font-semibold text-zinc-800 dark:text-white">Productos más vendidos</h2>
            <table class="tabla">
                <thead><tr><th>#</th><th>Producto</th><th class="text-right">Cantidad</th><th class="text-right">Importe</th></tr></thead>
                <tbody>
                    @forelse ($masVendidos as $p)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td class="font-medium">{{ $p->nombre }}</td>
                            <td class="text-right">{{ number_format($p->unidades, 2) }} <span class="text-xs text-zinc-500">{{ $p->unidad_medida }}</span></td>
                            <td class="text-right">S/ {{ number_format($p->importe, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-4 text-center text-zinc-500">Sin ventas en el periodo</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Producción realizada --}}
    <div class="tarjeta">
        <h2 class="mb-4 font-semibold text-zinc-800 dark:text-white">Producción realizada</h2>
        <table class="tabla">
            <thead><tr><th>Producto</th><th class="text-right">Órdenes</th><th class="text-right">Planificado</th><th class="text-right">Obtenido</th><th class="text-right">Merma</th><th class="text-right">Rendimiento</th></tr></thead>
            <tbody>
                @forelse ($produccion as $p)
                    <tr>
                        <td class="font-medium">{{ $p->nombre }}</td>
                        <td class="text-right">{{ $p->ordenes }}</td>
                        <td class="text-right">{{ number_format($p->planificado, 2) }}</td>
                        <td class="text-right">{{ number_format($p->obtenido, 2) }} <span class="text-xs text-zinc-500">{{ $p->unidad_medida }}</span></td>
                        <td class="text-right">{{ number_format($p->merma, 2) }}</td>
                        <td class="text-right">{{ $p->planificado > 0 ? number_format($p->obtenido / $p->planificado * 100, 1).' %' : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-4 text-center text-zinc-500">Sin producciones finalizadas en el periodo</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Poco stock --}}
        <div class="tarjeta">
            <h2 class="mb-4 font-semibold text-zinc-800 dark:text-white">Productos con poco stock</h2>
            <table class="tabla">
                <thead><tr><th>Producto</th><th class="text-right">Stock</th><th class="text-right">Mínimo</th></tr></thead>
                <tbody>
                    @forelse ($pocoStock as $p)
                        <tr>
                            <td>{{ $p->nombre }}</td>
                            <td class="text-right text-red-500">{{ number_format($p->stock, 2) }} {{ $p->unidad_medida }}</td>
                            <td class="text-right">{{ number_format($p->stock_minimo, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-4 text-center text-zinc-500">Ningún producto bajo el mínimo</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Próximos a vencer --}}
        <div class="tarjeta">
            <h2 class="mb-4 font-semibold text-zinc-800 dark:text-white">Productos próximos a vencer</h2>
            <table class="tabla">
                <thead><tr><th>Producto</th><th>Lote</th><th>Vence</th><th class="text-right">Cantidad</th></tr></thead>
                <tbody>
                    @forelse ($porVencer as $lote)
                        <tr>
                            <td>{{ $lote->producto->nombre }}</td>
                            <td class="font-mono text-xs">{{ $lote->codigo }}</td>
                            <td @class(['text-red-500' => $lote->estaVencido()])>{{ $lote->fecha_vencimiento->format('d/m/Y') }}</td>
                            <td class="text-right">{{ number_format($lote->cantidad_actual, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-4 text-center text-zinc-500">Ningún lote próximo a vencer</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Stock actual --}}
    <div class="tarjeta">
        <h2 class="mb-4 font-semibold text-zinc-800 dark:text-white">Stock actual</h2>
        <table class="tabla">
            <thead><tr><th>Producto</th><th>Tipo</th><th>Categoría</th><th class="text-right">Stock</th><th class="text-right">Valorizado</th></tr></thead>
            <tbody>
                @foreach ($stockActual as $p)
                    <tr>
                        <td>{{ $p->nombre }}</td>
                        <td>{{ $p->tipo === 'producto' ? 'Producto' : 'Insumo' }}</td>
                        <td>{{ $p->categoria->nombre }}</td>
                        <td class="text-right">{{ number_format($p->stock, 2) }} <span class="text-xs text-zinc-500">{{ $p->unidad_medida }}</span></td>
                        <td class="text-right">S/ {{ number_format($p->stock * $p->precio, 2) }}</td>
                    </tr>
                @endforeach
                <tr class="font-bold">
                    <td colspan="4" class="text-right">Total valorizado</td>
                    <td class="text-right">S/ {{ number_format($stockActual->sum(fn ($p) => $p->stock * $p->precio), 2) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
