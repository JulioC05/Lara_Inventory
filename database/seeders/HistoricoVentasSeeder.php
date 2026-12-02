<?php

namespace Database\Seeders;

use Carbon\Carbon;
use App\Models\User;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\MetodoPago;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HistoricoVentasSeeder extends Seeder
{
    public function run(): void
    {
        $csvPath = base_path('historico_prophet_diario.csv');

        if (!file_exists($csvPath)) {
            $this->command->error("El archivo historico_prophet_diario.csv no se encuentra en la raíz del proyecto.");
            return;
        }

        $this->command->info("Leyendo CSV e iniciando población histórica (2024 - Oct 2026) con Kardex completo...");

        $cajero = User::where('email', 'cajero@cajero.com')->first() ?? User::first();
        $admin = User::where('email', 'admin@admin.com')->first() ?? User::first();

        $clienteVarios = Cliente::where('numero_documento', '00000000')->first() ?? Cliente::first();
        $clientesConDni = Cliente::where('tipo_documento', 'DNI')->where('numero_documento', '!=', '00000000')->get();
        $clientesConRuc = Cliente::where('tipo_documento', 'RUC')->get();

        // Cargar los 5 proveedores mapeados por RUC
        $proveedoresPorRuc = Proveedor::pluck('id', 'ruc')->toArray();
        $proveedorDefaultId = Proveedor::first()->id ?? DB::table('proveedores')->insertGetId([
            'user_id' => $admin->id,
            'ruc' => '20100113610',
            'razon_social' => 'Unión de Cervecerías Peruanas Backus y Johnston S.A.A.',
            'contacto_nombre' => 'Distribución Central',
            'telefono' => '013113000',
            'estado' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $metodosPago = MetodoPago::all();
        $metodoEfectivo = MetodoPago::where('nombre', 'Efectivo')->first() ?? $metodosPago->first();

        // Mapas de productos y asignación inteligente de proveedor por familia
        $productos = Producto::all()->keyBy('id');
        $productosMap = Producto::pluck('id', 'codigo_barras')->toArray();
        $proveedorPorProducto = [];

        foreach ($productos as $pid => $prod) {
            $nombre = mb_strtolower($prod->nombre);
            if (str_contains($nombre, 'tabernero')) {
                $proveedorPorProducto[$pid] = $proveedoresPorRuc['20104523862'] ?? $proveedorDefaultId;
            } elseif (str_contains($nombre, 'queirolo')) {
                $proveedorPorProducto[$pid] = $proveedoresPorRuc['20100097746'] ?? $proveedorDefaultId;
            } elseif (str_contains($nombre, 'whisky') || str_contains($nombre, 'johnnie') || str_contains($nombre, 'ron') || str_contains($nombre, 'cartavio') || str_contains($nombre, 'flor de caña') || str_contains($nombre, 'vodka') || str_contains($nombre, 'tequila')) {
                $proveedorPorProducto[$pid] = $proveedoresPorRuc['20601987452'] ?? $proveedorDefaultId;
            } elseif (str_contains($nombre, 'hielo') || str_contains($nombre, 'coca') || str_contains($nombre, 'inca') || str_contains($nombre, 'guarana') || str_contains($nombre, 'evervess') || str_contains($nombre, 'piqueo')) {
                $proveedorPorProducto[$pid] = $proveedoresPorRuc['20100049008'] ?? $proveedorDefaultId;
            } else {
                // Cervezas (Pilsen, Cristal, Cusqueña, Corona) -> Backus
                $proveedorPorProducto[$pid] = $proveedoresPorRuc['20100113610'] ?? $proveedorDefaultId;
            }
        }

        // Leer CSV completo y agrupar por fecha
        $file = fopen($csvPath, 'r');
        fgetcsv($file);

        $ventasPorDia = [];
        $leadTimesPorProducto = [];
        $sumaVentasProducto = [];
        $diasProducto = [];

        while (($row = fgetcsv($file)) !== false) {
            $codigoBarras = trim($row[1]);
            $fecha = trim($row[3]);
            $cantidad = (int) $row[4];
            $leadTime = (int) $row[5];

            if (isset($productosMap[$codigoBarras])) {
                $pid = $productosMap[$codigoBarras];
                $leadTimesPorProducto[$pid] = $leadTime;
                $sumaVentasProducto[$pid] = ($sumaVentasProducto[$pid] ?? 0) + $cantidad;
                $diasProducto[$pid] = ($diasProducto[$pid] ?? 0) + 1;

                if (!isset($ventasPorDia[$fecha])) {
                    $ventasPorDia[$fecha] = [];
                }
                $ventasPorDia[$fecha][$pid] = $cantidad;
            }
        }
        fclose($file);
        ksort($ventasPorDia);

        // Calcular demanda promedio diaria histórica por producto
        $promedioDiario = [];
        foreach ($sumaVentasProducto as $pid => $totalSum) {
            $promedioDiario[$pid] = $totalSum / max(1, $diasProducto[$pid]);
        }

        // EXTENDER HISTORIAL DESDE 2026-01-01 HASTA 2026-10-15 (Previo al Post-Test)
        // Esto garantiza continuidad en gráficos anuales de compras, ventas y Kardex 2026
        $fechaInicio2026 = Carbon::parse('2026-01-01');
        $fechaFinPrePost = Carbon::parse('2026-10-15');

        for ($dt = $fechaInicio2026->copy(); $dt->lte($fechaFinPrePost); $dt->addDay()) {
            $fStr = $dt->format('Y-m-d');
            if (!isset($ventasPorDia[$fStr])) {
                $ventasPorDia[$fStr] = [];
                // Retroceder 52 semanas exactas (364 días) mantiene lunes con lunes, sábado con sábado
                $fechaEquivalente2025 = $dt->copy()->subDays(364)->format('Y-m-d');
                $demandasBase = $ventasPorDia[$fechaEquivalente2025] ?? [];

                foreach ($promedioDiario as $pid => $avgD) {
                    if (isset($demandasBase[$pid])) {
                        $baseVal = $demandasBase[$pid];
                        $variacion = mt_rand(97, 103) / 100;
                        $ventasPorDia[$fStr][$pid] = max(0, (int) round($baseVal * $variacion));
                    } else {
                        $ventasPorDia[$fStr][$pid] = max(0, (int) round($avgD));
                    }
                }
            }
        }
        ksort($ventasPorDia);

        // IMPORTANTE: Limpiar tablas ANTES de beginTransaction() para evitar el commit implícito de MySQL
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('movimientos_stock')->truncate();
        DB::table('detalle_venta')->truncate();
        DB::table('ventas')->truncate();
        DB::table('detalle_compras')->truncate();
        DB::table('compras')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        DB::beginTransaction();

        try {
            $stockActual = [];
            $pendingOrders = [];
            foreach ($productos as $pid => $prod) {
                $stockActual[$pid] = (int) $prod->stock;
                $pendingOrders[$pid] = [];
            }

            $correlativoBoleta = 1;
            $correlativoFactura = 1;
            $correlativoCompra = 1;

            $movimientosBuffer = [];

            foreach ($ventasPorDia as $fechaStr => $demandasDia) {
                $fechaDt = Carbon::parse($fechaStr);

                // 1. RECEPCIÓN DE COMPRAS PROGRAMADAS PARA HOY (08:30 AM)
                foreach ($productos as $pid => $prod) {
                    if (!empty($pendingOrders[$pid])) {
                        $restantes = [];
                        foreach ($pendingOrders[$pid] as $orden) {
                            if ($orden['arrival_date'] === $fechaStr) {
                                $horaEntrega = $fechaStr . ' 08:30:00';
                                DB::table('compras')
                                    ->where('id', $orden['compra_id'])
                                    ->update([
                                        'estado' => 'recibida',
                                        'fecha_entrega' => $horaEntrega,
                                        'updated_at' => $horaEntrega,
                                    ]);

                                $sAnt = $stockActual[$pid];
                                $sNue = $sAnt + $orden['qty'];
                                $stockActual[$pid] = $sNue;

                                $movimientosBuffer[] = [
                                    'producto_id' => $pid,
                                    'user_id' => $admin->id,
                                    'tipo_movimiento' => 'entrada',
                                    'cantidad' => $orden['qty'],
                                    'stock_anterior' => $sAnt,
                                    'stock_nuevo' => $sNue,
                                    'motivo' => 'compra',
                                    'referencia' => $orden['numero_comprobante'],
                                    'created_at' => $horaEntrega,
                                    'updated_at' => $horaEntrega,
                                ];
                            } else {
                                $restantes[] = $orden;
                            }
                        }
                        $pendingOrders[$pid] = $restantes;
                    }
                }

                // 2. PROCESAR VENTAS Y REABASTECIMIENTO POR PRODUCTO
                foreach ($productos as $pid => $prod) {
                    if (!isset($leadTimesPorProducto[$pid])) {
                        continue;
                    }

                    $yVal = $demandasDia[$pid] ?? 0;
                    $leadTimeDias = $leadTimesPorProducto[$pid];
                    $provIdProducto = $proveedorPorProducto[$pid] ?? $proveedorDefaultId;

                    if ($yVal > 0) {
                        // Garantizar que el Kardex histórico nunca caiga en negativo
                        if ($stockActual[$pid] < $yVal) {
                            $qtyEmergencia = ($yVal - $stockActual[$pid]) + (int) $prod->stock_minimo;
                            $fechaPedEmerg = (clone $fechaDt)->subDays($leadTimeDias)->format('Y-m-d') . ' 08:00:00';
                            $fechaEntEmerg = $fechaStr . ' 08:00:00';
                            $numCompEm = 'F001-' . str_pad($correlativoCompra++, 6, '0', STR_PAD_LEFT);

                            $totEm = round($qtyEmergencia * $prod->precio_compra, 2);
                            $subEm = round($totEm / 1.18, 2);
                            $igvEm = round($totEm - $subEm, 2);

                            $compraEmId = DB::table('compras')->insertGetId([
                                'proveedor_id' => $provIdProducto,
                                'user_id' => $admin->id,
                                'metodo_pago_id' => $metodoEfectivo->id,
                                'numero_comprobante' => $numCompEm,
                                'subtotal' => $subEm,
                                'igv' => $igvEm,
                                'isc' => 0.00,
                                'total' => $totEm,
                                'estado' => 'recibida',
                                'fecha_pedido' => $fechaPedEmerg,
                                'fecha_entrega' => $fechaEntEmerg,
                                'observaciones' => "Reabastecimiento histórico (Lead Time: {$leadTimeDias} días)",
                                'created_at' => $fechaPedEmerg,
                                'updated_at' => $fechaEntEmerg,
                            ]);

                            DB::table('detalle_compras')->insert([
                                'compra_id' => $compraEmId,
                                'producto_id' => $pid,
                                'cantidad' => $qtyEmergencia,
                                'precio_unitario_compra' => $prod->precio_compra,
                                'igv' => $igvEm,
                                'isc' => 0.00,
                                'subtotal' => $subEm,
                                'total' => $totEm,
                                'created_at' => $fechaPedEmerg,
                                'updated_at' => $fechaEntEmerg,
                            ]);

                            $sAnt = $stockActual[$pid];
                            $sNue = $sAnt + $qtyEmergencia;
                            $stockActual[$pid] = $sNue;

                            $movimientosBuffer[] = [
                                'producto_id' => $pid,
                                'user_id' => $admin->id,
                                'tipo_movimiento' => 'entrada',
                                'cantidad' => $qtyEmergencia,
                                'stock_anterior' => $sAnt,
                                'stock_nuevo' => $sNue,
                                'motivo' => 'compra',
                                'referencia' => $numCompEm,
                                'created_at' => $fechaEntEmerg,
                                'updated_at' => $fechaEntEmerg,
                            ];
                        }

                        // Registrar tickets de venta (agrupando unidades en tickets más realistas) y salidas de Kardex
                        $unidadesRestantes = $yVal;
                        while ($unidadesRestantes > 0) {
                            $cantVenta = min(rand(2, 6), $unidadesRestantes);
                            $unidadesRestantes -= $cantVenta;

                            $usuarioId = (rand(1, 100) <= 85) ? $cajero->id : $admin->id;
                            $metodoPagoId = $metodosPago->random()->id;
                            $esBoleta = rand(1, 100) <= 85;

                            if ($esBoleta) {
                                $tipoComprobante = 'boleta';
                                $numComprobante = 'B001-' . str_pad($correlativoBoleta++, 8, '0', STR_PAD_LEFT);
                                $clienteId = (rand(1, 100) <= 80 || $clientesConDni->isEmpty())
                                    ? $clienteVarios->id
                                    : $clientesConDni->random()->id;
                            } else {
                                $tipoComprobante = 'factura';
                                $numComprobante = 'F001-' . str_pad($correlativoFactura++, 8, '0', STR_PAD_LEFT);
                                $clienteId = $clientesConRuc->isNotEmpty() ? $clientesConRuc->random()->id : $clienteVarios->id;
                            }

                            $totalVenta = round($cantVenta * $prod->precio_venta, 2);
                            $subtotalVenta = round($totalVenta / 1.18, 2);
                            $igvVenta = round($totalVenta - $subtotalVenta, 2);

                            $fechaHora = $fechaStr . ' ' . sprintf('%02d:%02d:%02d', rand(10, 22), rand(0, 59), rand(0, 59));

                            $ventaId = DB::table('ventas')->insertGetId([
                                'cliente_id' => $clienteId,
                                'user_id' => $usuarioId,
                                'metodo_pago_id' => $metodoPagoId,
                                'numero_comprobante' => $numComprobante,
                                'tipo_comprobante' => $tipoComprobante,
                                'subtotal' => $subtotalVenta,
                                'igv' => $igvVenta,
                                'descuento' => 0.00,
                                'total' => $totalVenta,
                                'monto_recibido' => $totalVenta,
                                'vuelto' => 0.00,
                                'estado' => 'completada',
                                'fecha_venta' => $fechaHora,
                                'created_at' => $fechaHora,
                                'updated_at' => $fechaHora,
                            ]);

                            DB::table('detalle_venta')->insert([
                                'venta_id' => $ventaId,
                                'producto_id' => $pid,
                                'cantidad' => $cantVenta,
                                'precio_unitario' => $prod->precio_venta,
                                'igv' => $igvVenta,
                                'descuento' => 0.00,
                                'subtotal' => $subtotalVenta,
                                'total' => $totalVenta,
                                'created_at' => $fechaHora,
                                'updated_at' => $fechaHora,
                            ]);

                            $sAnt = $stockActual[$pid];
                            $sNue = $sAnt - $cantVenta;
                            $stockActual[$pid] = $sNue;

                            $movimientosBuffer[] = [
                                'producto_id' => $pid,
                                'user_id' => $usuarioId,
                                'tipo_movimiento' => 'salida',
                                'cantidad' => $cantVenta,
                                'stock_anterior' => $sAnt,
                                'stock_nuevo' => $sNue,
                                'motivo' => 'venta',
                                'referencia' => $numComprobante,
                                'created_at' => $fechaHora,
                                'updated_at' => $fechaHora,
                            ];
                        }
                    }

                    // 3. EVALUACIÓN DE REABASTECIMIENTO TRADICIONAL (FIN DEL DÍA)
                    $trigger = (int) round($prod->stock_minimo * 1.5);
                    if ($stockActual[$pid] <= $trigger && empty($pendingOrders[$pid])) {
                        $avgD = $promedioDiario[$pid] ?? 5;
                        $orderQty = (int) max($prod->stock_minimo * 2, round($avgD * 12));
                        $arrivalDate = (clone $fechaDt)->addDays($leadTimeDias)->format('Y-m-d');
                        $fechaPedStr = $fechaStr . ' 23:00:00';
                        $numCompC = 'F001-' . str_pad($correlativoCompra++, 6, '0', STR_PAD_LEFT);

                        $totC = round($orderQty * $prod->precio_compra, 2);
                        $subC = round($totC / 1.18, 2);
                        $igvC = round($totC - $subC, 2);

                        $compraId = DB::table('compras')->insertGetId([
                            'proveedor_id' => $provIdProducto,
                            'user_id' => $admin->id,
                            'metodo_pago_id' => $metodoEfectivo->id,
                            'numero_comprobante' => $numCompC,
                            'subtotal' => $subC,
                            'igv' => $igvC,
                            'isc' => 0.00,
                            'total' => $totC,
                            'estado' => 'pendiente',
                            'fecha_pedido' => $fechaPedStr,
                            'fecha_entrega' => null,
                            'observaciones' => "Reabastecimiento tradicional histórico (Lead Time: {$leadTimeDias} días)",
                            'created_at' => $fechaPedStr,
                            'updated_at' => $fechaPedStr,
                        ]);

                        DB::table('detalle_compras')->insert([
                            'compra_id' => $compraId,
                            'producto_id' => $pid,
                            'cantidad' => $orderQty,
                            'precio_unitario_compra' => $prod->precio_compra,
                            'igv' => $igvC,
                            'isc' => 0.00,
                            'subtotal' => $subC,
                            'total' => $totC,
                            'created_at' => $fechaPedStr,
                            'updated_at' => $fechaPedStr,
                        ]);

                        $pendingOrders[$pid][] = [
                            'arrival_date' => $arrivalDate,
                            'qty' => $orderQty,
                            'compra_id' => $compraId,
                            'numero_comprobante' => $numCompC,
                        ];
                    }
                }

                if (count($movimientosBuffer) >= 1000) {
                    DB::table('movimientos_stock')->insert($movimientosBuffer);
                    $movimientosBuffer = [];
                }
            }

            if (!empty($movimientosBuffer)) {
                DB::table('movimientos_stock')->insert($movimientosBuffer);
            }

            foreach ($stockActual as $pid => $saldoCierre) {
                DB::table('productos')->where('id', $pid)->update([
                    'stock' => $saldoCierre,
                    'updated_at' => now(),
                ]);
            }

            DB::commit();
            $this->command->info("¡Histórico completo (2024 - Oct 2026) cargado sin errores con proveedores reales y Kardex 100% encadenado!");
        } catch (\Exception $e) {
            DB::rollBack();
            $this->command->error("Error en HistoricoVentasSeeder: " . $e->getMessage());
        }
    }
}