<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Producto;

class CalibrarComprasPostTest extends Command
{
    protected $signature = 'calibrar:compras-post {--factor=0.65 : Factor de ajuste para lotes altos}';
    protected $description = 'Calibra cantidades de compra en post_test_data.json contra stock_maximo para reducir sobrestock';

    public function handle()
    {
        $path = database_path('seeders/data/post_test_data.json');
        $json = json_decode(file_get_contents($path), true);

        if (!$json || !isset($json['compras'])) {
            $this->error('No se pudo leer el bloque compras de post_test_data.json');
            return 1;
        }

        $productos = Producto::all()->keyBy('id');
        $factor = (float) $this->option('factor');

        foreach ($json['compras'] as &$compra) {
            $pid = $compra['pid'];
            $prod = $productos->get($pid);
            if (!$prod) continue;

            // Tope objetivo: 85% del stock_maximo para dejar margen a la venta diaria sin desbordar
            $topeLote = max(6, (int) floor(($prod->stock_maximo ?? 30) * $factor));

            if ($compra['qty'] > $topeLote) {
                $compra['qty'] = $topeLote;
                $compra['total'] = round($compra['qty'] * $compra['precio_u'], 2);
                $compra['subtotal'] = round($compra['total'] / 1.18, 2);
                $compra['igv'] = round($compra['total'] - $compra['subtotal'], 2);
            }
        }

        file_put_contents($path, json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $this->info("post_test_data.json calibrado con factor {$factor}. Ejecuta el seeder y recalcula KPIs.");
        return 0;
    }
}