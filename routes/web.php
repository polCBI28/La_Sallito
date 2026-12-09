<?php

use App\Http\Controllers\Admin\CategoriaController;
use App\Http\Middleware\EnsureTeamMembership;
use App\Livewire\Admin\AuditoriaIndex;
use App\Livewire\Admin\InventarioIndex;
use App\Livewire\Admin\ProduccionIndex;
use App\Livewire\Admin\ProductoIndex;
use App\Livewire\Admin\ReporteIndex;
use App\Livewire\Admin\VentaCreate;
use App\Livewire\Admin\VentaIndex;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::prefix('{current_team}')
    ->middleware(['auth', EnsureTeamMembership::class])
    ->group(function () {
        Route::view('dashboard', 'dashboard')->name('dashboard');
    });

// Módulos del sistema (fuera del grupo {current_team} para que los
// controladores no reciban el nombre del equipo como primer parámetro)
Route::middleware(['auth'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        // Categorías: controlador + vista (patrón de la guía del curso)
        Route::resource('categorias', CategoriaController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        // Resto de módulos: componentes Livewire de página completa (Livewire 4)
        Route::livewire('productos', ProductoIndex::class)->name('productos.index');
        Route::livewire('inventario', InventarioIndex::class)->name('inventario.index');
        Route::livewire('producciones', ProduccionIndex::class)->name('producciones.index');
        Route::livewire('ventas', VentaIndex::class)->name('ventas.index');
        Route::livewire('ventas/nueva', VentaCreate::class)->name('ventas.create');
        Route::livewire('reportes', ReporteIndex::class)->name('reportes.index');
        Route::livewire('auditoria', AuditoriaIndex::class)->name('auditoria.index');
    });

require __DIR__.'/settings.php';
