<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('productos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('categoria_id')->constrained('categorias');
            $table->string('codigo_barras', 50)->nullable()->unique(); // lo lee el lector de código de barras
            $table->string('nombre', 150);
            $table->string('descripcion')->nullable();
            $table->enum('tipo', ['producto', 'insumo'])->default('producto'); // producto terminado o insumo
            $table->string('unidad_medida', 20);         // unidad, litro, kg...
            $table->string('presentacion', 100)->nullable(); // Ej: Botella 1 L
            $table->decimal('precio', 10, 2)->default(0);
            $table->decimal('stock', 12, 2)->default(0);
            $table->decimal('stock_minimo', 12, 2)->default(0); // para la alerta de poco stock
            $table->boolean('controla_vencimiento')->default(false); // si maneja lotes y vencimientos
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('productos');
    }
};
