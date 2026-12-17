<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\BrandImageStore;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer', 'exists:categories,id'],
            'status' => ['nullable', 'in:available,unavailable'],
            'image' => ['nullable', 'in:with,without'],
            'sort' => ['nullable', 'in:name_asc,name_desc,price_asc,price_desc,recent'],
            'view' => ['nullable', 'in:grid,list'],
        ]);

        $search = trim($filters['search'] ?? '');
        $categoryId = (int) ($filters['category'] ?? 0);
        $status = $filters['status'] ?? '';
        $image = $filters['image'] ?? '';
        $sort = $filters['sort'] ?? 'name_asc';
        $view = $filters['view'] ?? 'grid';

        $query = Product::query()
            ->with('category');

        // Pesquisa por nome ou descrição
        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%');
            });
        }

        // Filtro por categoria
        if ($categoryId > 0) {
            $query->where('category_id', $categoryId);
        }

        // Filtro por disponibilidade
        if ($status === 'available') {
            $query->where('is_available', true);
        }

        if ($status === 'unavailable') {
            $query->where('is_available', false);
        }

        // Filtro por fotografia
        if ($image === 'without') {
            $query->where(function ($query) {
                $query->whereNull('image_path')
                    ->orWhere('image_path', '');
            });
        }

        if ($image === 'with') {
            $query->whereNotNull('image_path')
                ->where('image_path', '!=', '');
        }

        // Ordenação dos produtos
        match ($sort) {
            'name_desc' => $query->orderByDesc('name'),
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'recent' => $query->orderByDesc('created_at'),
            default => $query->orderBy('name'),
        };

        // Paginação
        $products = $query
            ->orderBy('id')
            ->paginate(12)
            ->withQueryString();

        // Categorias
        $categories = Category::orderBy('sort_order')
            ->orderBy('name')
            ->get();

        // Indicadores gerais do catálogo
        $stats = [
            'total' => Product::count(),

            'available' => Product::where(
                'is_available',
                true
            )->count(),

            'unavailable' => Product::where(
                'is_available',
                false
            )->count(),

            'without_image' => Product::where(function ($query) {
                $query->whereNull('image_path')
                    ->orWhere('image_path', '');
            })->count(),
        ];

        return view('admin.products.index', compact(
            'products',
            'categories',
            'stats',
            'search',
            'categoryId',
            'status',
            'image',
            'sort',
            'view'
        ));
    }

    public function create()
    {
        $categories = Category::orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.products.create', compact('categories'));
    }

    public function store(
        StoreProductRequest $request,
        BrandImageStore $images
    ) {
        $data = Arr::except($request->validated(), ['image']);
        $newImage = null;

        try {
            if ($request->hasFile('image')) {
                $newImage = $images->store(
                    $request->file('image'),
                    'products',
                    1000
                );

                if (! $newImage) {
                    throw new \RuntimeException('Falha ao armazenar a imagem.');
                }

                $data['image_path'] = $newImage;
            }

            Product::create($data);
        } catch (\Throwable $exception) {
            if ($newImage) {
                $images->delete($newImage);
            }

            throw $exception;
        }

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Produto cadastrado com sucesso!');
    }

    public function edit(Product $product)
    {
        $categories = Category::orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.products.edit', compact(
            'product',
            'categories'
        ));
    }

    public function update(
        UpdateProductRequest $request,
        Product $product,
        BrandImageStore $images
    ) {
        $data = Arr::except(
            $request->validated(),
            ['image', 'remove_image']
        );

        $oldImage = $product->image_path;
        $newImage = null;
        $replaceImage = false;

        try {
            if ($request->hasFile('image')) {
                $newImage = $images->store(
                    $request->file('image'),
                    'products',
                    1000
                );

                if (! $newImage) {
                    throw new \RuntimeException('Falha ao armazenar a imagem.');
                }

                $data['image_path'] = $newImage;
                $replaceImage = true;
            } elseif ($request->boolean('remove_image')) {
                $data['image_path'] = null;
                $replaceImage = true;
            }

            $product->update($data);
        } catch (\Throwable $exception) {
            if ($newImage) {
                $images->delete($newImage);
            }

            throw $exception;
        }

        if (
            $replaceImage &&
            $oldImage &&
            $oldImage !== $newImage &&
            str_starts_with($oldImage, 'products/') &&
            ! Product::where('image_path', $oldImage)->exists()
        ) {
            $images->delete($oldImage);
        }

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Produto atualizado com sucesso!');
    }

    public function toggle(Product $product)
    {
        $product->update([
            'is_available' => ! $product->is_available,
        ]);

        return back()->with(
            'success',
            $product->is_available
                ? 'Produto disponibilizado no cardápio.'
                : 'Produto desativado no cardápio.'
        );
    }
}
