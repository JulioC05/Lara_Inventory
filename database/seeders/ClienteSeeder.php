<?php

namespace Database\Seeders;

use App\Models\Cliente;
use Illuminate\Database\Seeder;

class ClienteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $clientes = [
            // 1. CLIENTE COMODÍN (Para el ~80% de ventas al paso / Boletas menores a S/ 700)
            [
                'user_id' => 1,
                'tipo_persona' => 'natural',
                'tipo_documento' => 'DNI',
                'numero_documento' => '00000000',
                'nombre' => 'Cliente',
                'apellido' => 'Varios',
                'razon_social' => null,
                'nombre_comercial' => null,
                'contacto_nombre' => null,
                'contacto_cargo' => null,
                'telefono' => null,
                'direccion' => 'Villa María del Triunfo, Lima',
                'email' => null,
                'estado' => true,
            ],
        ];

        // 2. POOL DE 28 PERSONAS NATURALES (Clientes frecuentes con DNI para Boletas nominativas)
        $personasNaturales = [
            ['45128963', 'Luis Alberto', 'Mendoza Quispe', '987654321', 'Av. Pachacútec 1420, Villa María del Triunfo'],
            ['71254896', 'Fiorella', 'Huamán Torres', '912345678', 'Jr. Los Sauces 215, Villa María del Triunfo'],
            ['42895631', 'Jorge Luis', 'Chávez Paredes', '955123456', 'Av. El Triunfo 890, Villa María del Triunfo'],
            ['74851236', 'María Elena', 'Rojas Flores', '966321456', 'Av. Salvador Allende 540, Villa María del Triunfo'],
            ['46781239', 'Carlos Enrique', 'Vargas Salazar', '915555555', 'Jr. Unión 310, Tablada de Lurín - VMT'],
            ['70458912', 'Kiara Nicole', 'Díaz Castillo', '944888777', 'Av. 26 de Noviembre 1120, Nueva Esperanza - VMT'],
            ['41236589', 'José Antonio', 'Mamani Condori', '981234567', 'Calle Los Pinos 180, José Gálvez - VMT'],
            ['73698521', 'Rosa María', 'Gutiérrez Ramos', '972345678', 'Av. Lima 940, José Gálvez - VMT'],
            ['44852963', 'Miguel Ángel', 'Espinoza Cruz', '963456789', 'Jr. Arequipa 412, Villa María del Triunfo'],
            ['75123698', 'Claudia Alejandra', 'Soto Herrera', '954567890', 'Av. Villa María 670, Villa María del Triunfo'],
            ['43987456', 'Pedro Pablo', 'Cárdenas Vega', '945678901', 'Calle Las Gardenias 125, San Juan de Miraflores'],
            ['72145698', 'Valeria Sofía', 'Aguilar Morales', '936789012', 'Av. Los Héroes 1230, San Juan de Miraflores'],
            ['40852369', 'Ricardo Javier', 'Pacheco Ortiz', '927890123', 'Jr. Grau 518, Villa María del Triunfo'],
            ['76321458', 'Diana Carolina', 'Núñez Cabrera', '918901234', 'Av. Bolívar 330, Villa María del Triunfo'],
            ['47896523', 'Héctor Raúl', 'Medina Reyes', '989012345', 'Calle Santa Rosa 290, Nueva Esperanza - VMT'],
            ['71852963', 'Andrea Fernanda', 'Campos Silva', '970123456', 'Av. Primavera 780, Villa María del Triunfo'],
            ['45698712', 'Fernando José', 'Palomino León', '961234567', 'Jr. Cusco 645, Tablada de Lurín - VMT'],
            ['74125896', 'Lucía Gabriela', 'Romero Delgado', '952345678', 'Av. Progreso 1050, Villa María del Triunfo'],
            ['42369852', 'Christian David', 'Benítez Zambrano', '943456789', 'Calle Los Claveles 195, Villa María del Triunfo'],
            ['70963852', 'Stefany Paola', 'Alvarado Ríos', '934567890', 'Av. Pedro Miotta 815, San Juan de Miraflores'],
            ['46123789', 'Óscar Eduardo', 'Salinas Mendoza', '925678901', 'Jr. Tacna 480, Villa María del Triunfo'],
            ['73258147', 'Natalia Isabel', 'Fuentes Navarro', '916789012', 'Av. Mariátegui 1320, Villa María del Triunfo'],
            ['41987654', 'Renzo Martín', 'Carrillo Peña', '987111222', 'Calle San Martín 240, José Gálvez - VMT'],
            ['75896321', 'Gabriela Beatriz', 'Acosta Villalobos', '976222333', 'Av. Belaunde 590, Villa María del Triunfo'],
            ['44123987', 'Víctor Manuel', 'Huertas Lozano', '965333444', 'Jr. Junín 375, Villa María del Triunfo'],
            ['72852147', 'camila Alejandra', 'Montoya Vásquez', '954444555', 'Av. San Juan 910, San Juan de Miraflores'],
            ['43654987', 'Diego Armando', 'Peralta Guzmán', '943555666', 'Calle Las Palmeras 160, Villa María del Triunfo'],
            ['71478523', 'Milagros del Pilar', 'Zevallos Contreras', '932666777', 'Av. Defensores de Lima 720, Villa María del Triunfo'],
        ];

        foreach ($personasNaturales as $p) {
            $clientes[] = [
                'user_id' => 1,
                'tipo_persona' => 'natural',
                'tipo_documento' => 'DNI',
                'numero_documento' => $p[0],
                'nombre' => ucfirst($p[1]),
                'apellido' => $p[2],
                'razon_social' => null,
                'nombre_comercial' => null,
                'contacto_nombre' => null,
                'contacto_cargo' => null,
                'telefono' => $p[3],
                'direccion' => $p[4],
                'email' => null,
                'estado' => true,
            ];
        }

        // 3. CLIENTES CORPORATIVOS / NEGOCIOS (RUC 10 y RUC 20 - Exclusivos para Facturas F001-...)
        $corporativos = [
            [
                'user_id' => 1,
                'tipo_persona' => 'juridica',
                'tipo_documento' => 'RUC',
                'numero_documento' => '20604589123',
                'nombre' => null,
                'apellido' => null,
                'razon_social' => 'Restobar El Rincón del Sur S.A.C.',
                'nombre_comercial' => 'El Rincón Restobar',
                'contacto_nombre' => 'Jorge Luna',
                'contacto_cargo' => 'Administrador',
                'telefono' => '987441122',
                'direccion' => 'Av. Pachacútec 1890, Villa María del Triunfo',
                'email' => 'compras@elrinconrestobar.pe',
                'estado' => true,
            ],
            [
                'user_id' => 1,
                'tipo_persona' => 'juridica',
                'tipo_documento' => 'RUC',
                'numero_documento' => '20551239874',
                'nombre' => null,
                'apellido' => null,
                'razon_social' => 'Eventos y Catering San Juan E.I.R.L.',
                'nombre_comercial' => 'Catering San Juan',
                'contacto_nombre' => 'Luis Estrada',
                'contacto_cargo' => 'Coordinador de Eventos',
                'telefono' => '944888777',
                'direccion' => 'Av. Los Héroes 640, San Juan de Miraflores',
                'email' => 'logistica@cateringsanjuan.com',
                'estado' => true,
            ],
            [
                'user_id' => 1,
                'tipo_persona' => 'juridica',
                'tipo_documento' => 'RUC',
                'numero_documento' => '20608974512',
                'nombre' => null,
                'apellido' => null,
                'razon_social' => 'Karaoke y Peña La Noche S.A.C.',
                'nombre_comercial' => 'Karaoke La Noche',
                'contacto_nombre' => 'Sandra Villavicencio',
                'contacto_cargo' => 'Gerente General',
                'telefono' => '915667788',
                'direccion' => 'Av. El Triunfo 1340, Villa María del Triunfo',
                'email' => 'gerencia@karaokelanoche.pe',
                'estado' => true,
            ],
            [
                'user_id' => 1,
                'tipo_persona' => 'natural',
                'tipo_documento' => 'RUC',
                'numero_documento' => '10456789123',
                'nombre' => 'Carlos',
                'apellido' => 'Mendoza',
                'razon_social' => null,
                'nombre_comercial' => 'Bodega El Centro VMT',
                'contacto_nombre' => null,
                'contacto_cargo' => null,
                'telefono' => '955123456',
                'direccion' => 'Jr. Los Sauces 310, Villa María del Triunfo',
                'email' => 'bodegaelcentro.vmt@gmail.com',
                'estado' => true,
            ],
            [
                'user_id' => 1,
                'tipo_persona' => 'natural',
                'tipo_documento' => 'RUC',
                'numero_documento' => '10741258963',
                'nombre' => 'Ana',
                'apellido' => 'Gómez',
                'razon_social' => null,
                'nombre_comercial' => 'Minimarket Don Pepe',
                'contacto_nombre' => null,
                'contacto_cargo' => null,
                'telefono' => '966321456',
                'direccion' => 'Av. Salvador Allende 820, Villa María del Triunfo',
                'email' => 'minimarket.donpepe@gmail.com',
                'estado' => true,
            ],
        ];

        $clientes = array_merge($clientes, $corporativos);

        foreach ($clientes as $cliente) {
            Cliente::create($cliente);
        }
    }
}