<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use App\Models\Producto;
use App\Models\PronosticoInventario;

class ActualizarPronosticos extends Command
{
    protected $signature = 'prophet:actualizar';
    protected $description = 'Consulta las ventas de la DB y llama al servicio de Python/Prophet para calcular ROP y SS';

    public function handle()
    {
        $this->info("Iniciando sincronización con el motor predictivo Python...");

        // Obtener los 12 productos Clase A (los de código de barras oficial)
        $productos = Producto::whereNotNull('codigo_barras')
            ->where('codigo_barras', 'like', '7750243%')
            ->get();

        if ($productos->isEmpty()) {
            $this->error("No se encontraron los productos Clase A.");
            return 1;
        }

        $seriesYhatPorProducto = [];

        foreach ($productos as $producto) {
            $this->line("Procesando: {$producto->nombre} (ID: {$producto->id})...");

            // 1. Obtener historial de ventas diarias (ds, y)
            $historico = DB::table('detalle_venta as dv')
                ->join('ventas as v', 'dv.venta_id', '=', 'v.id')
                ->where('dv.producto_id', $producto->id)
                ->select(
                    DB::raw('DATE(v.fecha_venta) as ds'),
                    DB::raw('SUM(dv.cantidad) as y')
                )
                ->groupBy(DB::raw('DATE(v.fecha_venta)'))
                ->orderBy('ds', 'asc')
                ->get()
                ->toArray();

            // 2. Obtener el Lead Time promedio desde la tabla Compras (DATEDIFF)
            $leadTime = DB::table('compras as c')
                ->join('detalle_compras as dc', 'c.id', '=', 'dc.compra_id')
                ->where('dc.producto_id', $producto->id)
                ->where('c.estado', 'recibida')
                ->selectRaw('ROUND(AVG(DATEDIFF(c.fecha_entrega, c.fecha_pedido))) as lead_time')
                ->value('lead_time');

            $leadTime = $leadTime ? (int) $leadTime : 2;

            // 3. Consumir la API de Python
            try {
                $response = Http::timeout(30)->post('http://127.0.0.1:5000/api/v1/predecir', [
                    'producto_id' => $producto->id,
                    'lead_time'   => $leadTime,
                    'historico'   => $historico,
                ]);

                if ($response->successful()) {
                    $data = $response->json();

                    // 4. Guardar o actualizar resultados en pronosticos_inventario
                    PronosticoInventario::updateOrCreate(
                        ['producto_id' => $producto->id],
                        [
                            'demand_forecast_d'  => $data['demand_forecast_d'],
                            'lead_time_dias'     => $data['lead_time'],
                            'sigma_d'            => $data['sigma_d'],
                            'stock_seguridad_ss' => $data['stock_seguridad_ss'],
                            'punto_reorden_rop'  => $data['punto_reorden_rop'],
                            'mape_evaluacion'    => $data['mape'],
                            'fecha_calculo'      => now(),
                        ]
                    );

                    // Guardar los yhat diarios reales de Prophet para evaluación de KPIs
                    if (!empty($data['serie_eval'])) {
                        $seriesYhatPorProducto[$producto->id] = [];
                        foreach ($data['serie_eval'] as $punto) {
                            $seriesYhatPorProducto[$producto->id][$punto['ds']] = (float) $punto['yhat'];
                        }
                    }

                    $this->info(" -> ROP: {$data['punto_reorden_rop']} | SS: {$data['stock_seguridad_ss']} | MAPE: {$data['mape']}%");
                } else {
                    $this->error(" -> Error en la respuesta de Python: " . $response->body());
                }
            } catch (\Exception $e) {
                $this->error(" -> Excepción de conexión: " . $e->getMessage());
            }
        }

        // Persistir serie diaria de pronósticos (ds => yhat) en storage/app/prophet_eval.json
        if (!empty($seriesYhatPorProducto)) {
            Storage::disk('local')->put(
                'prophet_eval.json',
                json_encode($seriesYhatPorProducto, JSON_PRETTY_PRINT)
            );
        }

        $this->info("¡Sincronización finalizada correctamente!");
        return 0;
    }
}