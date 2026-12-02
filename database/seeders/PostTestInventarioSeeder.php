<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class PostTestInventarioSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $path = database_path('seeders/data/post_test_data.json');

        if (!File::exists($path)) {
            $this->command->error("No se encontró el archivo JSON en: {$path}");
            return;
        }

        $data = json_decode(File::get($path), true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->command->error('Error al decodificar el archivo JSON: ' . json_last_error_msg());
            return;
        }

        // Corte dinámico hasta el momento actual para exposiciones/demos en vivo (sin alterar el JSON)
        $limiteCorte = now()->format('Y-m-d H:i:s');

        DB::transaction(function () use ($data, $limiteCorte) {
            // 1. Limpieza idempotente de registros operativos Post-Test previos
            // NOTA: La tabla `evaluacion_kpis` NO se toca para preservar los resultados oficiales N=30 de la tesis.
            DB::table('detalle_venta')->where('venta_id', '>=', 10000)->delete();
            DB::table('ventas')->where('id', '>=', 10000)->delete();

            DB::table('detalle_compras')->where('compra_id', '>=', 5000)->delete();
            DB::table('compras')->where('id', '>=', 5000)->delete();

            if (Schema::hasTable('movimientos_stock')) {
                DB::table('movimientos_stock')
                    ->where('created_at', '>=', '2026-10-25 00:00:00')
                    ->delete();
            }

            // 2. Preparar e insertar Compras y Detalle de Compras Post-Test (hasta $limiteCorte)
            $comprasMap = [];
            $detalleComprasRows = [];
            $eventosStock = [];

            foreach ($data['compras'] ?? [] as $c) {
                $fechaPedido = $c['fecha_pedido'] ?? $c['fecha_compra'];

                // Ignorar compras futuras respecto a la fecha y hora actual
                if ($fechaPedido > $limiteCorte) {
                    continue;
                }

                $compraId     = $c['compra_id'] ?? $c['id'];
                $userId       = $c['user_id'] ?? 1;
                $comprobante  = $c['numero_comprobante'] ?? $c['numero_factura'] ?? "COMP-{$compraId}";
                $estado       = $c['status'] ?? $c['estado'] ?? 'pendiente';
                $fechaEntrega = $c['fecha_entrega'] ?? $c['fecha_recepcion'] ?? $c['fecha_entrega_estimada'] ?? null;

                // Si la compra ya se pidió pero su entrega está programada a futuro, mantenerla pendiente
                if ($fechaEntrega !== null && $fechaEntrega > $limiteCorte) {
                    $estado       = 'pendiente';
                    $fechaEntrega = null;
                }

                $updatedAt = $fechaEntrega ?? $fechaPedido;

                if (!isset($comprasMap[$compraId])) {
                    $comprasMap[$compraId] = [
                        'id'                 => $compraId,
                        'proveedor_id'       => $c['proveedor_id'] ?? 1,
                        'user_id'            => $userId,
                        'metodo_pago_id'     => $c['metodo_pago_id'] ?? 1,
                        'numero_comprobante' => $comprobante,
                        'subtotal'           => 0,
                        'igv'                => 0,
                        'isc'                => 0,
                        'total'              => 0,
                        'estado'             => $estado,
                        'fecha_pedido'       => $fechaPedido,
                        'fecha_entrega'      => $fechaEntrega,
                        'observaciones'      => $c['observaciones'] ?? null,
                        'created_at'         => $fechaPedido,
                        'updated_at'         => $updatedAt,
                    ];
                }

                if (!empty($c['detalles'])) {
                    $comprasMap[$compraId]['subtotal'] = $c['subtotal'];
                    $comprasMap[$compraId]['igv']      = $c['igv'];
                    $comprasMap[$compraId]['isc']      = $c['isc'] ?? 0.00;
                    $comprasMap[$compraId]['total']    = $c['total'];

                    foreach ($c['detalles'] as $dc) {
                        $detalleComprasRows[] = [
                            'id'                     => $dc['id'],
                            'compra_id'              => $compraId,
                            'producto_id'            => $dc['producto_id'],
                            'cantidad'               => $dc['cantidad'],
                            'precio_unitario_compra' => $dc['precio_unitario_compra'] ?? $dc['precio_unitario'],
                            'igv'                    => $dc['igv'] ?? 0,
                            'isc'                    => $dc['isc'] ?? 0.00,
                            'subtotal'               => $dc['subtotal'],
                            'total'                  => $dc['total'],
                            'created_at'             => $fechaPedido,
                            'updated_at'             => $updatedAt,
                        ];

                        if ($estado === 'recibida') {
                            $eventosStock[] = [
                                'fecha'           => $fechaEntrega ?? $fechaPedido,
                                'orden_tipo'      => 1,
                                'producto_id'     => $dc['producto_id'],
                                'user_id'         => $userId,
                                'tipo_movimiento' => 'entrada',
                                'cantidad'        => (int) $dc['cantidad'],
                                'motivo'          => 'compra',
                                'referencia'      => $comprobante,
                            ];
                        }
                    }
                } else {
                    $comprasMap[$compraId]['subtotal'] = round($comprasMap[$compraId]['subtotal'] + $c['subtotal'], 2);
                    $comprasMap[$compraId]['igv']      = round($comprasMap[$compraId]['igv'] + $c['igv'], 2);
                    $comprasMap[$compraId]['isc']      = round($comprasMap[$compraId]['isc'] + ($c['isc'] ?? 0), 2);
                    $comprasMap[$compraId]['total']    = round($comprasMap[$compraId]['total'] + $c['total'], 2);

                    $detalleComprasRows[] = [
                        'id'                     => $c['detalle_id'],
                        'compra_id'              => $compraId,
                        'producto_id'            => $c['pid'],
                        'cantidad'               => $c['qty'],
                        'precio_unitario_compra' => $c['precio_u'],
                        'igv'                    => $c['igv'] ?? 0,
                        'isc'                    => $c['isc'] ?? 0.00,
                        'subtotal'               => $c['subtotal'],
                        'total'                  => $c['total'],
                        'created_at'             => $fechaPedido,
                        'updated_at'             => $updatedAt,
                    ];

                    if ($estado === 'recibida') {
                        $eventosStock[] = [
                            'fecha'           => $fechaEntrega ?? $fechaPedido,
                            'orden_tipo'      => 1,
                            'producto_id'     => $c['pid'],
                            'user_id'         => $userId,
                            'tipo_movimiento' => 'entrada',
                            'cantidad'        => (int) $c['qty'],
                            'motivo'          => 'compra',
                            'referencia'      => $comprobante,
                        ];
                    }
                }
            }

            foreach (array_chunk(array_values($comprasMap), 500) as $chunk) {
                DB::table('compras')->insert($chunk);
            }
            foreach (array_chunk($detalleComprasRows, 500) as $chunk) {
                DB::table('detalle_compras')->insert($chunk);
            }

            // 3. Regla estricta SUNAT: identificar clientes con RUC válido (11 dígitos)
            $clientesConRuc = DB::table('clientes')
                ->where(function ($q) {
                    $q->where('tipo_documento', 'RUC')
                      ->orWhere('tipo_persona', 'juridica');
                })
                ->whereRaw('LENGTH(numero_documento) = 11')
                ->pluck('id')
                ->flip()
                ->toArray();

            // 3.1. Sanear historial Pre-Test para que ninguna factura quede sin RUC
            DB::table('ventas')
                ->where('tipo_comprobante', 'factura')
                ->where(function ($q) use ($clientesConRuc) {
                    $q->whereNull('cliente_id')
                      ->orWhereNotIn('cliente_id', array_keys($clientesConRuc));
                })
                ->update([
                    'tipo_comprobante'   => 'boleta',
                    'numero_comprobante' => DB::raw("REPLACE(numero_comprobante, 'F001-', 'B001-')"),
                ]);

            // 4. Preparar e insertar Ventas y Detalle de Venta Post-Test (hasta $limiteCorte)
            $ventasRows = [];
            $detalleVentaRows = [];

            foreach ($data['ventas'] ?? [] as $v) {
                $fechaVenta = $v['fecha_venta'];

                // Ignorar ventas futuras respecto a la fecha y hora actual
                if ($fechaVenta > $limiteCorte) {
                    continue;
                }

                $tieneRuc = !empty($v['cliente_id']) && isset($clientesConRuc[$v['cliente_id']]);

                if ($v['tipo_comprobante'] === 'factura' && !$tieneRuc) {
                    $tipoComprobante   = 'boleta';
                    $numeroComprobante = str_replace('F001-', 'B001-', $v['numero_comprobante']);
                } else {
                    $tipoComprobante   = $v['tipo_comprobante'];
                    $numeroComprobante = $v['numero_comprobante'];
                }

                $estadoVenta = $v['estado'] ?? 'completada';

                $ventasRows[] = [
                    'id'                 => $v['id'],
                    'cliente_id'         => $v['cliente_id'],
                    'user_id'            => $v['user_id'],
                    'metodo_pago_id'     => $v['metodo_pago_id'],
                    'numero_comprobante' => $numeroComprobante,
                    'tipo_comprobante'   => $tipoComprobante,
                    'subtotal'           => $v['subtotal'],
                    'igv'                => $v['igv'],
                    'descuento'          => $v['descuento'] ?? 0.00,
                    'total'              => $v['total'],
                    'monto_recibido'     => $v['monto_recibido'],
                    'vuelto'             => $v['vuelto'] ?? 0.00,
                    'estado'             => $estadoVenta,
                    'fecha_venta'        => $fechaVenta,
                    'created_at'         => $fechaVenta,
                    'updated_at'         => $fechaVenta,
                ];

                foreach ($v['detalles'] ?? [] as $dv) {
                    $prodId   = (int) $dv['producto_id'];
                    $cantidad = (int) $dv['cantidad'];

                    $detalleVentaRows[] = [
                        'id'              => $dv['id'],
                        'venta_id'        => $v['id'],
                        'producto_id'     => $prodId,
                        'cantidad'        => $cantidad,
                        'precio_unitario' => $dv['precio_unitario'],
                        'igv'             => $dv['igv'] ?? 0,
                        'descuento'       => $dv['descuento'] ?? 0,
                        'subtotal'        => $dv['subtotal'],
                        'total'           => $dv['total'],
                        'created_at'      => $fechaVenta,
                        'updated_at'      => $fechaVenta,
                    ];

                    if ($estadoVenta !== 'anulada') {
                        $eventosStock[] = [
                            'fecha'           => $fechaVenta,
                            'orden_tipo'      => 2,
                            'producto_id'     => $prodId,
                            'user_id'         => $v['user_id'],
                            'tipo_movimiento' => 'salida',
                            'cantidad'        => $cantidad,
                            'motivo'          => 'venta',
                            'referencia'      => $numeroComprobante,
                        ];
                    }
                }
            }

            foreach (array_chunk($ventasRows, 500) as $chunk) {
                DB::table('ventas')->insert($chunk);
            }
            foreach (array_chunk($detalleVentaRows, 500) as $chunk) {
                DB::table('detalle_venta')->insert($chunk);
            }

            // 5. Reconstruir cronológicamente movimientos_stock (sin negativos) y sincronizar productos
            $stockBasePorProducto   = DB::table('productos')->pluck('stock', 'id')->toArray();
            $stockActualPorProducto = $stockBasePorProducto;

            if (Schema::hasTable('movimientos_stock') && !empty($eventosStock)) {
                usort($eventosStock, function ($a, $b) {
                    if ($a['fecha'] === $b['fecha']) {
                        return $a['orden_tipo'] <=> $b['orden_tipo'];
                    }
                    return strcmp($a['fecha'], $b['fecha']);
                });

                $ultimosMovimientosPreTest = DB::table('movimientos_stock')
                    ->select('producto_id', 'stock_nuevo')
                    ->whereIn('id', function ($q) {
                        $q->select(DB::raw('MAX(id)'))
                          ->from('movimientos_stock')
                          ->where('created_at', '<', '2026-10-25 00:00:00')
                          ->groupBy('producto_id');
                    })
                    ->pluck('stock_nuevo', 'producto_id')
                    ->toArray();

                foreach ($ultimosMovimientosPreTest as $prodId => $stockCierrePreTest) {
                    $stockBasePorProducto[$prodId] = (int) $stockCierrePreTest;
                }

                // 5.1. Simulación previa: detectar únicamente productos que caerían por debajo de 0
                $stockSimulado = $stockBasePorProducto;
                $minimoStockAlcanzado = $stockBasePorProducto;

                foreach ($eventosStock as $ev) {
                    $prodId = $ev['producto_id'];
                    $stockSimulado[$prodId] = ($stockSimulado[$prodId] ?? 0)
                        + ($ev['tipo_movimiento'] === 'entrada' ? $ev['cantidad'] : -$ev['cantidad']);

                    if (!isset($minimoStockAlcanzado[$prodId]) || $stockSimulado[$prodId] < $minimoStockAlcanzado[$prodId]) {
                        $minimoStockAlcanzado[$prodId] = $stockSimulado[$prodId];
                    }
                }

                // 5.2. Generar ajuste inicial solo para los productos cuyo mínimo fue < 0
                $stockActualPorProducto = $stockBasePorProducto;
                $movimientosRows = [];

                foreach ($minimoStockAlcanzado as $prodId => $minimo) {
                    if ($minimo < 0) {
                        $unidadesFaltantes = abs($minimo);
                        $stockAnterior     = $stockActualPorProducto[$prodId] ?? 0;
                        $stockNuevo        = $stockAnterior + $unidadesFaltantes;

                        $stockActualPorProducto[$prodId] = $stockNuevo;

                        $movimientosRows[] = [
                            'producto_id'     => $prodId,
                            'user_id'         => 1,
                            'tipo_movimiento' => 'ajuste',
                            'cantidad'        => $unidadesFaltantes,
                            'stock_anterior'  => $stockAnterior,
                            'stock_nuevo'     => $stockNuevo,
                            'motivo'          => 'Ajuste',
                            'referencia'      => 'AJUSTE',
                            'created_at'      => '2026-10-25 00:00:00',
                            'updated_at'      => '2026-10-25 00:00:00',
                        ];
                    }
                }

                // 5.3. Registrar cronológicamente todas las entradas y salidas reales
                foreach ($eventosStock as $ev) {
                    $prodId        = $ev['producto_id'];
                    $stockAnterior = $stockActualPorProducto[$prodId] ?? 0;

                    if ($ev['tipo_movimiento'] === 'entrada') {
                        $stockNuevo = $stockAnterior + $ev['cantidad'];
                    } else {
                        $stockNuevo = $stockAnterior - $ev['cantidad'];
                    }

                    $stockActualPorProducto[$prodId] = $stockNuevo;

                    $movimientosRows[] = [
                        'producto_id'     => $prodId,
                        'user_id'         => $ev['user_id'],
                        'tipo_movimiento' => $ev['tipo_movimiento'],
                        'cantidad'        => $ev['cantidad'],
                        'stock_anterior'  => $stockAnterior,
                        'stock_nuevo'     => $stockNuevo,
                        'motivo'          => $ev['motivo'],
                        'referencia'      => $ev['referencia'],
                        'created_at'      => $ev['fecha'],
                        'updated_at'      => $ev['fecha'],
                    ];
                }

                foreach (array_chunk($movimientosRows, 500) as $chunk) {
                    DB::table('movimientos_stock')->insert($chunk);
                }

                // 5.4. Sincronizar el stock actual de la tabla productos
                foreach ($stockActualPorProducto as $prodId => $stockFinal) {
                    DB::table('productos')
                        ->where('id', $prodId)
                        ->update(['stock' => $stockFinal]);
                }
            }
        });

        $this->command->info("PostTestInventarioSeeder ejecutado hasta {$limiteCorte} (evaluacion_kpis blindada).");
    }
}