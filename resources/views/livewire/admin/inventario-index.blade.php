<div class="space-y-6">
    {{-- Encabezado con acciones --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-bold text-zinc-800 dark:text-white">Inventario</h1>
        <div class="flex flex-wrap gap-2">
            <button type="button" wire:click="abrir('entrada')" class="btn-primario">
                <flux:icon.arrow-down-tray class="size-4" /> Registrar entrada
            </button>
            <button type="button" wire:click="abrir('salida')" class="btn-peligro">
                <flux:icon.arrow-up-tray class="size-4" /> Registrar salida
            </button>
            <button type="button" wire:click="abrir('ajuste')" class="btn-secundario">
                <flux:icon.adjustments-horizontal class="size-4" /> Ajuste
            </button>
        </div>
    </div>

    {{-- Resumen de alertas --}}
    <div class="grid gap-4 md:grid-cols-2">
        <button type="button" wire:click="$set('pestana', 'alertas')"
            class="tarjeta flex cursor-pointer items-center gap-4 text-left hover:border-red-400">
            <flux:icon.exclamation-triangle class="size-10 text-red-500" />
            <div>
                <div class="text-2xl font-bold text-zinc-800 dark:text-white">{{ $pocoStock->count() }}</div>
                <div class="text-sm text-zinc-500">Productos con poco stock</div>
            </div>
        </button>
        <button type="button" wire:click="$set('pestana', 'alertas')"
            class="tarjeta flex cursor-pointer items-center gap-4 text-left hover:border-amber-400">
            <flux:icon.calendar-days class="size-10 text-amber-500" />
            <div>
                <div class="text-2xl font-bold text-zinc-800 dark:text-white">{{ $porVencer->count() }}</div>
                <div class="text-sm text-zinc-500">Lotes por vencer (próximos {{ \App\Models\Lote::DIAS_ALERTA_VENCIMIENTO }} días) o vencidos</div>
            </div>
        </button>
    </div>

    <div class="tarjeta">
        {{-- Pestañas --}}
        <div class="mb-5 flex gap-1 border-b border-zinc-200 dark:border-zinc-700">
            @foreach (['stock' => 'Stock disponible', 'movimientos' => 'Movimientos', 'alertas' => 'Alertas'] as $clave => $texto)
                <button type="button" wire:click="$set('pestana', '{{ $clave }}')"
                    @class([
                        'cursor-pointer px-4 py-2 text-sm font-medium -mb-px border-b-2',
                        'border-blue-500 text-blue-600 dark:text-blue-400' => $pestana === $clave,
                        'border-transparent text-zinc-500 hover:text-zinc-700 dark:hover:text-zinc-300' => $pestana !== $clave,
                    ])>
                    {{ $texto }}
                </button>
            @endforeach
        </div>

        {{-- ============ STOCK DISPONIBLE ============ --}}
        @if ($pestana === 'stock')
            <div class="mb-4 grid gap-3 md:grid-cols-3">
                <input type="search" wire:model.live.debounce.300ms="buscar" class="campo md:col-span-2" placeholder="Buscar producto o escanear código...">
                <select wire:model.live="filtroTipo" class="campo">
                    <option value="">Productos e insumos</option>
                    <option value="producto">Productos terminados</option>
                    <option value="insumo">Insumos</option>
                </select>
            </div>
            <div class="overflow-x-auto">
                <table class="tabla">
                    <thead>
                        <tr><th>Producto</th><th>Categoría</th><th class="text-right">Stock</th><th class="text-right">Mínimo</th><th>Situación</th><th class="text-right">Acciones</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($productos as $producto)
                            <tr wire:key="stock-{{ $producto->id }}">
                                <td>
                                    <div class="font-medium">{{ $producto->nombre }}</div>
                                    <div class="text-xs text-zinc-500">{{ $producto->tipo === 'insumo' ? 'Insumo' : 'Producto' }} {{ $producto->presentacion ? '· '.$producto->presentacion : '' }}</div>
                                </td>
                                <td>{{ $producto->categoria->nombre }}</td>
                                <td class="text-right font-semibold">{{ number_format($producto->stock, 2) }} <span class="text-xs font-normal text-zinc-500">{{ $producto->unidad_medida }}</span></td>
                                <td class="text-right">{{ number_format($producto->stock_minimo, 2) }}</td>
                                <td>
                                    @if ($producto->stock <= 0)
                                        <span class="insignia-roja">Sin stock</span>
                                    @elseif ($producto->tienePocoStock())
                                        <span class="insignia-amarilla">Poco stock</span>
                                    @else
                                        <span class="insignia-verde">Normal</span>
                                    @endif
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <button type="button" wire:click="abrir('entrada', {{ $producto->id }})" title="Entrada" class="mr-2 inline-flex cursor-pointer text-blue-500"><flux:icon.arrow-down-tray class="size-5" /></button>
                                    <button type="button" wire:click="abrir('salida', {{ $producto->id }})" title="Salida" class="mr-2 inline-flex cursor-pointer text-red-500"><flux:icon.arrow-up-tray class="size-5" /></button>
                                    <button type="button" wire:click="abrir('ajuste', {{ $producto->id }})" title="Ajuste" class="inline-flex cursor-pointer text-zinc-500"><flux:icon.adjustments-horizontal class="size-5" /></button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-8 text-center text-zinc-500">No se encontraron productos</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $productos->links() }}</div>
        @endif

        {{-- ============ MOVIMIENTOS ============ --}}
        @if ($pestana === 'movimientos')
            <div class="mb-4 grid gap-3 md:grid-cols-4">
                <input type="search" wire:model.live.debounce.300ms="buscar" class="campo" placeholder="Buscar producto...">
                <select wire:model.live="movTipo" class="campo">
                    <option value="">Entradas y salidas</option>
                    <option value="entrada">Solo entradas</option>
                    <option value="salida">Solo salidas</option>
                </select>
                <input type="date" wire:model.live="movDesde" class="campo" title="Desde">
                <input type="date" wire:model.live="movHasta" class="campo" title="Hasta">
            </div>
            <div class="overflow-x-auto">
                <table class="tabla">
                    <thead>
                        <tr><th>Fecha</th><th>Producto</th><th>Tipo</th><th>Motivo</th><th class="text-right">Cantidad</th><th class="text-right">Stock</th><th>Lote</th><th>Responsable</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($movimientos as $mov)
                            <tr wire:key="mov-{{ $mov->id }}">
                                <td class="whitespace-nowrap">{{ $mov->created_at->format('d/m/Y H:i') }}</td>
                                <td>{{ $mov->producto->nombre }}</td>
                                <td><span class="{{ $mov->tipo === 'entrada' ? 'insignia-verde' : 'insignia-roja' }}">{{ ucfirst($mov->tipo) }}</span></td>
                                <td>
                                    {{ $mov->motivo_texto }}
                                    @if ($mov->observacion)
                                        <div class="text-xs text-zinc-500">{{ $mov->observacion }}</div>
                                    @endif
                                </td>
                                <td class="text-right font-medium">{{ $mov->tipo === 'entrada' ? '+' : '−' }}{{ number_format($mov->cantidad, 2) }}</td>
                                <td class="text-right text-xs whitespace-nowrap">{{ number_format($mov->stock_anterior, 2) }} → <b>{{ number_format($mov->stock_nuevo, 2) }}</b></td>
                                <td class="font-mono text-xs">{{ $mov->lote?->codigo ?? '—' }}</td>
                                <td>{{ $mov->user?->name ?? 'Sistema' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="py-8 text-center text-zinc-500">No hay movimientos</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $movimientos->links() }}</div>
        @endif

        {{-- ============ ALERTAS ============ --}}
        @if ($pestana === 'alertas')
            <h3 class="mb-2 font-semibold text-zinc-800 dark:text-white">Productos con poco stock</h3>
            <table class="tabla mb-8">
                <thead><tr><th>Producto</th><th class="text-right">Stock</th><th class="text-right">Mínimo</th><th class="text-right">Faltan</th><th></th></tr></thead>
                <tbody>
                    @forelse ($pocoStock as $producto)
                        <tr wire:key="alerta-stock-{{ $producto->id }}">
                            <td class="font-medium">{{ $producto->nombre }}</td>
                            <td class="text-right text-red-500">{{ number_format($producto->stock, 2) }} {{ $producto->unidad_medida }}</td>
                            <td class="text-right">{{ number_format($producto->stock_minimo, 2) }}</td>
                            <td class="text-right">{{ number_format(max(0, $producto->stock_minimo - $producto->stock), 2) }}</td>
                            <td class="text-right"><button type="button" wire:click="abrir('entrada', {{ $producto->id }})" class="cursor-pointer text-sm text-blue-500 hover:underline">Reponer</button></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-4 text-center text-zinc-500">Todo el stock está sobre el mínimo 👍</td></tr>
                    @endforelse
                </tbody>
            </table>

            <h3 class="mb-2 font-semibold text-zinc-800 dark:text-white">Lotes próximos a vencer o vencidos</h3>
            <table class="tabla">
                <thead><tr><th>Producto</th><th>Lote</th><th>Vence</th><th class="text-right">Cantidad</th><th></th></tr></thead>
                <tbody>
                    @forelse ($porVencer as $lote)
                        <tr wire:key="alerta-lote-{{ $lote->id }}">
                            <td class="font-medium">{{ $lote->producto->nombre }}</td>
                            <td class="font-mono">{{ $lote->codigo }}</td>
                            <td>
                                {{ $lote->fecha_vencimiento->format('d/m/Y') }}
                                @if ($lote->estaVencido())
                                    <span class="insignia-roja">Vencido</span>
                                @else
                                    <span class="insignia-amarilla">{{ $lote->fecha_vencimiento->isToday() ? 'Vence hoy' : 'En '.(int) now()->startOfDay()->diffInDays($lote->fecha_vencimiento).' días' }}</span>
                                @endif
                            </td>
                            <td class="text-right">{{ number_format($lote->cantidad_actual, 2) }}</td>
                            <td class="text-right">
                                @if ($lote->estaVencido())
                                    <button type="button" wire:click="abrir('salida', {{ $lote->producto_id }})" class="cursor-pointer text-sm text-red-500 hover:underline">Dar de baja</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-4 text-center text-zinc-500">No hay lotes próximos a vencer 👍</td></tr>
                    @endforelse
                </tbody>
            </table>
        @endif
    </div>

    {{-- ============ MODAL: entrada / salida / ajuste ============ --}}
    @php
        $titulos = ['entrada' => 'Registrar entrada', 'salida' => 'Registrar salida', 'ajuste' => 'Ajuste de inventario'];
        $motivos = $operacion === 'entrada' ? \App\Models\MovimientoInventario::MOTIVOS_ENTRADA : \App\Models\MovimientoInventario::MOTIVOS_SALIDA;
    @endphp
    <x-sallito.modal :titulo="$titulos[$operacion]" :abierto="$mostrarModal">
        <form id="form-movimiento" wire:submit="guardar" class="grid gap-4 md:grid-cols-2">
            {{-- Lector de código de barras --}}
            <div class="md:col-span-2">
                <label class="etiqueta">Escanear código de barras</label>
                <div class="relative">
                    <flux:icon.qr-code class="pointer-events-none absolute top-2.5 left-3 size-4 text-zinc-400" />
                    <input type="text" wire:model="codigoEscaneado" wire:keydown.enter.prevent="escanear" class="campo pl-9 font-mono"
                        placeholder="Pasa el lector o escribe el código y pulsa Enter" autofocus>
                </div>
                @error('codigoEscaneado') <p class="error-campo">{{ $message }}</p> @enderror
            </div>

            <div class="md:col-span-2">
                <label class="etiqueta">Producto <span class="text-red-500">*</span></label>
                <select wire:model.live="producto_id" class="campo">
                    <option value="">Selecciona...</option>
                    @foreach ($productosActivos as $p)
                        <option value="{{ $p->id }}">{{ $p->nombre }} ({{ number_format($p->stock, 2) }} {{ $p->unidad_medida }})</option>
                    @endforeach
                </select>
                @error('producto_id') <p class="error-campo">{{ $message }}</p> @enderror
                @if ($seleccionado)
                    <p class="mt-1 text-xs text-zinc-500">Stock actual: <b>{{ number_format($seleccionado->stock, 2) }} {{ $seleccionado->unidad_medida }}</b></p>
                @endif
            </div>

            @if ($operacion === 'ajuste')
                <div class="md:col-span-2">
                    <label class="etiqueta">Stock real contado <span class="text-red-500">*</span></label>
                    <input type="number" step="0.01" min="0" wire:model="stock_real" class="campo" placeholder="Cantidad que hay físicamente">
                    @error('stock_real') <p class="error-campo">{{ $message }}</p> @enderror
                    <p class="mt-1 text-xs text-zinc-500">El sistema calcula la diferencia y registra la entrada o salida necesaria.</p>
                </div>
            @else
                <div>
                    <label class="etiqueta">Cantidad <span class="text-red-500">*</span></label>
                    <input type="number" step="0.01" min="0" wire:model="cantidad" class="campo">
                    @error('cantidad') <p class="error-campo">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="etiqueta">Motivo <span class="text-red-500">*</span></label>
                    <select wire:model.live="motivo" class="campo">
                        @foreach ($motivos as $clave => $texto)
                            @continue(in_array($clave, ['venta', 'consumo_produccion', 'produccion', 'anulacion_venta', 'ajuste']))
                            <option value="{{ $clave }}">{{ $texto }}</option>
                        @endforeach
                    </select>
                    @error('motivo') <p class="error-campo">{{ $message }}</p> @enderror
                </div>
            @endif

            {{-- Lotes: solo si el producto controla vencimiento --}}
            @if ($seleccionado?->controla_vencimiento && $operacion === 'entrada')
                <div>
                    <label class="etiqueta">Código de lote</label>
                    <input type="text" wire:model="lote" class="campo font-mono" placeholder="Se genera solo si lo dejas vacío">
                    @error('lote') <p class="error-campo">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="etiqueta">Fecha de vencimiento</label>
                    <input type="date" wire:model="fecha_vencimiento" class="campo">
                    @error('fecha_vencimiento') <p class="error-campo">{{ $message }}</p> @enderror
                </div>
            @endif

            @if ($seleccionado?->controla_vencimiento && $operacion === 'salida' && $lotesDisponibles->isNotEmpty())
                <div class="md:col-span-2">
                    <label class="etiqueta">Lote</label>
                    <select wire:model="lote_id" class="campo">
                        <option value="">Automático (primero el que vence antes)</option>
                        @foreach ($lotesDisponibles as $l)
                            <option value="{{ $l->id }}">{{ $l->codigo }} — vence {{ $l->fecha_vencimiento?->format('d/m/Y') ?? 's/f' }} — quedan {{ number_format($l->cantidad_actual, 2) }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="md:col-span-2">
                <label class="etiqueta">
                    Observación
                    @if ($operacion === 'ajuste' || $motivo === 'otro') <span class="text-red-500">*</span> @endif
                </label>
                <input type="text" wire:model="observacion" class="campo" placeholder="{{ $operacion === 'ajuste' ? 'Motivo del ajuste (obligatorio)' : 'Opcional' }}">
                @error('observacion') <p class="error-campo">{{ $message }}</p> @enderror
            </div>
        </form>

        <x-slot:pie>
            <button type="button" wire:click="cerrarModal" class="btn-secundario">Cancelar</button>
            <button type="submit" form="form-movimiento" class="btn-primario" wire:loading.attr="disabled">Registrar</button>
        </x-slot:pie>
    </x-sallito.modal>
</div>
