<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\StoreSetting;
use App\Services\StoreHours;

class MenuController extends Controller
{
    public function index(StoreHours $hours)
    {
        $categories = Category::active()
            ->orderBy('sort_order')
            ->with(['products' => fn ($query) => $query->available()->orderBy('name')])
            ->get()
            ->filter(fn ($category) => $category->products->isNotEmpty());

        return view('welcome', [
            'categories' => $categories,
            'settings' => StoreSetting::current(),
            'storeStatus' => $hours->status(),
            'weekly' => $hours->weekly(),
            'specials' => $hours->upcomingSpecials(),
        ]);
    }
}
