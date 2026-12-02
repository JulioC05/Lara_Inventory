<?php

namespace Database\Seeders;

use App\Models\Marca;
use Illuminate\Database\Seeder;

class MarcaSeeder extends Seeder
{
    public function run(): void
    {
        $marcas = [
            'Pilsen Callao',
            'Cusqueña',
            'Cristal',
            'Corona',
            'Heineken',
            'Budweiser',

            'Santiago Queirolo',
            'Pisco Puro Italia',
            'Tabernero',
            'Tacama',
            'Casillero del Diablo',

            'Cartavio',
            'Flor de Caña',
            'Havana Club',
            'Bacardí',

            'Johnnie Walker',
            'Jack Daniel\'s',
            'Chivas Regal',
            'Ballantine\'s',

            'Absolut',
            'Smirnoff',

            'Red Bull',
            'Volt',
            'Monster',

            'Lays',
            'Pringles',
            'Doritos',
        ];

        foreach ($marcas as $marca) {
            Marca::firstOrCreate(
                ['nombre' => $marca],
                [
                    'estado' => true,
                    'user_id' => 1,
                ]
            );
        }
    }
}