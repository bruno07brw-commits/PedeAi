<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class ProductImageSeeder extends Seeder
{
    public function run(): void
    {
        $images = [
            'x-burger' => 'x-burger.webp',
            'x-bacon' => 'x-bacon.webp',
            'x-frango' => 'x-frango.webp',

            'pizza-margherita' => 'pizza-margherita.webp',
            'pizza-calabresa' => 'pizza-calabresa.webp',
            'pizza-quatro-queijos' => 'pizza-quatro-queijos.jpg',

            'refrigerante-lata' => 'refrigerante-lata.webp',
            'suco-natural' => 'suco-natural.webp',
            'agua-mineral' => 'agua-mineral.webp',

            'brownie-com-sorvete' => 'brownie-com-sorvete.webp',
            'pudim' => 'pudim.webp',
            'mousse-de-maracuja' => 'mousse-de-maracuja.webp',
        ];

        foreach ($images as $slug => $filename) {
            $product = Product::where('slug', $slug)->first();

            if (! $product || $product->image_path) {
                continue;
            }

            $path = 'products/'.$filename;
            $source = public_path('images/'.$path);

            if (! is_file($source)) {
                $this->command?->warn('Imagem ausente: '.$slug);

                continue;
            }

            if (! Storage::disk('public')->exists($path)) {
                if (! Storage::disk('public')->put($path, file_get_contents($source))) {
                    throw new \RuntimeException('Falha ao copiar: '.$path);
                }
            }

            $product->update([
                'image_path' => $path,
            ]);

            $this->command?->info('Imagem associada: '.$slug);
        }
    }
}
