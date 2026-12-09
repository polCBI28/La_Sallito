<div class="space-y-6">
    <div class="tarjeta">
        {{-- Encabezado y filtros --}}
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <h2 class="titulo-seccion">Productos e insumos</h2>
            <button type="button" wire:click="crear" class="btn-primario">
                <flux:icon.plus class="size-4" /> Nuevo producto
            </button>
        </div>

        <div class="mb-4 grid gap-3 md:grid-cols-3">
            <input type="search" wire:model.live.debounce.300ms="buscar" class="campo"
                placeholder="Buscar por nombre o escanear código de barras...">
            <select wire:model.live="filtroCategoria" class="campo">
                <option value="">Todas las categorías</option>
                @foreach ($categorias as $categoria)
                    <option value="{{ $categoria->id }}">{{ $categoria->nombre }}</option>
                @endforeach
            </select>
            <select wire:model.live="filtroTipo" class="campo">
                <option value="">Productos e insumos</option>
                <option value="producto">Solo productos terminados</option>
                <option value="insumo">Solo insumos</option>
            </select>
        </div>

        {{-- Tabla --}}
        <div class="overflow-x-auto">
            <table class="tabla">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Nombre</th>
                        <th>Categoría</th>
                        <th>Tipo</th>
                        <th class="text-right">Precio</th>
                        <th class="text-right">Stock</th>
                        <th>Estado</th>
                        <th class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($productos as $producto)
                        <tr wire:key="producto-{{ $producto->id }}" @class(['opacity-50' => ! $producto->activo])>
                            <td class="font-mono text-xs">{{ $producto->codigo_barras ?? '—' }}</td>
                            <td>
                                <div class="font-medium">{{ $producto->nombre }}</div>
                                <div class="text-xs text-zinc-500">{{ $producto->presentacion }}</div>
                            </td>
                            <td>{{ $producto->categoria->nombre }}</td>
                            <td>
                                <span class="{{ $producto->tipo === 'producto' ? 'insignia-azul' : 'insignia-gris' }}">
                                    {{ $producto->tipo === 'producto' ? 'Producto' : 'Insumo' }}
                                </span>
                            </td>
                            <td class="text-right">S/ {{ number_format($producto->precio, 2) }}</td>
                            <td class="text-right whitespace-nowrap">
                                <span @class(['font-semibold text-red-500' => $producto->tienePocoStock()])>
                                    {{ rtrim(rtrim(number_format($producto->stock, 2), '0'), '.') }}
                                </span>
                                <span class="text-xs text-zinc-500">{{ $producto->unidad_medida }}</span>
                                @if ($producto->tienePocoStock())
                                    <flux:icon.exclamation-triangle class="inline size-4 text-red-500" title="Poco stock" />
                                @endif
                            </td>
                            <td>
                                <span class="{{ $producto->activo ? 'insignia-verde' : 'insignia-roja' }}">
                                    {{ $producto->activo ? 'Activo' : 'Inactivo' }}
                                </span>
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <button type="button" wire:click="verDetalle({{ $producto->id }})" title="Historial de precios y lotes"
                                    class="mr-2 inline-flex cursor-pointer text-zinc-500 hover:text-zinc-300">
                                    <flux:icon.clock class="size-5" />
                                </button>
                                <button type="button" wire:click="editar({{ $producto->id }})" title="Editar"
                                    class="mr-2 inline-flex cursor-pointer text-blue-500 hover:text-blue-400">
                                    <flux:icon.pencil-square class="size-5" />
                                </button>
                                <button type="button" title="{{ $producto->activo ? 'Desactivar' : 'Activar' }}"
                                    x-on:click="if (await confirmar(@js($producto->activo ? '¿Desactivar producto?' : '¿Activar producto?'))) $wire.cambiarEstado({{ $producto->id }})"
                                    class="inline-flex cursor-pointer {{ $producto->activo ? 'text-red-500 hover:text-red-400' : 'text-green-500 hover:text-green-400' }}">
                                    @if ($producto->activo)
                                        <flux:icon.no-symbol class="size-5" />
                                    @else
                                        <flux:icon.check-circle class="size-5" />
                                    @endif
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-zinc-500">No se encontraron productos</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $productos->links() }}</div>
    </div>

    {{-- ============ MODAL: crear / editar ============ --}}
    <x-sallito.modal :titulo="$productoId ? 'Editar producto' : 'Nuevo producto'" :abierto="$mostrarModal">
        <form id="form-producto" wire:submit="guardar" class="grid gap-4 md:grid-cols-2">
            <div class="md:col-span-2">
                <label class="etiqueta">Nombre <span class="text-red-500">*</span></label>
                <input type="text" wire:model="nombre" class="campo" placeholder="Ej: Yogurt de fresa" autofocus>
                @error('nombre') <p class="error-campo">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="etiqueta">Categoría <span class="text-red-500">*</span></label>
                <select wire:model="categoria_id" class="campo">
                    <option value="">Selecciona...</option>
                    @foreach ($categorias as $categoria)
                        <option value="{{ $categoria->id }}">{{ $categoria->nombre }}</option>
                    @endforeach
                </select>
                @error('categoria_id') <p class="error-campo">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="etiqueta">Tipo <span class="text-red-500">*</span></label>
                <select wire:model="tipo" class="campo">
                    <option value="producto">Producto terminado (se vende)</option>
                    <option value="insumo">Insumo (se usa en producción)</option>
                </select>
                @error('tipo') <p class="error-campo">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="etiqueta">Código de barras</label>
                {{-- El lector escribe el código y pulsa Enter: .prevent evita que se envíe el formulario --}}
                <input type="text" wire:model="codigo_barras" class="campo font-mono" placeholder="Escanea o escribe el código"
                    x-on:keydown.enter.prevent>
                @error('codigo_barras') <p class="error-campo">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="etiqueta">Presentación</label>
                <input type="text" wire:model="presentacion" class="campo" placeholder="Ej: Botella 1 L, Vaso 180 g">
                @error('presentacion') <p class="error-campo">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="etiqueta">Unidad de medida <span class="text-red-500">*</span></label>
                <select wire:model="unidad_medida" class="campo">
                    @foreach (\App\Models\Producto::UNIDADES as $unidad)
                        <option value="{{ $unidad }}">{{ ucfirst($unidad) }}</option>
                    @endforeach
                </select>
                @error('unidad_medida') <p class="error-campo">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="etiqueta">Precio (S/) <span class="text-red-500">*</span></label>
                <input type="number" step="0.01" min="0" wire:model="precio" class="campo" placeholder="0.00">
                @error('precio') <p class="error-campo">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="etiqueta">Stock mínimo (alerta)</label>
                <input type="number" step="0.01" min="0" wire:model="stock_minimo" class="campo">
                @error('stock_minimo') <p class="error-campo">{{ $message }}</p> @enderror
            </div>

            <div class="flex items-center gap-2 pt-6">
                <input type="checkbox" id="controla_vencimiento" wire:model="controla_vencimiento" class="size-4 rounded">
                <label for="controla_vencimiento" class="text-sm text-zinc-700 dark:text-zinc-300">Controla lotes y fecha de vencimiento</label>
            </div>

            <div class="md:col-span-2">
                <label class="etiqueta">Descripción</label>
                <textarea wire:model="descripcion" rows="2" class="campo resize-none"></textarea>
                @error('descripcion') <p class="error-campo">{{ $message }}</p> @enderror
            </div>

            @unless ($productoId)
                <p class="text-xs text-zinc-500 md:col-span-2">
                    El stock inicial se registra en <b>Inventario → Entradas</b>, así queda en el historial de movimientos.
                </p>
            @endunless
        </form>

        <x-slot:pie>
            <button type="button" wire:click="cerrarModal" class="btn-secundario">Cancelar</button>
            <button type="submit" form="form-producto" class="btn-primario" wire:loading.attr="disabled">Guardar</button>
        </x-slot:pie>
    </x-sallito.modal>

    {{-- ============ MODAL: historial de precios y lotes ============ --}}
    @if ($detalle)
        <x-sallito.modal :titulo="$detalle->nombre" :abierto="true" cerrar="cerrarDetalle">
            <h4 class="mb-2 font-semibold text-zinc-800 dark:text-white">Historial de precios</h4>
            <table class="tabla mb-6">
                <thead>
                    <tr><th>Fecha</th><th class="text-right">Anterior</th><th class="text-right">Nuevo</th><th>Usuario</th></tr>
                </thead>
                <tbody>
                    @forelse ($detalle->historialPrecios as $cambio)
                        <tr>
                            <td>{{ $cambio->created_at->format('d/m/Y H:i') }}</td>
                            <td class="text-right">{{ $cambio->precio_anterior !== null ? 'S/ '.number_format($cambio->precio_anterior, 2) : '—' }}</td>
                            <td class="text-right font-medium">S/ {{ number_format($cambio->precio_nuevo, 2) }}</td>
                            <td>{{ $cambio->user?->name ?? 'Sistema' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-zinc-500">Sin cambios registrados</td></tr>
                    @endforelse
                </tbody>
            </table>

            @if ($detalle->controla_vencimiento)
                <h4 class="mb-2 font-semibold text-zinc-800 dark:text-white">Lotes</h4>
                <table class="tabla">
                    <thead>
                        <tr><th>Lote</th><th>Vencimiento</th><th class="text-right">Inicial</th><th class="text-right">Disponible</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($detalle->lotes as $lote)
                            <tr>
                                <td class="font-mono">{{ $lote->codigo }}</td>
                                <td>
                                    {{ $lote->fecha_vencimiento?->format('d/m/Y') ?? '—' }}
                                    @if ($lote->cantidad_actual > 0 && $lote->estaVencido())
                                        <span class="insignia-roja">Vencido</span>
                                    @endif
                                </td>
                                <td class="text-right">{{ number_format($lote->cantidad_inicial, 2) }}</td>
                                <td class="text-right font-medium">{{ number_format($lote->cantidad_actual, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-zinc-500">Sin lotes registrados</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        </x-sallito.modal>
    @endif
</div>
