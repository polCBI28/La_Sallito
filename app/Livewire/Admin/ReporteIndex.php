<?php

namespace App\Livewire\Admin;

use App\Models\Lote;
use App\Models\Produccion;
use App\Models\Producto;
use App\Models\Venta;
use App\Models\VentaDetalle;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Módulo REPORTES: ventas del día / semana / mes, productos más vendidos,
 * ingresos por periodo, producción realizada, stock actual,
 * productos con poco stock y próximos a vencer.
 */
#[Title('Reportes')]
class ReporteIndex extends Component
{
    /** hoy | semana | mes | personalizado */
    #[Url]
    public string $periodo = 'hoy';

    #[Url]
    public string $desde = '';

    #[Url]
    public string $hasta = '';

    public function mount(): void
    {
        $this->aplicarPeriodo();
    }

    public function updatedPeriodo(): void
    {
        $this->aplicarPeriodo();
    }

    public function updatedDesde(): void
    {
        $this->periodo = 'personalizado';
    }

    public function updatedHasta(): void
    {
        $this->periodo = 'personalizado';
    }

    protected function aplicarPeriodo(): void
    {
        [$inicio, $fin] = match ($this->periodo) {
            'semana' => [now()->startOfWeek(), now()],
            'mes' => [now()->startOfMonth(), now()],
            'personalizado' => [$this->desde ?: now()->toDateString(), $this->hasta ?: now()->toDateString()],
            default => [now(), now()],
        };

        $this->desde = Carbon::parse($inicio)->toDateString();
        $this->hasta = Carbon::parse($fin)->toDateString();
    }

    public function render()
    {
        $desde = Carbon::parse($this->desde)->startOfDay();
        $hasta = Carbon::parse($this->hasta)->endOfDay();

        // Solo cuentan las ventas registradas (las anuladas no son ingresos)
        $ventas = Venta::where('estado', 'registrada')->whereBetween('fecha', [$desde, $hasta]);

        $ingresos = (float) (clone $ventas)->sum('total');
        $numeroVentas = (clone $ventas)->count();

        // Ventas agrupadas por día (sirve para el resumen semanal y mensual)
        $ventasPorDia = (clone $ventas)
            ->selectRaw('DATE(fecha) as dia, COUNT(*) as cantidad, SUM(total) as total')
            ->groupBy('dia')
            ->orderBy('dia')
            ->get();

        $masVendidos = VentaDetalle::query()
            ->join('ventas', 'ventas.id', '=', 'venta_detalles.venta_id')
            ->join('productos', 'productos.id', '=', 'venta_detalles.producto_id')
            ->where('ventas.estado', 'registrada')
            ->whereBetween('ventas.fecha', [$desde, $hasta])
            ->groupBy('productos.id', 'productos.nombre', 'productos.unidad_medida')
            ->select('productos.nombre', 'productos.unidad_medida', DB::raw('SUM(venta_detalles.cantidad) as unidades'), DB::raw('SUM(venta_detalles.subtotal) as importe'))
            ->orderByDesc('unidades')
            ->limit(10)
            ->get();

        $produccion = Produccion::query()
            ->join('productos', 'productos.id', '=', 'producciones.producto_id')
            ->where('producciones.estado', 'finalizada')
            ->whereBetween('producciones.fecha_produccion', [$desde->toDateString(), $hasta->toDateString()])
            ->groupBy('productos.id', 'productos.nombre', 'productos.unidad_medida')
            ->select(
                'productos.nombre',
                'productos.unidad_medida',
                DB::raw('COUNT(*) as ordenes'),
                DB::raw('SUM(producciones.cantidad_planificada) as planificado'),
                DB::raw('SUM(producciones.cantidad_obtenida) as obtenido'),
                DB::raw('SUM(producciones.merma) as merma'),
            )
            ->orderBy('productos.nombre')
            ->get();

        return view('livewire.admin.reporte-index', [
            'ingresos' => $ingresos,
            'numeroVentas' => $numeroVentas,
            'ticketPromedio' => $numeroVentas ? $ingresos / $numeroVentas : 0,
            'ventasPorDia' => $ventasPorDia,
            'maxDia' => (float) ($ventasPorDia->max('total') ?: 1),
            'masVendidos' => $masVendidos,
            'produccion' => $produccion,
            'stockActual' => Producto::activos()->with('categoria')->orderBy('tipo')->orderBy('nombre')->get(),
            'pocoStock' => Producto::conPocoStock()->orderBy('nombre')->get(),
            'porVencer' => Lote::proximosAVencer()->with('producto')->orderBy('fecha_vencimiento')->get(),
        ]);
    }
}
