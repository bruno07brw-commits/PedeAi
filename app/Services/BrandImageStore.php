<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BrandImageStore
{
    /** @return string caminho dentro do disco "public" */
    public function store(UploadedFile $file, string $directory, int $maxWidth): string
    {
        $name = Str::random(40);

        // Com GD: reduz o tamanho e regrava a imagem (remove metadados e conteúdo estranho)
        if ($optimized = $this->optimize($file, $maxWidth)) {
            $path = $directory.'/'.$name.'.webp';
            Storage::disk('public')->put($path, $optimized);

            return $path;
        }

        // Sem GD: guarda o arquivo já validado, com nome aleatório e extensão pelo tipo real
        $extension = in_array($file->extension(), ['jpg', 'jpeg', 'png', 'webp'], true) ? $file->extension() : 'jpg';

        return $file->storeAs($directory, $name.'.'.$extension, 'public');
    }

    public function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }

    private function optimize(UploadedFile $file, int $maxWidth): ?string
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagewebp')) {
            return null;
        }

        $data = @file_get_contents($file->getRealPath());
        $image = $data ? @imagecreatefromstring($data) : false;

        if (! $image) {
            return null;
        }

        if (imagesx($image) > $maxWidth) {
            $scaled = imagescale($image, $maxWidth);

            if ($scaled) {
                imagedestroy($image);
                $image = $scaled;
            }
        }

        imagepalettetotruecolor($image);
        imagealphablending($image, false);
        imagesavealpha($image, true);

        ob_start();
        imagewebp($image, null, 82);
        $binary = ob_get_clean();

        imagedestroy($image);

        return $binary ?: null;
    }
}
