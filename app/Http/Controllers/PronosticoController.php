<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class PronosticoController extends Controller
{
    /**
     * Muestra la lista de 12 productos Clase A con los parámetros de Prophet.
     */
    public function index()
    {
        $productos = Producto::with('pronostico')
            ->whereNotNull('codigo_barras')
            ->where('codigo_barras', 'like', '7750243%')
            ->get();

        // 1. Alertas de las 3 zonas (Sin duplicidad)
        $alertasCriticas = $productos->filter(function ($p) {
            return $p->pronostico && $p->stock <= $p->pronostico->stock_seguridad_ss;
        })->count();

        $alertasReabastecer = $productos->filter(function ($p) {
            return $p->pronostico
                && $p->stock <= $p->pronostico->punto_reorden_rop
                && $p->stock > $p->pronostico->stock_seguridad_ss;
        })->count();

        $mapePromedio = DB::table('pronosticos_inventario')->avg('mape_evaluacion') ?? 0;
        $totalStockSeguridad = DB::table('pronosticos_inventario')->sum('stock_seguridad_ss') ?? 0;

        // 2. Fecha de última actualización del modelo en MySQL
        $ultimaEjecucion = DB::table('pronosticos_inventario')->max('updated_at') ?? now();

        return view('modules.inventario.pronosticos', compact(
            'productos',
            'alertasCriticas',
            'alertasReabastecer',
            'mapePromedio',
            'totalStockSeguridad',
            'ultimaEjecucion'
        ));
    }

    /**
     * Permite ejecutar el re-cálculo manual llamando al comando Artisan desde la web.
     */
    public function sincronizar()
    {
        try {
            Artisan::call('prophet:actualizar');
            return redirect()->back()->with('success', 'Pronósticos e indicadores ROP recalculados correctamente con el modelo Prophet.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Error al ejecutar la predicción: ' . $e->getMessage());
        }
    }
}
