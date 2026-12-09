<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('producciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos'); // producto a elaborar
            $table->decimal('cantidad_planificada', 12, 2);
            $table->decimal('cantidad_obtenida', 12, 2)->nullable();
            $table->decimal('merma', 12, 2)->default(0);
            $table->date('fecha_produccion');
            $table->enum('estado', ['pendiente', 'en_proceso', 'finalizada', 'cancelada'])->default('pendiente');
            $table->foreignId('responsable_id')->constrained('users');
            $table->foreignId('lote_id')->nullable()->constrained('lotes')->nullOnDelete(); // lote generado al finalizar
            $table->text('observaciones')->nullable(); // mermas e incidencias
            $table->timestamps();
        });

        Schema::create('produccion_insumos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produccion_id')->constrained('producciones')->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained('productos'); // el insumo
            $table->decimal('cantidad', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produccion_insumos');
        Schema::dropIfExists('producciones');
    }
};
