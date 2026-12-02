<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PronosticoInventario extends Model
{
    use HasFactory;

    /**
     * Nombre de la tabla asociada en MySQL.
     *
     * @var string
     */
    protected $table = 'pronosticos_inventario';

    /**
     * Los atributos que se pueden asignar masivamente.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'producto_id',
        'demand_forecast_d',
        'lead_time_dias',
        'sigma_d',
        'stock_seguridad_ss',
        'punto_reorden_rop',
        'mape_evaluacion',
        'fecha_calculo',
    ];

    /**
     * Mapeo y conversión de tipos de datos.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'demand_forecast_d' => 'decimal:2',
        'lead_time_dias' => 'integer',
        'sigma_d' => 'decimal:4',
        'stock_seguridad_ss' => 'integer',
        'punto_reorden_rop' => 'integer',
        'mape_evaluacion' => 'decimal:2',
        'fecha_calculo' => 'datetime',
    ];

    /**
     * Relación inversa: Un pronóstico pertenece a un producto.
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }
}
