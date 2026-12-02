<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\EvaluacionKpi;

class PreTestSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('evaluacion_kpis')->where('etapa', 'pre_test')->delete();

        $datosPreTest = [
            ['dia_num' => 1,  'fecha' => '2025-10-26', 'etapa' => 'pre_test', 'ventas_unidades_dia' => 93,  'skus_quiebre_dia' => 0, 'total_skus' => 12, 'kpi_mape' => 26.70, 'kpi_fill_rate' => 100.00, 'kpi_stockout_rate' => 0.00,  'kpi_sobrestock' => 0.00, 'estado_quiebre_cod' => 0],
            ['dia_num' => 2,  'fecha' => '2025-10-27', 'etapa' => 'pre_test', 'ventas_unidades_dia' => 26,  'skus_quiebre_dia' => 2, 'total_skus' => 12, 'kpi_mape' => 22.92, 'kpi_fill_rate' => 83.33,  'kpi_stockout_rate' => 16.67, 'kpi_sobrestock' => 0.00, 'estado_quiebre_cod' => 1],
            ['dia_num' => 3,  'fecha' => '2025-10-28', 'etapa' => 'pre_test', 'ventas_unidades_dia' => 41,  'skus_quiebre_dia' => 0, 'total_skus' => 12, 'kpi_mape' => 27.60, 'kpi_fill_rate' => 100.00, 'kpi_stockout_rate' => 0.00,  'kpi_sobrestock' => 0.00, 'estado_quiebre_cod' => 0],
            ['dia_num' => 4,  'fecha' => '2025-10-29', 'etapa' => 'pre_test', 'ventas_unidades_dia' => 37,  'skus_quiebre_dia' => 1, 'total_skus' => 12, 'kpi_mape' => 32.82, 'kpi_fill_rate' => 91.67,  'kpi_stockout_rate' => 8.33,  'kpi_sobrestock' => 0.00, 'estado_quiebre_cod' => 1],
            ['dia_num' => 5,  'fecha' => '2025-10-30', 'etapa' => 'pre_test', 'ventas_unidades_dia' => 59,  'skus_quiebre_dia' => 1, 'total_skus' => 12, 'kpi_mape' => 23.40, 'kpi_fill_rate' => 91.67,  'kpi_stockout_rate' => 8.33,  'kpi_sobrestock' => 0.00, 'estado_quiebre_cod' => 1],
            ['dia_num' => 6,  'fecha' => '2025-10-31', 'etapa' => 'pre_test', 'ventas_unidades_dia' => 345, 'skus_quiebre_dia' => 0, 'total_skus' => 12, 'kpi_mape' => 24.15, 'kpi_fill_rate' => 100.00, 'kpi_stockout_rate' => 0.00,  'kpi_sobrestock' => 0.00, 'estado_quiebre_cod' => 0],
            ['dia_num' => 7,  'fecha' => '2025-11-01', 'etapa' => 'pre_test', 'ventas_unidades_dia' => 445, 'skus_quiebre_dia' => 0, 'total_skus' => 12, 'kpi_mape' => 33.15, 'kpi_fill_rate' => 100.00, 'kpi_stockout_rate' => 0.00,  'kpi_sobrestock' => 0.00, 'estado_quiebre_cod' => 0],
            ['dia_num' => 8,  'fecha' => '2025-11-02', 'etapa' => 'pre_test', 'ventas_unidades_dia' => 83,  'skus_quiebre_dia' => 0, 'total_skus' => 12, 'kpi_mape' => 28.31, 'kpi_fill_rate' => 100.00, 'kpi_stockout_rate' => 0.00,  'kpi_sobrestock' => 0.00, 'estado_quiebre_cod' => 0],
            ['dia_num' => 9,  'fecha' => '2025-11-03', 'etapa' => 'pre_test', 'ventas_unidades_dia' => 27,  'skus_quiebre_dia' => 4, 'total_skus' => 12, 'kpi_mape' => 29.94, 'kpi_fill_rate' => 66.67,  'kpi_stockout_rate' => 33.33, 'kpi_sobrestock' => 0.00, 'estado_quiebre_cod' => 1],
            ['dia_num' => 10, 'fecha' => '2025-11-04', 'etapa' => 'pre_test', 'ventas_unidades_dia' => 37,  'skus_quiebre_dia' => 2, 'total_skus' => 12, 'kpi_mape' => 26.97, 'kpi_fill_rate' => 83.33,  'kpi_stockout_rate' => 16.67, 'kpi_sobrestock' => 0.00, 'estado_quiebre_cod' => 1],
            ['dia_num' => 11, 'fecha' => '2025-11-05', 'etapa' => 'pre_test', 'ventas_unidades_dia' => 44,  'skus_quiebre_dia' => 3, 'total_skus' => 12, 'kpi_mape' => 31.10, 'kpi_fill_rate' => 75.00,  'kpi_stockout_rate' => 25.00, 'kpi_sobrestock' => 0.00, 'estado_quiebre_cod' => 1],
            ['dia_num' => 12, 'fecha' => '2025-11-06', 'etapa' => 'pre_test', 'ventas_unidades_dia' => 64,  'skus_quiebre_dia' => 0, 'total_skus' => 12, 'kpi_mape' => 24.80, 'kpi_fill_rate' => 100.00, 'kpi_stockout_rate' => 0.00,  'kpi_sobrestock' => 0.00, 'estado_quiebre_cod' => 0],
            ['dia_num' => 13, 'fecha' => '2025-11-07', 'etapa' => 'pre_test', 'ventas_unidades_dia' => 185, 'skus_quiebre_dia' => 0, 'total_skus' => 12, 'kpi_mape' => 25.18, 'kpi_fill_rate' => 100.00, 'kpi_stockout_rate' => 0.00,  'kpi_sobrestock' => 0.00, 'estado_quiebre_cod' => 0],
            ['dia_num' => 14, 'fecha' => '2025-11-08', 'etapa' => 'pre_test', 'ventas_unidades_dia' => 233, 'skus_quiebre_dia' => 0, 'total_skus' => 12, 'kpi_mape' => 22.45, 'kpi_fill_rate' => 100.00, 'kpi_stockout_rate' => 0.00,  'kpi_sobrestock' => 0.00, 'estado_quiebre_cod' => 0],
            ['dia_num' => 15, 'fecha' => '2025-11-09', 'etapa' => 'pre_test', 'ventas_unidades_dia' => 95,  'skus_quiebre_dia' => 0, 'total_skus' => 12, 'kpi_mape' => 23.46, 'kpi_fill_rate' => 100.00, 'kpi_stockout_rate' => 0.00,  'kpi_sobrestock' => 0.00, 'estado_quiebre_cod' => 0],
            ['dia_num' => 16, 'fecha' => '2025-11-10', 'etapa' => 'pre_test', 'ventas_unidades_dia' => 26,  'skus_quiebre_dia' => 2, 'total_skus' => 12, 'kpi_mape' => 30.39, 'kpi_fill_rate' => 83.33,  'kpi_stockout_rate' => 16.67, 'kpi_sobrestock' => 0.00, 'estado_quiebre_cod' => 1],
            ['dia_num' => 17, 'fecha' => '2025-11-11', 'etapa' => 'pre_test', 'ventas_unidades_dia' => 44,  'skus_quiebre_dia' => 1, 'total_skus' => 12, 'kpi_mape' => 27.70, 'kpi_fill_rate' => 91.67,  'kpi_stockout_rate' => 8.33,  'kpi_sobrestock' => 0.00, 'estado_quiebre_cod' => 1],
            ['dia_num' => 18, 'fecha' => '2025-11-12', 'etapa' => 'pre_test', 'ventas_unidades_dia' => 50,  'skus_quiebre_dia' => 0, 'total_skus' => 12, 'kpi_mape' => 25.61, 'kpi_fill_rate' => 100.00, 'kpi_stockout_rate' => 0.00,  'kpi_sobrestock' => 0.00, 'estado_quiebre_cod' => 0],
            ['dia_num' => 19, 'fecha' => '2025-11-13', 'etapa' => 'pre_test', 'ventas_unidades_dia' => 72,  'skus_quiebre_dia' => 0, 'total_skus' => 12, 'kpi_mape' => 28.33, 'kpi_fill_rate' => 100.00, 'kpi_stockout_rate' => 0.00,  'kpi_sobrestock' => 0.00, 'estado_quiebre_cod' => 0],
            ['dia_num' => 20, 'fecha' => '2025-11-14', 'etapa' => 'pre_test', 'ventas_unidades_dia' => 182, 'skus_quiebre_dia' => 0, 'total_skus' => 12, 'kpi_mape' => 25.32, 'kpi_fill_rate' => 100.00, 'kpi_stockout_rate' => 0.00,  'kpi_sobrestock' => 0.00, 'estado_quiebre_cod' => 0],
            ['dia_num' => 21, 'fecha' => '2025-11-15', 'etapa' => 'pre_test', 'ventas_unidades_dia' => 225, 'skus_quiebre_dia' => 0, 'total_skus' => 12, 'kpi_mape' => 32.48, 'kpi_fill_rate' => 100.00, 'kpi_stockout_rate' => 0.00,  'kpi_sobrestock' => 0.00, 'estado_quiebre_cod' => 0],
            ['dia_num' => 22, 'fecha' => '2025-11-16', 'etapa' => 'pre_test', 'ventas_unidades_dia' => 87,  'skus_quiebre_dia' => 0, 'total_skus' => 12, 'kpi_mape' => 22.85, 'kpi_fill_rate' => 100.00, 'kpi_stockout_rate' => 0.00,  'kpi_sobrestock' => 0.00, 'estado_quiebre_cod' => 0],
            ['dia_num' => 23, 'fecha' => '2025-11-17', 'etapa' => 'pre_test', 'ventas_unidades_dia' => 38,  'skus_quiebre_dia' => 2, 'total_skus' => 12, 'kpi_mape' => 24.14, 'kpi_fill_rate' => 83.33,  'kpi_stockout_rate' => 16.67, 'kpi_sobrestock' => 0.00, 'estado_quiebre_cod' => 1],
            ['dia_num' => 24, 'fecha' => '2025-11-18', 'etapa' => 'pre_test', 'ventas_unidades_dia' => 45,  'skus_quiebre_dia' => 1, 'total_skus' => 12, 'kpi_mape' => 29.25, 'kpi_fill_rate' => 91.67,  'kpi_stockout_rate' => 8.33,  'kpi_sobrestock' => 0.00, 'estado_quiebre_cod' => 1],
            ['dia_num' => 25, 'fecha' => '2025-11-19', 'etapa' => 'pre_test', 'ventas_unidades_dia' => 49,  'skus_quiebre_dia' => 1, 'total_skus' => 12, 'kpi_mape' => 26.50, 'kpi_fill_rate' => 91.67,  'kpi_stockout_rate' => 8.33,  'kpi_sobrestock' => 0.00, 'estado_quiebre_cod' => 1],
            ['dia_num' => 26, 'fecha' => '2025-11-20', 'etapa' => 'pre_test', 'ventas_unidades_dia' => 68,  'skus_quiebre_dia' => 0, 'total_skus' => 12, 'kpi_mape' => 24.40, 'kpi_fill_rate' => 100.00, 'kpi_stockout_rate' => 0.00,  'kpi_sobrestock' => 0.00, 'estado_quiebre_cod' => 0],
            ['dia_num' => 27, 'fecha' => '2025-11-21', 'etapa' => 'pre_test', 'ventas_unidades_dia' => 185, 'skus_quiebre_dia' => 0, 'total_skus' => 12, 'kpi_mape' => 26.88, 'kpi_fill_rate' => 100.00, 'kpi_stockout_rate' => 0.00,  'kpi_sobrestock' => 0.00, 'estado_quiebre_cod' => 0],
            ['dia_num' => 28, 'fecha' => '2025-11-22', 'etapa' => 'pre_test', 'ventas_unidades_dia' => 211, 'skus_quiebre_dia' => 0, 'total_skus' => 12, 'kpi_mape' => 25.98, 'kpi_fill_rate' => 100.00, 'kpi_stockout_rate' => 0.00,  'kpi_sobrestock' => 0.00, 'estado_quiebre_cod' => 0],
            ['dia_num' => 29, 'fecha' => '2025-11-23', 'etapa' => 'pre_test', 'ventas_unidades_dia' => 77,  'skus_quiebre_dia' => 0, 'total_skus' => 12, 'kpi_mape' => 30.16, 'kpi_fill_rate' => 100.00, 'kpi_stockout_rate' => 0.00,  'kpi_sobrestock' => 0.00, 'estado_quiebre_cod' => 0],
            ['dia_num' => 30, 'fecha' => '2025-11-24', 'etapa' => 'pre_test', 'ventas_unidades_dia' => 32,  'skus_quiebre_dia' => 1, 'total_skus' => 12, 'kpi_mape' => 22.00, 'kpi_fill_rate' => 91.67,  'kpi_stockout_rate' => 8.33,  'kpi_sobrestock' => 0.00, 'estado_quiebre_cod' => 1],
        ];

        foreach ($datosPreTest as $dato) {
            EvaluacionKpi::updateOrCreate(
                ['fecha' => $dato['fecha'], 'etapa' => 'pre_test'],
                $dato
            );
        }

        $this->command->info('PreTestSeeder ejecutado correctamente: 30 días (2025-10-26 al 2025-11-24) cargados.');
    }
}