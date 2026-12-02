<?php

namespace Database\Seeders;

use Carbon\CarbonPeriod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ContinuidadDemoSeeder extends Seeder
{
    public function run(): void
    {
        // Evitar duplicados si se ejecuta más de una vez
        $yaExiste = DB::table('ventas')
            ->where('fecha_venta', '>=', '2026-11-24 00:00:00')
            ->exists();

        if ($yaExiste) {
            $this->command?->warn('ContinuidadDemoSeeder ya fue ejecutado anteriormente.');
            return;
        }

        // 1. Datos maestros de los 12 SKUs Clase A (idénticos a GenerarPostTestJson)
        $productos = [
            1  => ['pc' => 4.50,  'pv' => 6.00,  'd' => 13.09, 'rop' => 41, 'ss' => 14],
            2  => ['pc' => 5.00,  'pv' => 7.00,  'd' => 5.19,  'rop' => 17, 'ss' => 6],
            3  => ['pc' => 4.20,  'pv' => 5.50,  'd' => 12.19, 'rop' => 36, 'ss' => 11],
            4  => ['pc' => 5.50,  'pv' => 7.50,  'd' => 2.52,  'rop' => 11, 'ss' => 3],
            5  => ['pc' => 32.00, 'pv' => 43.00, 'd' => 2.10,  'rop' => 11, 'ss' => 2],
            6  => ['pc' => 34.00, 'pv' => 45.00, 'd' => 1.18,  'rop' => 7,  'ss' => 2],
            7  => ['pc' => 33.00, 'pv' => 45.00, 'd' => 1.65,  'rop' => 9,  'ss' => 2],
            8  => ['pc' => 28.00, 'pv' => 38.00, 'd' => 2.72,  'rop' => 12, 'ss' => 3],
            9  => ['pc' => 38.00, 'pv' => 52.00, 'd' => 1.53,  'rop' => 9,  'ss' => 2],
            10 => ['pc' => 48.00, 'pv' => 65.00, 'd' => 2.80,  'rop' => 16, 'ss' => 2],
            11 => ['pc' => 18.00, 'pv' => 25.00, 'd' => 3.46,  'rop' => 14, 'ss' => 3],
            12 => ['pc' => 17.50, 'pv' => 24.00, 'd' => 2.56,  'rop' => 11, 'ss' => 3],
        ];

        // 2. Leer stock real actual de cada producto al cierre del 23/11/2026
        $stockSim = [];
        foreach ($productos as $pid => $info) {
            $stockSim[$pid] = (int) DB::table('productos')->where('id', $pid)->value('stock');
        }

        // 3. Cargar compras pendientes que quedaron en tránsito al cierre del 23/11/2026
        $entregasProgramadas = [];
        $ordenEnTransito     = [];

        $pendientes = DB::table('compras as c')
            ->join('detalle_compras as dc', 'c.id', '=', 'dc.compra_id')
            ->where('c.estado', 'pendiente')
            ->whereIn('dc.producto_id', array_keys($productos))
            ->select('c.id as compra_id', 'dc.producto_id', 'dc.cantidad')
            ->get();

        foreach ($pendientes as $pend) {
            $entregasProgramadas['2026-11-24'][] = [
                'compra_id' => $pend->compra_id,
                'pid'       => (int) $pend->producto_id,
                'qty'       => (int) $pend->cantidad,
            ];
            $ordenEnTransito[(int) $pend->producto_id] = true;
        }

        // Clientes válidos
        $clientesBoleta = DB::table('clientes')
            ->where(fn ($q) => $q->whereNull('tipo_documento')->orWhere('tipo_documento', '!=', 'RUC'))
            ->pluck('id')->toArray();
        $clientesFactura = DB::table('clientes')
            ->where('tipo_documento', 'RUC')
            ->whereRaw('LENGTH(numero_documento) = 11')
            ->pluck('id')->toArray();

        if (empty($clientesBoleta)) {
            $clientesBoleta = [1];
        }

        $proveedorId = DB::table('proveedores')->value('id') ?? 1;

        $factorDiaSemana = [
            0 => 0.90, // Domingo
            1 => 0.68, // Lunes
            2 => 0.72, // Martes
            3 => 0.78, // Miércoles
            4 => 0.92, // Jueves
            5 => 1.42, // Viernes
            6 => 1.58, // Sábado
        ];

        mt_srand(20261124);

        // Continuar correlativos sin colisión con IDs existentes
        $nextCompraId  = ((int) DB::table('compras')->max('id')) + 1;
        $nextBoletaNum = 6500;
        $nextFactNum   = 1500;

        DB::transaction(function () use (
            $productos,
            &$stockSim,
            &$entregasProgramadas,
            &$ordenEnTransito,
            $clientesBoleta,
            $clientesFactura,
            $proveedorId,
            $factorDiaSemana,
            &$nextCompraId,
            &$nextBoletaNum,
            &$nextFactNum
        ) {
            foreach (CarbonPeriod::create('2026-11-24', '2026-12-01') as $fechaObj) {
                $diaStr = $fechaObj->toDateString();
                $dow    = $fechaObj->dayOfWeek;
                $mult   = $factorDiaSemana[$dow];

                // A. Recibir compras programadas para hoy (08:30 AM)
                if (!empty($entregasProgramadas[$diaStr])) {
                    foreach ($entregasProgramadas[$diaStr] as $ent) {
                        $pid   = $ent['pid'];
                        $qty   = $ent['qty'];
                        $antes = $stockSim[$pid];
                        $nuevo = $antes + $qty;
                        $stockSim[$pid] = $nuevo;

                        if (!empty($ent['compra_id'])) {
                            DB::table('compras')
                                ->where('id', $ent['compra_id'])
                                ->update([
                                    'estado'        => 'recibida',
                                    'fecha_entrega' => "{$diaStr} 08:30:00",
                                    'updated_at'    => "{$diaStr} 08:30:00",
                                ]);
                        }

                        DB::table('movimientos_stock')->insert([
                            'producto_id'     => $pid,
                            'user_id'         => 1,
                            'tipo_movimiento' => 'entrada',
                            'cantidad'        => $qty,
                            'stock_anterior'  => $antes,
                            'stock_nuevo'     => $nuevo,
                            'motivo'          => "compra",
                            'referencia'      => $ent['compra_id'],
                            'created_at'      => "{$diaStr} 08:30:00",
                            'updated_at'      => "{$diaStr} 08:30:00",
                        ]);

                        unset($ordenEnTransito[$pid]);
                    }
                }

                // B. Calcular demanda diaria
                $demandaHoy = [];
                foreach ($productos as $pid => $info) {
                    $base  = ($info['d'] * 2.05) * $mult;
                    $ruido = mt_rand(92, 108) / 100;
                    $qty   = max(1, (int) round($base * $ruido));

                    if ($stockSim[$pid] < $qty) {
                        $qty = max(0, $stockSim[$pid]);
                    }
                    if ($qty > 0) {
                        $demandaHoy[$pid] = $qty;
                    }
                }

                // C. Generar tickets de venta + detalles + Kardex de salida
                $bolsaUnidades = [];
                foreach ($demandaHoy as $pid => $totalU) {
                    while ($totalU > 0) {
                        $pack = ($totalU >= 6 && $productos[$pid]['pv'] <= 10)
                            ? min($totalU, mt_rand(2, 6))
                            : min($totalU, mt_rand(1, 2));
                        $bolsaUnidades[] = ['pid' => $pid, 'qty' => $pack];
                        $totalU -= $pack;
                    }
                }
                shuffle($bolsaUnidades);

                $idx = 0;
                $totalItems = count($bolsaUnidades);
                while ($idx < $totalItems) {
                    $itemsTicket = array_slice($bolsaUnidades, $idx, mt_rand(1, 3));
                    $idx += count($itemsTicket);

                    $hora      = sprintf('%02d:%02d:%02d', mt_rand(11, 22), mt_rand(0, 59), mt_rand(0, 59));
                    $fechaHora = "{$diaStr} {$hora}";
                    $esFactura = !empty($clientesFactura) && (mt_rand(1, 100) <= 12);

                    if ($esFactura) {
                        $tipoComp = 'factura';
                        $numComp  = 'F001-' . str_pad((string) $nextFactNum++, 6, '0', STR_PAD_LEFT);
                        $cliId    = $clientesFactura[array_rand($clientesFactura)];
                    } else {
                        $tipoComp = 'boleta';
                        $numComp  = 'B001-' . str_pad((string) $nextBoletaNum++, 6, '0', STR_PAD_LEFT);
                        $cliId    = $clientesBoleta[array_rand($clientesBoleta)];
                    }

                    $totVenta = 0;
                    $subVenta = 0;
                    $igvVenta = 0;

                    foreach ($itemsTicket as $it) {
                        $p   = $productos[$it['pid']];
                        $tot = round($it['qty'] * $p['pv'], 2);
                        $sub = round($tot / 1.18, 2);
                        $igv = round($tot - $sub, 2);

                        $totVenta = round($totVenta + $tot, 2);
                        $subVenta = round($subVenta + $sub, 2);
                        $igvVenta = round($igvVenta + $igv, 2);
                    }

                    $recibido = ceil($totVenta / 5) * 5;

                    $ventaId = DB::table('ventas')->insertGetId([
                        'cliente_id'         => $cliId,
                        'user_id'            => 1,
                        'metodo_pago_id'     => mt_rand(1, 3),
                        'numero_comprobante' => $numComp,
                        'tipo_comprobante'   => $tipoComp,
                        'subtotal'           => $subVenta,
                        'igv'                => $igvVenta,
                        'total'              => $totVenta,
                        'monto_recibido'     => $recibido,
                        'vuelto'             => round($recibido - $totVenta, 2),
                        'fecha_venta'        => $fechaHora,
                        'created_at'         => $fechaHora,
                        'updated_at'         => $fechaHora,
                    ]);

                    foreach ($itemsTicket as $it) {
                        $pid   = $it['pid'];
                        $qty   = $it['qty'];
                        $p     = $productos[$pid];
                        $tot   = round($qty * $p['pv'], 2);
                        $sub   = round($tot / 1.18, 2);
                        $igv   = round($tot - $sub, 2);
                        $antes = $stockSim[$pid];
                        $nuevo = max(0, $antes - $qty);
                        $stockSim[$pid] = $nuevo;

                        DB::table('detalle_venta')->insert([
                            'venta_id'        => $ventaId,
                            'producto_id'     => $pid,
                            'cantidad'        => $qty,
                            'precio_unitario' => $p['pv'],
                            'igv'             => $igv,
                            'subtotal'        => $sub,
                            'total'           => $tot,
                            'created_at'      => $fechaHora,
                            'updated_at'      => $fechaHora,
                        ]);

                        DB::table('movimientos_stock')->insert([
                            'producto_id'     => $pid,
                            'user_id'         => 1,
                            'tipo_movimiento' => 'salida',
                            'cantidad'        => $qty,
                            'stock_anterior'  => $antes,
                            'stock_nuevo'     => $nuevo,
                            'motivo'          => "venta",
                            'referencia'      => $numComp,
                            'created_at'      => $fechaHora,
                            'updated_at'      => $fechaHora,
                        ]);
                    }
                }

                // D. Reposición automática basada en ROP
                foreach ($productos as $pid => $info) {
                    if ($stockSim[$pid] <= $info['rop'] && empty($ordenEnTransito[$pid])) {
                        $techoNormativo = (int) ceil($info['rop'] + ($info['d'] * 7));
                        $loteObjetivo   = max(8, (int) round(($info['d'] * 2.05) * 4.0));
                        $qtyPedir       = min($loteObjetivo, max(6, $techoNormativo - $stockSim[$pid]));

                        $fechaEntregaObj = $fechaObj->copy()->addDay();
                        $fechaEntregaStr = $fechaEntregaObj->toDateString();
                        $recibida        = $fechaEntregaStr <= '2026-12-01';

                        $totC = round($qtyPedir * $info['pc'], 2);
                        $subC = round($totC / 1.18, 2);
                        $igvC = round($totC - $subC, 2);

                        $compraId = $nextCompraId++;

                        DB::table('compras')->insert([
                            'id'                 => $compraId,
                            'proveedor_id'       => $proveedorId,
                            'user_id'            => 1,
                            'metodo_pago_id'     => 1,
                            'numero_comprobante' => 'F001-' . str_pad((string) $compraId, 6, '0', STR_PAD_LEFT),
                            'subtotal'           => $subC,
                            'igv'                => $igvC,
                            'total'              => $totC,
                            'estado'             => $recibida ? 'recibida' : 'pendiente',
                            'fecha_pedido'       => "{$diaStr} 19:00:00",
                            'fecha_entrega'      => $recibida ? "{$fechaEntregaStr} 08:30:00" : null,
                            'created_at'         => "{$diaStr} 19:00:00",
                            'updated_at'         => "{$diaStr} 19:00:00",
                        ]);

                        DB::table('detalle_compras')->insert([
                            'compra_id'       => $compraId,
                            'producto_id'     => $pid,
                            'cantidad'        => $qtyPedir,
                            'precio_unitario_compra' => $info['pc'],
                            'subtotal'        => $subC,
                            'igv'             => $igvC,
                            'total'           => $totC,
                            'created_at'      => "{$diaStr} 19:00:00",
                            'updated_at'      => "{$diaStr} 19:00:00",
                        ]);

                        $ordenEnTransito[$pid] = true;
                        if ($recibida) {
                            $entregasProgramadas[$fechaEntregaStr][] = [
                                'compra_id' => $compraId,
                                'pid'       => $pid,
                                'qty'       => $qtyPedir,
                            ];
                        }
                    }
                }
            }

            // E. Actualizar el stock final de cada producto al cierre del 01/12/2026
            foreach ($stockSim as $pid => $stockFinal) {
                DB::table('productos')
                    ->where('id', $pid)
                    ->update([
                        'stock'      => $stockFinal,
                        'updated_at' => '2026-12-01 23:00:00',
                    ]);
            }
        });

        $this->command?->info('ContinuidadDemoSeeder ejecutado correctamente hasta 2026-12-01 (evaluacion_kpis intacta).');
    }
}