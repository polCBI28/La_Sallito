<div class="space-y-6">
    <div class="tarjeta">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <h2 class="titulo-seccion">Producción interna</h2>
            <button type="button" wire:click="crear" class="btn-primario">
                <flux:icon.plus class="size-4" /> Nueva orden de producción
            </button>
        </div>

        {{-- Filtros --}}
        <div class="mb-4 grid gap-3 md:grid-cols-4">
            <select wire:model.live="filtroEstado" class="campo">
                <option value="">Todos los estados</option>
                @foreach (\App\Models\Produccion::ESTADOS as $clave => $texto)
                    <option value="{{ $clave }}">{{ $texto }}</option>
                @endforeach
            </select>
            <select wire:model.live="filtroProducto" class="campo">
                <option value="">Todos los productos</option>
                @foreach ($productosTerminados as $p)
                    <option value="{{ $p->id }}">{{ $p->nombre }}</option>
                @endforeach
            </select>
            <input type="date" wire:model.live="desde" class="campo" title="Desde">
            <input type="date" wire:model.live="hasta" class="campo" title="Hasta">
        </div>

        {{-- Historial de producciones --}}
        <div class="overflow-x-auto">
            <table class="tabla">
                <thead>
                    <tr>
                        <th>Código</th><th>Fecha</th><th>Producto</th>
                        <th class="text-right">Planificado</th><th class="text-right">Obtenido</th><th class="text-right">Merma</th>
                        <th>Responsable</th><th>Estado</th><th class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($producciones as $prod)
                        @php
                            $insignia = ['pendiente' => 'insignia-gris', 'en_proceso' => 'insignia-azul', 'finalizada' => 'insignia-verde', 'cancelada' => 'insignia-roja'][$prod->estado];
                        @endphp
                        <tr wire:key="prod-{{ $prod->id }}">
                            <td class="font-mono text-xs">{{ $prod->codigo }}</td>
                            <td>{{ $prod->fecha_produccion->format('d/m/Y') }}</td>
                            <td class="font-medium">{{ $prod->producto->nombre }}</td>
                            <td class="text-right">{{ number_format($prod->cantidad_planificada, 2) }}</td>
                            <td class="text-right">{{ $prod->cantidad_obtenida !== null ? number_format($prod->cantidad_obtenida, 2) : '—' }}</td>
                            <td class="text-right">{{ $prod->merma > 0 ? number_format($prod->merma, 2) : '—' }}</td>
                            <td>{{ $prod->responsable->name }}</td>
                            <td><span class="{{ $insignia }}">{{ \App\Models\Produccion::ESTADOS[$prod->estado] }}</span></td>
                            <td class="text-right whitespace-nowrap">
                                <button type="button" wire:click="verDetalle({{ $prod->id }})" title="Ver detalle" class="mr-2 inline-flex cursor-pointer text-zinc-500 hover:text-zinc-300">
                                    <flux:icon.eye class="size-5" />
                                </button>
                                @if ($prod->estado === 'pendiente')
                                    <button type="button" title="Iniciar" wire:click="iniciar({{ $prod->id }})" class="mr-2 inline-flex cursor-pointer text-blue-500 hover:text-blue-400">
                                        <flux:icon.play class="size-5" />
                                    </button>
                                @endif
                                @if ($prod->puedeAvanzar())
                                    <button type="button" title="Finalizar" wire:click="abrirFinalizar({{ $prod->id }})" class="mr-2 inline-flex cursor-pointer text-green-500 hover:text-green-400">
                                        <flux:icon.check-circle class="size-5" />
                                    </button>
                                    <button type="button" title="Cancelar"
                                        x-on:click="const motivo = await pedirTexto('¿Cancelar la producción {{ $prod->codigo }}?', 'Motivo de la cancelación'); if (motivo) $wire.cancelar({{ $prod->id }}, motivo)"
                                        class="inline-flex cursor-pointer text-red-500 hover:text-red-400">
                                        <flux:icon.x-circle class="size-5" />
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="py-8 text-center text-zinc-500">No hay producciones registradas</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $producciones->links() }}</div>
    </div>

    {{-- ============ MODAL: nueva orden ============ --}}
    <x-sallito.modal titulo="Nueva orden de producción" :abierto="$mostrarModal" ancho="max-w-3xl">
        <form id="form-produccion" wire:submit="guardar" class="space-y-5">
            <div class="grid gap-4 md:grid-cols-2">
                <div class="md:col-span-2">
                    <label class="etiqueta">Producto a elaborar <span class="text-red-500">*</span></label>
                    <select wire:model="producto_id" class="campo">
                        <option value="">Selecciona...</option>
                        @foreach ($productosTerminados as $p)
                            <option value="{{ $p->id }}">{{ $p->nombre }} {{ $p->presentacion ? '('.$p->presentacion.')' : '' }}</option>
                        @endforeach
                    </select>
                    @error('producto_id') <p class="error-campo">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="etiqueta">Cantidad a elaborar <span class="text-red-500">*</span></label>
                    <input type="number" step="0.01" min="0" wire:model="cantidad_planificada" class="campo">
                    @error('cantidad_planificada') <p class="error-campo">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="etiqueta">Fecha de producción <span class="text-red-500">*</span></label>
                    <input type="date" wire:model="fecha_produccion" class="campo">
                    @error('fecha_produccion') <p class="error-campo">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-2">
                    <label class="etiqueta">Responsable <span class="text-red-500">*</span></label>
                    <select wire:model="responsable_id" class="campo">
                        @foreach ($usuarios as $u)
                            <option value="{{ $u->id }}">{{ $u->name }}</option>
                        @endforeach
                    </select>
                    @error('responsable_id') <p class="error-campo">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Insumos utilizados --}}
            <div>
                <div class="mb-2 flex items-center justify-between">
                    <label class="etiqueta mb-0">Insumos utilizados <span class="text-red-500">*</span></label>
                    <button type="button" wire:click="agregarInsumo" class="cursor-pointer text-sm text-blue-500 hover:underline">+ Agregar insumo</button>
                </div>
                @error('insumos') <p class="error-campo mb-2">{{ $message }}</p> @enderror
                <div class="space-y-2">
                    @foreach ($insumos as $i => $fila)
                        <div wire:key="insumo-fila-{{ $i }}" class="grid grid-cols-12 items-start gap-2">
                            <div class="col-span-7">
                                <select wire:model="insumos.{{ $i }}.producto_id" class="campo">
                                    <option value="">Selecciona un insumo...</option>
                                    @foreach ($listaInsumos as $ins)
                                        <option value="{{ $ins->id }}">{{ $ins->nombre }} (hay {{ number_format($ins->stock, 2) }} {{ $ins->unidad_medida }})</option>
                                    @endforeach
                                </select>
                                @error("insumos.$i.producto_id") <p class="error-campo">{{ $message }}</p> @enderror
                            </div>
                            <div class="col-span-4">
                                <input type="number" step="0.01" min="0" wire:model="insumos.{{ $i }}.cantidad" class="campo" placeholder="Cantidad">
                                @error("insumos.$i.cantidad") <p class="error-campo">{{ $message }}</p> @enderror
                            </div>
                            <div class="col-span-1 pt-2 text-center">
                                @if (count($insumos) > 1)
                                    <button type="button" wire:click="quitarInsumo({{ $i }})" class="cursor-pointer text-red-500"><flux:icon.trash class="size-5" /></button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
                <p class="mt-2 text-xs text-zinc-500">Los insumos se descuentan del inventario cuando la producción se <b>finaliza</b>.</p>
            </div>

            <div>
                <label class="etiqueta">Observaciones</label>
                <textarea wire:model="observaciones" rows="2" class="campo resize-none"></textarea>
            </div>
        </form>

        <x-slot:pie>
            <button type="button" wire:click="cerrarModal" class="btn-secundario">Cancelar</button>
            <button type="submit" form="form-produccion" class="btn-primario" wire:loading.attr="disabled">Registrar orden</button>
        </x-slot:pie>
    </x-sallito.modal>

    {{-- ============ MODAL: finalizar ============ --}}
    @if ($aFinalizar)
        <x-sallito.modal :titulo="'Finalizar '.$aFinalizar->codigo.' — '.$aFinalizar->producto->nombre" :abierto="true">
            <form id="form-finalizar" wire:submit="finalizar" class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="etiqueta">Cantidad obtenida <span class="text-red-500">*</span></label>
                    <input type="number" step="0.01" min="0" wire:model="cantidad_obtenida" class="campo">
                    <p class="mt-1 text-xs text-zinc-500">Planificado: {{ number_format($aFinalizar->cantidad_planificada, 2) }}</p>
                    @error('cantidad_obtenida') <p class="error-campo">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="etiqueta">Merma / pérdida</label>
                    <input type="number" step="0.01" min="0" wire:model="merma" class="campo">
                    @error('merma') <p class="error-campo">{{ $message }}</p> @enderror
                </div>
                @if ($aFinalizar->producto->controla_vencimiento)
                    <div>
                        <label class="etiqueta">Código de lote</label>
                        <input type="text" wire:model="lote" class="campo font-mono">
                        @error('lote') <p class="error-campo">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="etiqueta">Fecha de vencimiento</label>
                        <input type="date" wire:model="fecha_vencimiento" class="campo">
                        @error('fecha_vencimiento') <p class="error-campo">{{ $message }}</p> @enderror
                    </div>
                @endif
                <div class="md:col-span-2">
                    <label class="etiqueta">Incidencias / observaciones</label>
                    <textarea wire:model="incidencias" rows="2" class="campo resize-none" placeholder="Diferencias, problemas en el proceso, etc."></textarea>
                </div>
                <div class="rounded-lg bg-zinc-100 p-3 text-sm md:col-span-2 dark:bg-zinc-800">
                    <p class="mb-1 font-medium text-zinc-700 dark:text-zinc-200">Al finalizar se descontarán estos insumos:</p>
                    <ul class="list-inside list-disc text-zinc-600 dark:text-zinc-400">
                        @foreach ($aFinalizar->insumos as $ins)
                            <li>{{ $ins->producto->nombre }}: {{ number_format($ins->cantidad, 2) }} {{ $ins->producto->unidad_medida }}
                                @if ($ins->producto->stock < $ins->cantidad)
                                    <span class="text-red-500">(stock insuficiente: hay {{ number_format($ins->producto->stock, 2) }})</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            </form>

            <x-slot:pie>
                <button type="button" wire:click="cerrarModal" class="btn-secundario">Cancelar</button>
                <button type="submit" form="form-finalizar" class="btn-primario" wire:loading.attr="disabled">Finalizar producción</button>
            </x-slot:pie>
        </x-sallito.modal>
    @endif

    {{-- ============ MODAL: detalle ============ --}}
    @if ($detalle)
        <x-sallito.modal :titulo="'Producción '.$detalle->codigo" :abierto="true">
            <dl class="mb-5 grid grid-cols-2 gap-x-6 gap-y-2 text-sm">
                <dt class="text-zinc-500">Producto</dt><dd class="font-medium text-zinc-800 dark:text-white">{{ $detalle->producto->nombre }}</dd>
                <dt class="text-zinc-500">Fecha</dt><dd class="text-zinc-800 dark:text-white">{{ $detalle->fecha_produccion->format('d/m/Y') }}</dd>
                <dt class="text-zinc-500">Responsable</dt><dd class="text-zinc-800 dark:text-white">{{ $detalle->responsable->name }}</dd>
                <dt class="text-zinc-500">Estado</dt><dd class="text-zinc-800 dark:text-white">{{ \App\Models\Produccion::ESTADOS[$detalle->estado] }}</dd>
                <dt class="text-zinc-500">Planificado / obtenido</dt>
                <dd class="text-zinc-800 dark:text-white">{{ number_format($detalle->cantidad_planificada, 2) }} / {{ $detalle->cantidad_obtenida !== null ? number_format($detalle->cantidad_obtenida, 2) : '—' }}</dd>
                <dt class="text-zinc-500">Merma</dt><dd class="text-zinc-800 dark:text-white">{{ number_format($detalle->merma, 2) }}</dd>
                <dt class="text-zinc-500">Lote generado</dt><dd class="font-mono text-zinc-800 dark:text-white">{{ $detalle->lote?->codigo ?? '—' }}</dd>
            </dl>

            <h4 class="mb-2 font-semibold text-zinc-800 dark:text-white">Insumos</h4>
            <table class="tabla mb-4">
                <thead><tr><th>Insumo</th><th class="text-right">Cantidad</th></tr></thead>
                <tbody>
                    @foreach ($detalle->insumos as $ins)
                        <tr><td>{{ $ins->producto->nombre }}</td><td class="text-right">{{ number_format($ins->cantidad, 2) }} {{ $ins->producto->unidad_medida }}</td></tr>
                    @endforeach
                </tbody>
            </table>

            @if ($detalle->observaciones)
                <h4 class="mb-1 font-semibold text-zinc-800 dark:text-white">Observaciones e incidencias</h4>
                <p class="text-sm whitespace-pre-line text-zinc-600 dark:text-zinc-400">{{ $detalle->observaciones }}</p>
            @endif
        </x-sallito.modal>
    @endif
</div>
