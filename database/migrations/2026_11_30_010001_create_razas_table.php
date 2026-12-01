<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * HU-50: razas dependientes del tipo de animal.
     * El UNIQUE (id, especie_id) habilita la FK compuesta desde publicaciones.
     */
    public function up(): void
    {
        Schema::create('razas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('especie_id')->constrained('especies')->restrictOnDelete();
            $table->string('nombre', 100);
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['especie_id', 'nombre']);
            $table->unique(['id', 'especie_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('razas');
    }
};
