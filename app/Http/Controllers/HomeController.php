<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $featured = Product::query()->visible()->where('featured', true)
            ->with(['images', 'variants'])->latest('id')->limit(8)->get();

        // Si nada está destacado todavía, se muestran los más recientes.
        if ($featured->isEmpty()) {
            $featured = Product::query()->visible()->with(['images', 'variants'])->latest('id')->limit(8)->get();
        }

        return view('home', [
            'featured' => $featured,
            'categories' => Category::query()->active()->whereNull('parent_id')->orderBy('sort')->orderBy('id')->limit(6)->get(),
        ]);
    }
}
