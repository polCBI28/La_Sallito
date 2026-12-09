<div class="space-y-6">
    <div class="tarjeta">
        <h2 class="titulo-seccion mb-6">Auditoría y trazabilidad</h2>

        <div class="mb-4 grid gap-3 md:grid-cols-5">
            <select wire:model.live="filtroUsuario" class="campo">
                <option value="">Todos los usuarios</option>
                @foreach ($usuarios as $u)
                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                @endforeach
            </select>
            <select wire:model.live="filtroModulo" class="campo">
                <option value="">Todos los módulos</option>
                @foreach (\App\Models\Auditoria::MODULOS as $clase => $nombre)
                    <option value="{{ $clase }}">{{ $nombre }}</option>
                @endforeach
            </select>
            <select wire:model.live="filtroAccion" class="campo">
                <option value="">Todas las acciones</option>
                @foreach ($acciones as $accion)
                    <option value="{{ $accion }}">{{ ucfirst($accion) }}</option>
                @endforeach
            </select>
            <input type="date" wire:model.live="desde" class="campo" title="Desde">
            <input type="date" wire:model.live="hasta" class="campo" title="Hasta">
        </div>

        <div class="overflow-x-auto">
            <table class="tabla">
                <thead>
                    <tr><th>Fecha y hora</th><th>Usuario</th><th>Acción</th><th>Módulo</th><th>Registro</th><th>Cambios</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($registros as $r)
                        @php
                            $color = match ($r->accion) {
                                'creado', 'activado', 'finalizado' => 'insignia-verde',
                                'anulado', 'cancelado', 'eliminado', 'desactivado' => 'insignia-roja',
                                default => 'insignia-azul',
                            };
                        @endphp
                        <tr wire:key="aud-{{ $r->id }}">
                            <td class="whitespace-nowrap">{{ $r->created_at->format('d/m/Y H:i:s') }}</td>
                            <td>{{ $r->user?->name ?? 'Sistema' }}</td>
                            <td><span class="{{ $color }}">{{ ucfirst($r->accion) }}</span></td>
                            <td>{{ $r->modulo }}</td>
                            <td class="font-mono text-xs">#{{ $r->auditable_id }}</td>
                            <td class="max-w-xs truncate text-xs text-zinc-500">
                                {{ collect($r->valores_nuevos ?? $r->valores_anteriores ?? [])->keys()->implode(', ') }}
                            </td>
                            <td class="text-right">
                                <button type="button" wire:click="verDetalle({{ $r->id }})" class="inline-flex cursor-pointer text-zinc-500 hover:text-zinc-300" title="Ver cambios">
                                    <flux:icon.eye class="size-5" />
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-zinc-500">No hay registros de auditoría</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $registros->links() }}</div>
    </div>

    {{-- ============ MODAL: valores anteriores y nuevos ============ --}}
    @if ($detalle)
        <x-sallito.modal :titulo="ucfirst($detalle->accion).' — '.$detalle->modulo.' #'.$detalle->auditable_id" :abierto="true">
            <p class="mb-4 text-sm text-zinc-500">
                {{ $detalle->user?->name ?? 'Sistema' }} · {{ $detalle->created_at->format('d/m/Y H:i:s') }}
                @if ($detalle->ip) · IP {{ $detalle->ip }} @endif
            </p>
            @php
                $anteriores = $detalle->valores_anteriores ?? [];
                $nuevos = $detalle->valores_nuevos ?? [];
                $campos = array_unique(array_merge(array_keys($anteriores), array_keys($nuevos)));
            @endphp
            <table class="tabla">
                <thead><tr><th>Campo</th><th>Valor anterior</th><th>Valor nuevo</th></tr></thead>
                <tbody>
                    @foreach ($campos as $campo)
                        <tr>
                            <td class="font-medium">{{ str_replace('_', ' ', $campo) }}</td>
                            <td class="text-red-600 dark:text-red-400">{{ is_array($anteriores[$campo] ?? null) ? json_encode($anteriores[$campo]) : ($anteriores[$campo] ?? '—') }}</td>
                            <td class="text-green-600 dark:text-green-400">{{ is_array($nuevos[$campo] ?? null) ? json_encode($nuevos[$campo]) : ($nuevos[$campo] ?? '—') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-sallito.modal>
    @endif
</div>
