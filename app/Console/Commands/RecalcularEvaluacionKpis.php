<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class RecalcularEvaluacionKpis extends Command
{
    protected $signature = 'kpis:recalcular';
    protected $description = 'Actualiza el sobrestock real del pre_test y recalcula los 30 días oficiales del post_test desde prophet_eval.json y movimientos reales';

    public function handle()
    {
        $this->info('Recalculando evaluacion_kpis (Pre-Test y Post-Test)...');

        // 1. Obtener los 12 SKUs Clase A
        $productos = DB::table('productos')
            ->whereNotNull('codigo_barras')
            ->where('codigo_barras', 'like', '7750243%')
            ->orderBy('id')
            ->get()
            ->keyBy('id');

        $skusClaseA = $productos->keys()->toArray();
        $totalSkus  = count($skusClaseA);

        if ($totalSkus === 0) {
            $this->error('No se encontraron los 12 productos Clase A.');
            return 1;
        }

        // 2. Cargar parámetros y series yhat reales generadas por la API de Prophet
        $pronosticos = DB::table('pronosticos_inventario')
            ->whereIn('producto_id', $skusClaseA)
            ->get()
            ->keyBy('producto_id');

        $seriesYhat = [];
        if (Storage::disk('local')->exists('prophet_eval.json')) {
            $seriesYhat = json_decode(Storage::disk('local')->get('prophet_eval.json'), true) ?? [];
        }

        if (empty($seriesYhat)) {
            $this->warn('Aviso: storage/app/prophet_eval.json está vacío. Ejecuta primero el recálculo con Prophet en el sistema.');
        }

        // 3. Calcular Sobrestock del Pre-Test (2025-10-26 al 2025-11-24)
        $sobrestockPreTest = $this->calcularSobrestockVentana(
            fechaInicio: '2025-10-26',
            fechaFin: '2025-11-24',
            skusClaseA: $skusClaseA,
            productos: $productos,
            pronosticos: $pronosticos
        );

        // 4. Ventana oficial fija de 30 días del Post-Test (2026-10-25 al 2026-11-23)
        //    Blindada a 30 días aunque luego se agreguen movimientos operativos de diciembre
        $rangoPostTest = $this->detectarVentanaPostTest($skusClaseA, '2026-10-25');
        $this->line(" -> Ventana Pre-Test           : 2025-10-26 al 2025-11-24 (30 días)");
        $this->line(" -> Ventana Post-Test oficial  : {$rangoPostTest['inicio']} al {$rangoPostTest['fin']} (30 días)");

        $filasPostTest = $this->procesarEtapa(
            etapa: 'post_test',
            fechaInicio: $rangoPostTest['inicio'],
            fechaFin: $rangoPostTest['fin'],
            skusClaseA: $skusClaseA,
            productos: $productos,
            pronosticos: $pronosticos,
            seriesYhat: $seriesYhat
        );

        // 5. Actualizar en transacción
        DB::transaction(function () use ($sobrestockPreTest, $filasPostTest) {
            foreach ($sobrestockPreTest as $fecha => $valorSobrestock) {
                DB::table('evaluacion_kpis')
                    ->where('etapa', 'pre_test')
                    ->where('fecha', $fecha)
                    ->update([
                        'kpi_sobrestock' => $valorSobrestock,
                        'updated_at'     => now(),
                    ]);
            }

            DB::table('evaluacion_kpis')->where('etapa', 'post_test')->delete();
            DB::table('evaluacion_kpis')->insert($filasPostTest);
        });

        $filasPreTestFinal = DB::table('evaluacion_kpis')
            ->where('etapa', 'pre_test')
            ->orderBy('dia_num')
            ->get()
            ->map(fn ($item) => (array) $item)
            ->toArray();

        $this->info('✓ Tabla evaluacion_kpis actualizada correctamente.');
        $this->table(
            ['Etapa', 'Días', 'Ventas Prom/Día', 'Quiebres Prom/Día', 'MAPE Prom (%)', 'Fill Rate Prom (%)', 'Sobrestock Prom (%)'],
            [
                $this->resumenEtapa('pre_test', $filasPreTestFinal),
                $this->resumenEtapa('post_test', $filasPostTest),
            ]
        );

        return 0;
    }

    private function calcularSobrestockVentana(
        string $fechaInicio,
        string $fechaFin,
        array $skusClaseA,
        $productos,
        $pronosticos
    ): array {
        $inicioDt = "{$fechaInicio} 00:00:00";
        $finDt    = "{$fechaFin} 23:59:59";

        $stockNormativoPorSku = $this->obtenerStockNormativo($skusClaseA, $productos, $pronosticos);

        $stockCorriente = [];
        foreach ($skusClaseA as $skuId) {
            $ultimoPrevio = DB::table('movimientos_stock')
                ->where('producto_id', $skuId)
                ->where('created_at', '<', $inicioDt)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->value('stock_nuevo');

            $stockCorriente[$skuId] = $ultimoPrevio !== null
                ? (int) $ultimoPrevio
                : (int) ($productos[$skuId]->stock ?? 25);
        }

        $movsVentana = DB::table('movimientos_stock')
            ->whereBetween('created_at', [$inicioDt, $finDt])
            ->whereIn('producto_id', $skusClaseA)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $stockCierreDiaSku = [];
        foreach ($movsVentana as $m) {
            $dia = substr($m->created_at, 0, 10);
            $stockCierreDiaSku[$dia][(int) $m->producto_id] = (int) $m->stock_nuevo;
        }

        $resultado = [];
        foreach (CarbonPeriod::create($fechaInicio, $fechaFin) as $fechaObj) {
            $diaStr = $fechaObj->toDateString();

            foreach ($skusClaseA as $skuId) {
                if (isset($stockCierreDiaSku[$diaStr][$skuId])) {
                    $stockCorriente[$skuId] = $stockCierreDiaSku[$diaStr][$skuId];
                }
            }

            $unidadesExcedentes = 0;
            $inventarioTotalDia = 0;

            foreach ($skusClaseA as $skuId) {
                $stockFinal = max(0, (int) ($stockCorriente[$skuId] ?? 0));
                $stockNorm  = $stockNormativoPorSku[$skuId];

                $inventarioTotalDia += $stockFinal;
                if ($stockFinal > $stockNorm) {
                    $unidadesExcedentes += ($stockFinal - $stockNorm);
                }
            }

            $kpiSobrestock = $inventarioTotalDia > 0
                ? round(($unidadesExcedentes / $inventarioTotalDia) * 100, 2)
                : 0.00;

            $resultado[$diaStr] = min(999.99, $kpiSobrestock);
        }

        return $resultado;
    }

    /**
     * Techo normativo homogéneo basado en la política de inventario del sistema:
     * ROP + 7 días de demanda pronosticada (ciclo semanal de abastecimiento).
     */
    private function obtenerStockNormativo(array $skusClaseA, $productos, $pronosticos): array
    {
        $stockNormativoPorSku = [];
        foreach ($skusClaseA as $skuId) {
            $prod = $productos[$skuId];
            $pron = $pronosticos[$skuId] ?? null;

            if ($pron && $pron->punto_reorden_rop > 0) {
                $stockNormativoPorSku[$skuId] = max(20, (int) ceil($pron->punto_reorden_rop + ($pron->demand_forecast_d * 7)));
            } elseif (!empty($prod->stock_maximo) && (int) $prod->stock_maximo > 0) {
                $stockNormativoPorSku[$skuId] = (int) $prod->stock_maximo;
            } else {
                $stockNormativoPorSku[$skuId] = max(25, (int) (($prod->stock_minimo ?? 10) * 4));
            }
        }
        return $stockNormativoPorSku;
    }

    private function detectarVentanaPostTest(array $skusClaseA, string $fallbackInicio): array
    {
        $minFecha = DB::table('detalle_venta as dv')
            ->join('ventas as v', 'dv.venta_id', '=', 'v.id')
            ->where('v.fecha_venta', '>=', '2026-10-01 00:00:00')
            ->where('v.estado', '!=', 'anulada')
            ->whereIn('dv.producto_id', $skusClaseA)
            ->min(DB::raw('DATE(v.fecha_venta)'));

        $inicio = $minFecha ?: $fallbackInicio;
        $fin    = Carbon::parse($inicio)->addDays(29)->toDateString();

        return ['inicio' => $inicio, 'fin' => $fin];
    }

    private function procesarEtapa(
        string $etapa,
        string $fechaInicio,
        string $fechaFin,
        array $skusClaseA,
        $productos,
        $pronosticos,
        array $seriesYhat
    ): array {
        $totalSkus = count($skusClaseA);
        $inicioDt  = "{$fechaInicio} 00:00:00";
        $finDt     = "{$fechaFin} 23:59:59";

        $ventasRaw = DB::table('detalle_venta as dv')
            ->join('ventas as v', 'dv.venta_id', '=', 'v.id')
            ->whereBetween('v.fecha_venta', [$inicioDt, $finDt])
            ->where('v.estado', '!=', 'anulada')
            ->whereIn('dv.producto_id', $skusClaseA)
            ->select(
                DB::raw('DATE(v.fecha_venta) as dia'),
                'dv.producto_id',
                DB::raw('SUM(dv.cantidad) as total_qty')
            )
            ->groupBy('dia', 'dv.producto_id')
            ->get();

        $ventasPorDiaSku = [];
        foreach ($ventasRaw as $r) {
            $ventasPorDiaSku[$r->dia][(int) $r->producto_id] = (int) $r->total_qty;
        }

        $stockCorriente = [];
        foreach ($skusClaseA as $skuId) {
            $ultimoPrevio = DB::table('movimientos_stock')
                ->where('producto_id', $skuId)
                ->where('created_at', '<', $inicioDt)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->value('stock_nuevo');

            $stockCorriente[$skuId] = $ultimoPrevio !== null
                ? (int) $ultimoPrevio
                : (int) ($productos[$skuId]->stock ?? 25);
        }

        $movsVentana = DB::table('movimientos_stock')
            ->whereBetween('created_at', [$inicioDt, $finDt])
            ->whereIn('producto_id', $skusClaseA)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $stockCierreDiaSku = [];
        foreach ($movsVentana as $m) {
            $dia = substr($m->created_at, 0, 10);
            $stockCierreDiaSku[$dia][(int) $m->producto_id] = (int) $m->stock_nuevo;
        }

        $stockNormativoPorSku = $this->obtenerStockNormativo($skusClaseA, $productos, $pronosticos);

        $rows   = [];
        $diaNum = 1;
        $now    = now();

        foreach (CarbonPeriod::create($fechaInicio, $fechaFin) as $fechaObj) {
            $diaStr = $fechaObj->toDateString();

            foreach ($skusClaseA as $skuId) {
                if (isset($stockCierreDiaSku[$diaStr][$skuId])) {
                    $stockCorriente[$skuId] = $stockCierreDiaSku[$diaStr][$skuId];
                }
            }

            $ventasUnidadesDia  = 0;
            $skusQuiebreDia     = 0;
            $unidadesExcedentes = 0;
            $inventarioTotalDia = 0;
            $sumaErroresAbsPct  = 0.0;
            $nEvaluadosMape     = 0;

            foreach ($skusClaseA as $skuId) {
                $ventaReal  = (int) ($ventasPorDiaSku[$diaStr][$skuId] ?? 0);
                $stockFinal = max(0, (int) ($stockCorriente[$skuId] ?? 0));
                $stockNorm  = $stockNormativoPorSku[$skuId];
                $pron       = $pronosticos[$skuId] ?? null;

                $ventasUnidadesDia += $ventaReal;

                if ($stockFinal === 0) {
                    $skusQuiebreDia++;
                }

                $inventarioTotalDia += $stockFinal;
                if ($stockFinal > $stockNorm) {
                    $unidadesExcedentes += ($stockFinal - $stockNorm);
                }

                if ($ventaReal > 0) {
                    if (isset($seriesYhat[$skuId][$diaStr])) {
                        $yHat = max(0.1, (float) $seriesYhat[$skuId][$diaStr]);
                    } elseif ($pron) {
                        $yHat = max(0.1, (float) $pron->demand_forecast_d);
                    } else {
                        $yHat = (float) $ventaReal;
                    }

                    $sumaErroresAbsPct += abs(($ventaReal - $yHat) / $ventaReal);
                    $nEvaluadosMape++;
                }
            }

            $kpiMape = $nEvaluadosMape > 0
                ? round(($sumaErroresAbsPct / $nEvaluadosMape) * 100, 2)
                : 0.00;

            $kpiStockoutRate = round(($skusQuiebreDia / $totalSkus) * 100, 2);
            $kpiFillRate     = round(100.00 - $kpiStockoutRate, 2);
            $kpiSobrestock   = $inventarioTotalDia > 0
                ? round(($unidadesExcedentes / $inventarioTotalDia) * 100, 2)
                : 0.00;

            $rows[] = [
                'dia_num'             => $diaNum,
                'fecha'               => $diaStr,
                'etapa'               => $etapa,
                'ventas_unidades_dia' => $ventasUnidadesDia,
                'skus_quiebre_dia'    => $skusQuiebreDia,
                'total_skus'          => $totalSkus,
                'kpi_mape'            => min(999.99, $kpiMape),
                'kpi_fill_rate'       => $kpiFillRate,
                'kpi_stockout_rate'   => $kpiStockoutRate,
                'kpi_sobrestock'      => min(999.99, $kpiSobrestock),
                'estado_quiebre_cod'  => $skusQuiebreDia > 0 ? 1 : 0,
                'created_at'          => $now,
                'updated_at'          => $now,
            ];

            $diaNum++;
        }

        return $rows;
    }

    private function resumenEtapa(string $etapa, array $filas): array
    {
        $n = count($filas);
        if ($n === 0) {
            return [$etapa, 0, 0, 0, '0%', '0%', '0%'];
        }
        return [
            $etapa,
            $n,
            round(array_sum(array_column($filas, 'ventas_unidades_dia')) / $n, 2),
            round(array_sum(array_column($filas, 'skus_quiebre_dia')) / $n, 2),
            round(array_sum(array_column($filas, 'kpi_mape')) / $n, 2) . '%',
            round(array_sum(array_column($filas, 'kpi_fill_rate')) / $n, 2) . '%',
            round(array_sum(array_column($filas, 'kpi_sobrestock')) / $n, 2) . '%',
        ];
    }
}