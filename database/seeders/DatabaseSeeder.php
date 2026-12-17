<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $menu = [
            'Lanches' => [
                ['X-Burger', 'Pão, hambúrguer 150g, queijo, alface e tomate.', 24.90],
                ['X-Bacon', 'Pão, hambúrguer 150g, queijo, bacon crocante e maionese da casa.', 29.90],
                ['X-Frango', 'Pão, filé de frango grelhado, queijo e salada.', 26.50],
            ],

            'Pizzas' => [
                ['Pizza Margherita', 'Molho de tomate, mussarela, tomate e manjericão.', 49.90],
                ['Pizza Calabresa', 'Mussarela, calabresa fatiada e cebola.', 52.90],
                ['Pizza Quatro Queijos', 'Molho de tomate, mussarela, gorgonzola, parmesão, provolone e orégano.', 54.90],
            ],

            'Bebidas' => [
                ['Refrigerante Lata', 'Lata 350ml gelada.', 6.00],
                ['Suco Natural', 'Copo de 400ml, sabores do dia.', 9.50],
                ['Água Mineral', 'Garrafa 500ml.', 3.50],
            ],

            'Sobremesas' => [
                ['Brownie com Sorvete', 'Brownie de chocolate acompanhado de sorvete.', 18.00],
                ['Pudim', 'Fatia de pudim de leite condensado.', 10.00],
                ['Mousse de Maracujá', 'Mousse cremoso de maracujá com cobertura de polpa da fruta.', 12.50],
            ],
        ];

        $order = 1;

        foreach ($menu as $categoryName => $products) {
            $category = Category::firstOrCreate(
                ['slug' => Str::slug($categoryName)],
                [
                    'name' => $categoryName,
                    'sort_order' => $order,
                    'is_active' => true,
                ]
            );

            $order++;

            foreach ($products as [$name, $description, $price]) {
                Product::firstOrCreate(
                    ['slug' => Str::slug($name)],
                    [
                        'category_id' => $category->id,
                        'name' => $name,
                        'description' => $description,
                        'price' => $price,
                        'is_available' => true,
                    ]
                );
            }
        }

        $this->call(ProductImageSeeder::class);
    }
}
