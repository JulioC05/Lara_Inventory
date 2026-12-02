<?php

namespace Database\Seeders;

use App\Models\Proveedor;
use Illuminate\Database\Seeder;

class ProveedorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $proveedores = [
            // 1. Cervezas (Pilsen, Cristal, Cusqueña, Corona) y aguas/gaseosas
            [
                'user_id' => 1,
                'ruc' => '20100113610',
                'razon_social' => 'Unión de Cervecerías Peruanas Backus y Johnston S.A.A.',
                'contacto_nombre' => 'Ricardo Morales (Ejecutivo Canal Tradicional)',
                'telefono' => '987112233',
                'email' => 'pedidos.limasur@backus.com.pe',
                'direccion' => 'Av. Nicolás Ayllón 3986, Ate - Lima',
                'estado' => true,
            ],
            // 2. Vinos y piscos Tabernero
            [
                'user_id' => 1,
                'ruc' => '20104523862',
                'razon_social' => 'Bodegas y Viñedos Tabernero S.A.C.',
                'contacto_nombre' => 'Fiorella Castro (Asesora Comercial)',
                'telefono' => '986445566',
                'email' => 'ventas.lima@tabernero.com',
                'direccion' => 'Av. Los Frutales 451, La Molina - Lima',
                'estado' => true,
            ],
            // 3. Piscos, vinos y espumantes Queirolo
            [
                'user_id' => 1,
                'ruc' => '20100097746',
                'razon_social' => 'Santiago Queirolo S.A.C.',
                'contacto_nombre' => 'Miguel Ángel Torres (Jefe de Distribución)',
                'telefono' => '945778899',
                'email' => 'pedidos@santiagoqueirolo.com',
                'direccion' => 'Av. San Martín 1062, Pueblo Libre - Lima',
                'estado' => true,
            ],
            // 4. Whiskies, rones, vodkas y tequilas (Distribuidor multimarca Lima Sur)
            [
                'user_id' => 1,
                'ruc' => '20601987452',
                'razon_social' => 'Distribuidora de Licores del Sur S.A.C.',
                'contacto_nombre' => 'Patricia Quispe (Coordinadora de Cuentas)',
                'telefono' => '932114477',
                'email' => 'ventas@licoresdelsur.pe',
                'direccion' => 'Av. Los Héroes 890, San Juan de Miraflores - Lima',
                'estado' => true,
            ],
            // 5. Hielo, gaseosas de mezcla, cigarros y piqueos
            [
                'user_id' => 1,
                'ruc' => '20100049008',
                'razon_social' => 'Corporación Lindley S.A.',
                'contacto_nombre' => 'Carlos Mendoza (Preventa Lima Sur)',
                'telefono' => '991223344',
                'email' => 'atencion.bodegas@lindley.pe',
                'direccion' => 'Jr. Cajamarquilla 1241, San Juan de Lurigancho - Lima',
                'estado' => true,
            ],
        ];

        foreach ($proveedores as $proveedor) {
            Proveedor::create($proveedor);
        }
    }
}