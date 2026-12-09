<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $table->string('codigo', 50);
            $table->date('fecha_vencimiento')->nullable();
            $table->decimal('cantidad_inicial', 12, 2);
            $table->decimal('cantidad_actual', 12, 2); // lo que queda del lote
            $table->timestamps();

            $table->unique(['producto_id', 'codigo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lotes');
    }
};
