<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-zinc-800 dark:text-white">Hola, {{ auth()->user()->name }}</h1>
        <p class="text-sm text-zinc-500">Resumen de hoy, {{ now()->translatedFormat('l d \d\e F \d\e Y') }}</p>
    </div>

    {{-- Indicadores del día --}}
    <div class="grid gap-4 md:grid-cols-4">
        <a href="{{ route('admin.ventas.index') }}" wire:navigate class="tarjeta hover:border-blue-400">
            <div class="text-sm text-zinc-500">Ingresos de hoy</div>
            <div class="text-2xl font-bold text-zinc-800 dark:text-white">S/ {{ number_format($ingresosHoy, 2) }}</div>
            <div class="text-xs text-zinc-500">{{ $ventasHoy }} venta(s)</div>
        </a>
        <a href="{{ route('admin.producciones.index') }}" wire:navigate class="tarjeta hover:border-blue-400">
            <div class="text-sm text-zinc-500">Producciones abiertas</div>
            <div class="text-2xl font-bold text-zinc-800 dark:text-white">{{ $enProceso }}</div>
            <div class="text-xs text-zinc-500">pendientes o en proceso</div>
        </a>
        <a href="{{ route('admin.inventario.index', ['pestana' => 'alertas']) }}" wire:navigate class="tarjeta hover:border-red-400">
            <div class="text-sm text-zinc-500">Poco stock</div>
            <div @class(['text-2xl font-bold', 'text-red-500' => $totalPocoStock > 0, 'text-zinc-800 dark:text-white' => $totalPocoStock === 0])>{{ $totalPocoStock }}</div>
            <div class="text-xs text-zinc-500">productos bajo el mínimo</div>
        </a>
        <a href="{{ route('admin.inventario.index', ['pestana' => 'alertas']) }}" wire:navigate class="tarjeta hover:border-amber-400">
            <div class="text-sm text-zinc-500">Por vencer</div>
            <div @class(['text-2xl font-bold', 'text-amber-500' => $totalPorVencer > 0, 'text-zinc-800 dark:text-white' => $totalPorVencer === 0])>{{ $totalPorVencer }}</div>
            <div class="text-xs text-zinc-500">lotes en los próximos {{ \App\Models\Lote::DIAS_ALERTA_VENCIMIENTO }} días</div>
        </a>
    </div>

    {{-- Accesos rápidos --}}
    <div class="flex flex-wrap gap-3">
        <a href="{{ route('admin.ventas.create') }}" wire:navigate class="btn-primario"><flux:icon.shopping-cart class="size-4" /> Nueva venta</a>
        <a href="{{ route('admin.producciones.index') }}" wire:navigate class="btn-secundario"><flux:icon.beaker class="size-4" /> Producción</a>
        <a href="{{ route('admin.inventario.index') }}" wire:navigate class="btn-secundario"><flux:icon.archive-box class="size-4" /> Inventario</a>
        <a href="{{ route('admin.reportes.index') }}" wire:navigate class="btn-secundario"><flux:icon.chart-bar class="size-4" /> Reportes</a>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="tarjeta">
            <h2 class="mb-3 font-semibold text-zinc-800 dark:text-white">Productos con poco stock</h2>
            <ul class="space-y-2 text-sm">
                @forelse ($pocoStock as $p)
                    <li class="flex justify-between text-zinc-700 dark:text-zinc-300">
                        <span>{{ $p->nombre }}</span>
                        <span class="text-red-500">{{ number_format($p->stock, 2) }} / {{ number_format($p->stock_minimo, 2) }}</span>
                    </li>
                @empty
                    <li class="text-zinc-500">Todo en orden 👍</li>
                @endforelse
            </ul>
        </div>

        <div class="tarjeta">
            <h2 class="mb-3 font-semibold text-zinc-800 dark:text-white">Próximos a vencer</h2>
            <ul class="space-y-2 text-sm">
                @forelse ($porVencer as $lote)
                    <li class="flex justify-between text-zinc-700 dark:text-zinc-300">
                        <span>{{ $lote->producto->nombre }} <span class="font-mono text-xs text-zinc-500">{{ $lote->codigo }}</span></span>
                        <span @class(['text-red-500' => $lote->estaVencido(), 'text-amber-500' => ! $lote->estaVencido()])>{{ $lote->fecha_vencimiento->format('d/m') }}</span>
                    </li>
                @empty
                    <li class="text-zinc-500">Nada por vencer 👍</li>
                @endforelse
            </ul>
        </div>

        <div class="tarjeta">
            <h2 class="mb-3 font-semibold text-zinc-800 dark:text-white">Últimas ventas</h2>
            <ul class="space-y-2 text-sm">
                @forelse ($ultimasVentas as $v)
                    <li class="flex justify-between text-zinc-700 dark:text-zinc-300">
                        <span>{{ $v->codigo }} <span class="text-xs text-zinc-500">{{ $v->fecha->format('d/m H:i') }}</span></span>
                        <span @class(['line-through text-zinc-500' => $v->estado === 'anulada'])>S/ {{ number_format($v->total, 2) }}</span>
                    </li>
                @empty
                    <li class="text-zinc-500">Aún no hay ventas</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
