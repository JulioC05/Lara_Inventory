<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\EvaluacionKpi;
use Carbon\Carbon;

class EvaluarKpisDiarios extends Command
{
    protected $signature = 'prophet:evaluar-kpis {fecha?}';
    protected $description = 'Calcula y registra los KPIs diarios de inventario para la evaluación Post-Test (N=30)';

    public function handle()
    {
        $fechaInput = $this->argument('fecha') ?? now()->toDateString();
        $fecha = Carbon::parse($fechaInput)->toDateString();

        $totalSkus = 12;

        // 1. Demanda vendida en el día para los 12 SKUs Clase A
        $ventasUnidadesDia = (int) DB::table('detalle_venta as dv')
            ->join('ventas as v', 'dv.venta_id', '=', 'v.id')
            ->join('productos as p', 'dv.producto_id', '=', 'p.id')
            ->whereNotNull('p.codigo_barras')
            ->where('p.codigo_barras', 'like', '7750243%')
            ->whereDate('v.fecha_venta', $fecha)
            ->sum('dv.cantidad');

        // 2. Conteo de SKUs en Quiebre (Stock <= 0)
        $skusQuiebreDia = DB::table('productos')
            ->whereNotNull('codigo_barras')
            ->where('codigo_barras', 'like', '7750243%')
            ->where('stock', '<=', 0)
            ->count();

        // 3. Conteo de SKUs en Sobrestock (Stock > ROP + 2 * SS)
        $skusSobrestock = DB::table('productos as p')
            ->join('pronosticos_inventario as pi', 'p.id', '=', 'pi.producto_id')
            ->whereNotNull('p.codigo_barras')
            ->where('p.codigo_barras', 'like', '7750243%')
            ->whereRaw('p.stock > (pi.punto_reorden_rop + (2 * pi.stock_seguridad_ss))')
            ->count();

        // 4. Promedio de MAPE guardado en pronosticos_inventario
        $mapePromedio = DB::table('pronosticos_inventario')->avg('mape_evaluacion') ?? 0;

        // 5. Cálculo porcentual de los indicadores
        $stockoutRate = round(($skusQuiebreDia / $totalSkus) * 100, 2);
        $fillRate = round(100 - $stockoutRate, 2);
        $sobrestockRate = round(($skusSobrestock / $totalSkus) * 100, 2);
        $estadoQuiebreCod = $skusQuiebreDia > 0 ? 1 : 0;

        // Determinar número de día alineado con el inicio del Post-Test (2026-10-25)
        $fechaInicioPost = Carbon::parse('2026-10-25');
        $diaNum = (int) $fechaInicioPost->diffInDays(Carbon::parse($fecha), false) + 1;

        EvaluacionKpi::updateOrCreate(
            ['fecha' => $fecha, 'etapa' => 'post_test'],
            [
                'dia_num' => $diaNum,
                'ventas_unidades_dia' => $ventasUnidadesDia,
                'skus_quiebre_dia' => $skusQuiebreDia,
                'total_skus' => $totalSkus,
                'kpi_mape' => round($mapePromedio, 2),
                'kpi_fill_rate' => $fillRate,
                'kpi_stockout_rate' => $stockoutRate,
                'kpi_sobrestock' => $sobrestockRate,
                'estado_quiebre_cod' => $estadoQuiebreCod,
            ]
        );

        $this->info("KPIs Post-Test evaluados para {$fecha} (Día {$diaNum}):");
        $this->line(" -> Ventas: {$ventasUnidadesDia} u. | MAPE: " . round($mapePromedio, 2) . "% | Fill Rate: {$fillRate}% | Stockout: {$stockoutRate}% | Sobrestock: {$sobrestockRate}%");
    }
}