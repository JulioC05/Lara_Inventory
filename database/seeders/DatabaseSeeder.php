<?php

namespace Database\Seeders;

use App\Models\Proveedor;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
            MetodosPagoSeeder::class,
            ClienteSeeder::class,
            CategoriaSeeder::class,
            MarcaSeeder::class,
            ProductoSeeder::class,
            ProveedorSeeder::class,
            HistoricoVentasSeeder::class,
            PreTestSeeder::class,
        ]);

        // 1. Generar post_test_data.json calibrado usando el cierre real de stock del Pre-Test
        // $this->command->call('posttest:generar-json');

        // 2. Poblar el Post-Test en la base de datos
        $this->call([
            PostTestInventarioSeeder::class,
        ]);

        // 3. Sincronizar pronósticos reales con la API de Python/Prophet (genera prophet_eval.json)
        $this->command->call('prophet:actualizar');

        // 4. Recalcular la tabla comparativa evaluacion_kpis (Pre-Test vs Post-Test)
        $this->command->call('kpis:recalcular');

        // 5. Extender movimientos operativos hasta el 01/12/2026 para demostración en vivo
        $this->call([
            ContinuidadDemoSeeder::class,
        ]);
    }
}
