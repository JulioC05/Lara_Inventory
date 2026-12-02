<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluacion_kpis', function (Blueprint $table) {
            $table->id();
            $table->integer('dia_num');                            // Dias
            $table->date('fecha');                                 // Fecha (2025 para Pre, 2026 para Post)
            $table->enum('etapa', ['pre_test', 'post_test']);      // Etapa del estudio
            $table->integer('ventas_unidades_dia');                // Suma total de unidades vendidas en el día
            $table->integer('skus_quiebre_dia');                   // SKUs con stock = 0
            $table->integer('total_skus')->default(12);            // 12 SKUs Clase A
            $table->decimal('kpi_mape', 5, 2);                     // MAPE Ponderado (%)
            $table->decimal('kpi_fill_rate', 5, 2);                // Fill Rate (%)
            $table->decimal('kpi_stockout_rate', 5, 2);            // Stockout Rate (%)
            $table->decimal('kpi_sobrestock', 5, 2);               // Sobrestock (%)
            $table->integer('estado_quiebre_cod')->default(0);     // 1 o 0
            $table->timestamps();

            // Índice único para evitar registros duplicados por fecha y etapa
            $table->unique(['fecha', 'etapa']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluacion_kpis');
    }
};