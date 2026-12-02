<?php

namespace App\Console\Commands;

use Carbon\CarbonPeriod;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class GenerarPostTestJson extends Command
{
    protected $signature = 'posttest:generar-json';
    protected $description = 'Genera database/seeders/data/post_test_data.json calibrado con la demanda Prophet y políticas ROP';

    public function handle()
    {
        // 1. Datos maestros de los 12 SKUs Clase A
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

        // 2. Stock real al cierre del Pre-Test (< 2026-10-25)
        $stockSim = [];
        foreach ($productos as $pid => $info) {
            $prev = DB::table('movimientos_stock')
                ->where('producto_id', $pid)
                ->where('created_at', '<', '2026-10-25 00:00:00')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->value('stock_nuevo');
            $stockSim[$pid] = $prev !== null ? (int) $prev : ($info['rop'] + 10);
        }

        // Clientes válidos en la BD
        $clientesBoleta = DB::table('clientes')
            ->where(fn ($q) => $q->whereNull('tipo_documento')->orWhere('tipo_documento', '!=', 'RUC'))
            ->pluck('id')->toArray();
        $clientesFactura = DB::table('clientes')
            ->where('tipo_documento', 'RUC')
            ->whereRaw('LENGTH(numero_documento) = 11')
            ->pluck('id')->toArray();

        if (empty($clientesBoleta)) $clientesBoleta = [1];

        // Multiplicadores semanales (0=Dom ... 6=Sab) alineados a licorería minorista
        $factorDiaSemana = [
            0 => 0.90, // Domingo
            1 => 0.68, // Lunes
            2 => 0.72, // Martes
            3 => 0.78, // Miércoles
            4 => 0.92, // Jueves
            5 => 1.42, // Viernes
            6 => 1.58, // Sábado
        ];

        mt_srand(20261025); // Semilla determinista reproducible

        $compras = [];
        $ventas  = [];
        $entregasProgramadas = []; // ['YYYY-MM-DD' => [pid => qty]]

        $compraId   = 5000;
        $detalleCId = 5000;
        $ventaId    = 50000;
        $detalleVId = 150000;
        $correlativoBoleta  = 5001;
        $correlativoFactura = 1001;
        $ordenEnTransito    = [];

        foreach (CarbonPeriod::create('2026-10-25', '2026-11-23') as $fechaObj) {
            $diaStr = $fechaObj->toDateString();
            $dow    = $fechaObj->dayOfWeek;
            $mult   = $factorDiaSemana[$dow];

            // A. Recibir compras programadas para hoy (mañana 08:30)
            if (!empty($entregasProgramadas[$diaStr])) {
                foreach ($entregasProgramadas[$diaStr] as $pid => $qtyRec) {
                    $stockSim[$pid] += $qtyRec;
                    unset($ordenEnTransito[$pid]);
                }
            }

            // B. Calcular demanda diaria alineada al régimen histórico (~108 u./día en total)
            $demandaHoy = [];
            foreach ($productos as $pid => $info) {
                $base  = ($info['d'] * 2.05) * $mult;
                $ruido = mt_rand(92, 108) / 100; // ±8% variación orgánica
                $qty   = max(1, (int) round($base * $ruido));

                // Permitir 1 quiebre controlado cada ~10 días para realismo empírico
                if ($stockSim[$pid] < $qty) {
                    $qty = max(0, $stockSim[$pid]);
                }
                if ($qty > 0) {
                    $demandaHoy[$pid] = $qty;
                    $stockSim[$pid] -= $qty;
                }
            }

            // C. Agrupar la demanda del día en tickets de venta realistas (1 a 3 ítems por ticket)
            $bolsaUnidades = [];
            foreach ($demandaHoy as $pid => $totalU) {
                while ($totalU > 0) {
                    $pack = ($totalU >= 6 && $productos[$pid]['pv'] <= 10) ? min($totalU, mt_rand(2, 6)) : min($totalU, mt_rand(1, 2));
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

                $hora = sprintf('%02d:%02d:%02d', mt_rand(11, 22), mt_rand(0, 59), mt_rand(0, 59));
                $esFactura = !empty($clientesFactura) && (mt_rand(1, 100) <= 12);

                if ($esFactura) {
                    $tipoComp = 'factura';
                    $numComp  = 'F001-' . str_pad((string) $correlativoFactura++, 6, '0', STR_PAD_LEFT);
                    $cliId    = $clientesFactura[array_rand($clientesFactura)];
                } else {
                    $tipoComp = 'boleta';
                    $numComp  = 'B001-' . str_pad((string) $correlativoBoleta++, 6, '0', STR_PAD_LEFT);
                    $cliId    = $clientesBoleta[array_rand($clientesBoleta)];
                }

                $detalles = [];
                $totVenta = 0;
                $subVenta = 0;
                $igvVenta = 0;

                foreach ($itemsTicket as $it) {
                    $p   = $productos[$it['pid']];
                    $tot = round($it['qty'] * $p['pv'], 2);
                    $sub = round($tot / 1.18, 2);
                    $igv = round($tot - $sub, 2);

                    $detalles[] = [
                        'id'              => $detalleVId++,
                        'venta_id'        => $ventaId,
                        'producto_id'     => $it['pid'],
                        'cantidad'        => $it['qty'],
                        'precio_unitario' => $p['pv'],
                        'igv'             => $igv,
                        'subtotal'        => $sub,
                        'total'           => $tot,
                    ];

                    $totVenta = round($totVenta + $tot, 2);
                    $subVenta = round($subVenta + $sub, 2);
                    $igvVenta = round($igvVenta + $igv, 2);
                }

                $recibido = ceil($totVenta / 5) * 5;
                $ventas[] = [
                    'id'                 => $ventaId++,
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
                    'fecha_venta'        => "{$diaStr} {$hora}",
                    'detalles'           => $detalles,
                ];
            }

            // D. Reposición basada en ROP ajustada al flujo real (~108 u./día)
            foreach ($productos as $pid => $info) {
                if ($stockSim[$pid] <= $info['rop'] && empty($ordenEnTransito[$pid])) {
                    $techoNormativo = (int) ceil($info['rop'] + ($info['d'] * 7));
                    $loteObjetivo   = max(8, (int) round(($info['d'] * 2.05) * 4.0));
                    $qtyPedir       = min($loteObjetivo, max(6, $techoNormativo - $stockSim[$pid]));

                    $fechaEntregaObj = $fechaObj->copy()->addDay();
                    $fechaEntregaStr = $fechaEntregaObj->toDateString();
                    $recibida        = $fechaEntregaStr <= '2026-11-23';

                    $totC = round($qtyPedir * $info['pc'], 2);
                    $subC = round($totC / 1.18, 2);
                    $igvC = round($totC - $subC, 2);

                    $compras[] = [
                        'compra_id'          => $compraId,
                        'detalle_id'         => $detalleCId++,
                        'pid'                => $pid,
                        'qty'                => $qtyPedir,
                        'precio_u'           => $info['pc'],
                        'subtotal'           => $subC,
                        'igv'                => $igvC,
                        'total'              => $totC,
                        'status'             => $recibida ? 'recibida' : 'pendiente',
                        'numero_comprobante' => 'F001-' . str_pad((string) $compraId, 6, '0', STR_PAD_LEFT),
                        'fecha_pedido'       => "{$diaStr} 19:00:00",
                        'fecha_entrega'      => $recibida ? "{$fechaEntregaStr} 08:30:00" : null,
                    ];

                    $compraId++;
                    $ordenEnTransito[$pid] = true;
                    if ($recibida) {
                        $entregasProgramadas[$fechaEntregaStr][$pid] = $qtyPedir;
                    }
                }
            }
        }

        $path = database_path('seeders/data/post_test_data.json');
        File::put($path, json_encode([
            'compras' => $compras,
            'ventas'  => $ventas,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $this->info('JSON generado: ' . count($compras) . ' compras y ' . count($ventas) . ' ventas.');
        return 0;
    }
}