<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EvaluacionKpi extends Model
{
    use HasFactory;

    protected $table = 'evaluacion_kpis';

    protected $fillable = [
        'dia_num',
        'fecha', // <--- Debe estar presente aquí
        'etapa',
        'ventas_unidades_dia',
        'skus_quiebre_dia',
        'total_skus',
        'kpi_mape',
        'kpi_fill_rate',
        'kpi_stockout_rate',
        'kpi_sobrestock',
        'estado_quiebre_cod',
    ];

    protected $casts = [
        'dia_num' => 'integer',
        'fecha' => 'date',
        'ventas_unidades_dia' => 'integer',
        'skus_quiebre_dia' => 'integer',
        'total_skus' => 'integer',
        'kpi_mape' => 'decimal:2',
        'kpi_fill_rate' => 'decimal:2',
        'kpi_stockout_rate' => 'decimal:2',
        'kpi_sobrestock' => 'decimal:2',
        'estado_quiebre_cod' => 'integer',
    ];
}