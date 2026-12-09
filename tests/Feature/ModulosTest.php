<?php

use App\Exceptions\StockInsuficienteException;
use App\Livewire\Admin\InventarioIndex;
use App\Livewire\Admin\ProduccionIndex;
use App\Livewire\Admin\ProductoIndex;
use App\Livewire\Admin\VentaCreate;
use App\Livewire\Admin\VentaIndex;
use App\Models\Auditoria;
use App\Models\Categoria;
use App\Models\Lote;
use App\Models\MovimientoInventario;
use App\Models\Produccion;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use App\Services\InventarioService;
use App\Services\ProduccionService;
use App\Services\VentaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->usuario = User::factory()->create();
    $this->actingAs($this->usuario);
    $this->inventario = app(InventarioService::class);
});

// ------------------------------------------------------------------ Pantallas

test('todas las pantallas cargan sin errores', function (string $ruta) {
    $this->get(route($ruta))->assertOk();
})->with([
    'admin.productos.index', 'admin.inventario.index', 'admin.producciones.index',
    'admin.ventas.index', 'admin.ventas.create', 'admin.reportes.index', 'admin.auditoria.index', 'dashboard',
]);

// ------------------------------------------------------------------ Productos

test('se registra un producto desde la pantalla', function () {
    $categoria = Categoria::factory()->create();

    Livewire::test(ProductoIndex::class)
        ->call('crear')
        ->set('nombre', 'Yogurt de lúcuma')
        ->set('categoria_id', $categoria->id)
        ->set('codigo_barras', '7750000000999')
        ->set('precio', '9.50')
        ->call('guardar')
        ->assertHasNoErrors();

    expect(Producto::where('codigo_barras', '7750000000999')->exists())->toBeTrue();
});

test('el código de barras no se puede repetir', function () {
    $existente = Producto::factory()->create(['codigo_barras' => '123']);

    Livewire::test(ProductoIndex::class)
        ->call('crear')
        ->set('nombre', 'Otro')
        ->set('categoria_id', $existente->categoria_id)
        ->set('codigo_barras', '123')
        ->set('precio', 1)
        ->call('guardar')
        ->assertHasErrors('codigo_barras');
});

test('cambiar el precio guarda el historial de precios', function () {
    $producto = Producto::factory()->create(['precio' => 5]);

    $producto->update(['precio' => 6.5]);

    $ultimo = $producto->historialPrecios()->first();
    expect($producto->historialPrecios()->count())->toBe(2)
        ->and((float) $ultimo->precio_anterior)->toBe(5.0)
        ->and((float) $ultimo->precio_nuevo)->toBe(6.5)
        ->and($ultimo->user_id)->toBe($this->usuario->id);
});

// ------------------------------------------------------------------ Inventario

test('una entrada aumenta el stock y deja el movimiento con su responsable', function () {
    $producto = Producto::factory()->create(['stock' => 0]);

    $this->inventario->entrada($producto, 10, 'compra');

    $mov = MovimientoInventario::first();
    expect((float) $producto->fresh()->stock)->toBe(10.0)
        ->and($mov->tipo)->toBe('entrada')
        ->and((float) $mov->stock_nuevo)->toBe(10.0)
        ->and($mov->user_id)->toBe($this->usuario->id);
});

test('no se puede sacar más stock del que hay', function () {
    $producto = Producto::factory()->create();
    $this->inventario->entrada($producto, 3, 'compra');

    $this->inventario->salida($producto, 5, 'merma');
})->throws(StockInsuficienteException::class);

test('las salidas descuentan primero el lote que vence antes', function () {
    $producto = Producto::factory()->conVencimiento()->create();
    $this->inventario->entrada($producto, 5, 'compra', ['lote' => 'TARDE', 'fecha_vencimiento' => now()->addDays(20)->toDateString()]);
    $this->inventario->entrada($producto, 5, 'compra', ['lote' => 'PRONTO', 'fecha_vencimiento' => now()->addDays(3)->toDateString()]);

    $this->inventario->salida($producto, 7, 'venta');

    expect((float) Lote::where('codigo', 'PRONTO')->first()->cantidad_actual)->toBe(0.0)
        ->and((float) Lote::where('codigo', 'TARDE')->first()->cantidad_actual)->toBe(3.0)
        ->and((float) $producto->fresh()->stock)->toBe(3.0);
});

test('el ajuste deja el stock igual al conteo real', function () {
    $producto = Producto::factory()->create();
    $this->inventario->entrada($producto, 10, 'compra');

    $this->inventario->ajustar($producto, 8, 'Conteo físico');

    expect((float) $producto->fresh()->stock)->toBe(8.0)
        ->and(MovimientoInventario::latest('id')->first()->motivo)->toBe('ajuste');
});

test('el ajuste desde la pantalla exige el motivo', function () {
    $producto = Producto::factory()->create();

    Livewire::test(InventarioIndex::class)
        ->call('abrir', 'ajuste', $producto->id)
        ->set('stock_real', 4)
        ->call('guardar')
        ->assertHasErrors('observacion');
});

test('el lector de código de barras selecciona el producto en inventario', function () {
    $producto = Producto::factory()->create(['codigo_barras' => '7751234']);

    Livewire::test(InventarioIndex::class)
        ->call('abrir', 'entrada')
        ->set('codigoEscaneado', '7751234')
        ->call('escanear')
        ->assertSet('producto_id', $producto->id);
});

test('detecta productos con poco stock y lotes por vencer', function () {
    $bajo = Producto::factory()->conVencimiento()->create(['stock_minimo' => 10]);
    $this->inventario->entrada($bajo, 4, 'compra', ['lote' => 'X', 'fecha_vencimiento' => now()->addDays(2)->toDateString()]);

    expect(Producto::conPocoStock()->pluck('id')->all())->toContain($bajo->id)
        ->and(Lote::proximosAVencer()->count())->toBe(1);
});

// ------------------------------------------------------------------ Producción

function crearProduccion($test, float $leche = 10): array
{
    $yogurt = Producto::factory()->conVencimiento()->create();
    $insumo = Producto::factory()->insumo()->create();
    $test->inventario->entrada($insumo, $leche, 'compra');

    $produccion = app(ProduccionService::class)->registrar([
        'producto_id' => $yogurt->id,
        'cantidad_planificada' => 20,
        'fecha_produccion' => today()->toDateString(),
        'responsable_id' => $test->usuario->id,
    ], [['producto_id' => $insumo->id, 'cantidad' => 8]]);

    return [$produccion, $yogurt, $insumo];
}

test('finalizar una producción descuenta insumos y suma el producto terminado', function () {
    [$produccion, $yogurt, $insumo] = crearProduccion($this);

    app(ProduccionService::class)->iniciar($produccion);
    app(ProduccionService::class)->finalizar($produccion->fresh(), 18, 2, 'Se cortó la leche en un balde', 'L-TEST', now()->addDays(10)->toDateString());

    $produccion->refresh();
    expect($produccion->estado)->toBe('finalizada')
        ->and((float) $insumo->fresh()->stock)->toBe(2.0)
        ->and((float) $yogurt->fresh()->stock)->toBe(18.0)
        ->and($produccion->lote->codigo)->toBe('L-TEST')
        ->and((float) $produccion->merma)->toBe(2.0);
});

test('si falta un insumo la producción no se finaliza y no cambia nada', function () {
    [$produccion, $yogurt, $insumo] = crearProduccion($this, leche: 5);

    expect(fn () => app(ProduccionService::class)->finalizar($produccion, 18))->toThrow(StockInsuficienteException::class);

    expect($produccion->fresh()->estado)->toBe('pendiente')
        ->and((float) $insumo->fresh()->stock)->toBe(5.0)
        ->and((float) $yogurt->fresh()->stock)->toBe(0.0);
});

test('una producción finalizada no se puede cancelar', function () {
    [$produccion] = crearProduccion($this);
    app(ProduccionService::class)->finalizar($produccion, 20);

    app(ProduccionService::class)->cancelar($produccion->fresh(), 'error');
})->throws(DomainException::class);

test('se registra una orden de producción desde la pantalla', function () {
    $yogurt = Producto::factory()->create();
    $insumo = Producto::factory()->insumo()->create();

    Livewire::test(ProduccionIndex::class)
        ->call('crear')
        ->set('producto_id', $yogurt->id)
        ->set('cantidad_planificada', 30)
        ->set('insumos.0.producto_id', $insumo->id)
        ->set('insumos.0.cantidad', 12)
        ->call('guardar')
        ->assertHasNoErrors();

    expect(Produccion::first()->insumos)->toHaveCount(1);
});

// ------------------------------------------------------------------ Ventas

test('una venta calcula el total y descuenta el stock', function () {
    $a = Producto::factory()->create(['precio' => 8.5]);
    $b = Producto::factory()->create(['precio' => 4]);
    $this->inventario->entrada($a, 10, 'compra');
    $this->inventario->entrada($b, 10, 'compra');

    $venta = app(VentaService::class)->registrar([
        ['producto_id' => $a->id, 'cantidad' => 2],
        ['producto_id' => $b->id, 'cantidad' => 3],
    ], 'yape');

    expect((float) $venta->total)->toBe(29.0)
        ->and($venta->user_id)->toBe($this->usuario->id)
        ->and((float) $a->fresh()->stock)->toBe(8.0)
        ->and((float) $b->fresh()->stock)->toBe(7.0);
});

test('si un producto no tiene stock la venta completa no se guarda', function () {
    $a = Producto::factory()->create();
    $b = Producto::factory()->create();
    $this->inventario->entrada($a, 10, 'compra');
    $this->inventario->entrada($b, 1, 'compra');

    expect(fn () => app(VentaService::class)->registrar([
        ['producto_id' => $a->id, 'cantidad' => 2],
        ['producto_id' => $b->id, 'cantidad' => 5],
    ]))->toThrow(StockInsuficienteException::class);

    expect(Venta::count())->toBe(0)
        ->and((float) $a->fresh()->stock)->toBe(10.0);
});

test('anular una venta devuelve los productos al inventario', function () {
    $a = Producto::factory()->create();
    $this->inventario->entrada($a, 10, 'compra');
    $venta = app(VentaService::class)->registrar([['producto_id' => $a->id, 'cantidad' => 4]]);

    Livewire::test(VentaIndex::class)->call('anular', $venta->id, 'Cliente devolvió');

    expect($venta->fresh()->estado)->toBe('anulada')
        ->and((float) $a->fresh()->stock)->toBe(10.0);
});

test('el lector de código de barras agrega productos a la venta', function () {
    $a = Producto::factory()->create(['codigo_barras' => '7750001', 'precio' => 8.5]);
    $this->inventario->entrada($a, 10, 'compra');

    Livewire::test(VentaCreate::class)
        ->set('codigo', '7750001')->call('escanear')
        ->set('codigo', '7750001')->call('escanear')
        ->assertSet("carrito.{$a->id}.cantidad", 2)
        ->assertSet('codigo', '')
        ->call('guardar')
        ->assertHasNoErrors();

    expect((float) Venta::first()->total)->toBe(17.0)
        ->and((float) $a->fresh()->stock)->toBe(8.0);
});

// ------------------------------------------------------------------ Auditoría

test('la auditoría registra quién cambió qué y los valores anteriores y nuevos', function () {
    $producto = Producto::factory()->create(['nombre' => 'Queso', 'precio' => 18]);
    $producto->update(['precio' => 20]);
    $producto->update(['activo' => false]);

    $registros = Auditoria::where('auditable_type', Producto::class)->where('auditable_id', $producto->id)->orderBy('id')->get();

    expect($registros->pluck('accion')->all())->toBe(['creado', 'actualizado', 'desactivado'])
        ->and($registros[1]->user_id)->toBe($this->usuario->id)
        ->and((float) $registros[1]->valores_anteriores['precio'])->toBe(18.0)
        ->and((float) $registros[1]->valores_nuevos['precio'])->toBe(20.0);
});

test('anular una venta queda en la auditoría', function () {
    $a = Producto::factory()->create();
    $this->inventario->entrada($a, 5, 'compra');
    $venta = app(VentaService::class)->registrar([['producto_id' => $a->id, 'cantidad' => 1]]);

    app(VentaService::class)->anular($venta, 'Error de cobro');

    expect(Auditoria::where('auditable_type', Venta::class)->where('accion', 'anulado')->exists())->toBeTrue();
});
