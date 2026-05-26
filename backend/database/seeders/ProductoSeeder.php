<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use App\Models\Producto;

class ProductoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Producto::create([
            'nombre' => 'Smartphone Galaxy S23',
            'precio' => 799.99,
            'stock' => 15
        ]);

        Producto::create([
            'nombre' => 'Laptop ASUS ZenBook',
            'precio' => 1199.99,
            'stock' => 8
        ]);

        Producto::create([
            'nombre' => 'Auriculares Sony WH-1000XM4',
            'precio' => 299.99,
            'stock' => 25
        ]);

        Producto::create([
            'nombre' => 'Smartwatch Apple Watch Series 8',
            'precio' => 399.99,
            'stock' => 12
        ]);

        Producto::create([
            'nombre' => 'Parlante JBL Flip 6',
            'precio' => 119.99,
            'stock' => 30
        ]);
    }
}
