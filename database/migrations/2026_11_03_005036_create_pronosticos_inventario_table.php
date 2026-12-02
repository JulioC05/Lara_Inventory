<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pronosticos_inventario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos')->onDelete('cascade');
            
            // Métricas calculadas por Python / Prophet
            $table->decimal('demand_forecast_d', 10, 2);      // Demanda diaria estimada (d)
            $table->integer('lead_time_dias');                // Lead Time promedio (L) obtenido de Compras
            $table->decimal('sigma_d', 10, 4);                // Desviación estándar de errores (σd)
            $table->integer('stock_seguridad_ss');            // Stock de Seguridad Dinámico (SS)
            $table->integer('punto_reorden_rop');             // Punto de Reorden (ROP)
            $table->decimal('mape_evaluacion', 5, 2);         // Error del modelo en %
            
            $table->timestamp('fecha_calculo')->useCurrent();  // Fecha/Hora de la última inferencia
            $table->timestamps();

            // Un solo pronóstico activo por producto (se actualiza en cada corrida de Python)
            $table->unique('producto_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pronosticos_inventario');
    }
};