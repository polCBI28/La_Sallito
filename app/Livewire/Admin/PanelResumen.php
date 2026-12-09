<?php

namespace App\Livewire\Admin;

use App\Models\Lote;
use App\Models\Produccion;
use App\Models\Producto;
use App\Models\Venta;
use Livewire\Component;

/**
 * Resumen del día que se muestra en el panel principal (dashboard).
 */
class PanelResumen extends Component
{
    public function render()
    {
        $ventasHoy = Venta::where('estado', 'registrada')->whereDate('fecha', today());

        return view('livewire.admin.panel-resumen', [
            'ingresosHoy' => (float) (clone $ventasHoy)->sum('total'),
            'ventasHoy' => (clone $ventasHoy)->count(),
            'enProceso' => Produccion::whereIn('estado', ['pendiente', 'en_proceso'])->count(),
            'pocoStock' => Producto::conPocoStock()->orderBy('nombre')->limit(6)->get(),
            'totalPocoStock' => Producto::conPocoStock()->count(),
            'porVencer' => Lote::proximosAVencer()->with('producto')->orderBy('fecha_vencimiento')->limit(6)->get(),
            'totalPorVencer' => Lote::proximosAVencer()->count(),
            'ultimasVentas' => Venta::with('user')->latest('fecha')->limit(5)->get(),
        ]);
    }
}
