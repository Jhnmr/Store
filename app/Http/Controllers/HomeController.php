<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Location;
use App\Models\Product;
use App\Support\StoreLayout;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    /** El inicio se arma con los bloques del editor visual (Mi tienda → Editor visual). */
    public function __invoke(StoreLayout $layout): View
    {
        $blocks = [];
        foreach ($layout->visible('home') as $block) {
            $data = $block['data'] ?? [];
            $items = match ($block['type']) {
                'categories' => Category::query()->active()->whereNull('parent_id')->orderBy('sort')->orderBy('id')->limit((int) ($data['limit'] ?? 6))->get(),
                'products' => $this->products($data['source'] ?? 'featured', (int) ($data['limit'] ?? 8)),
                'locations' => Location::query()->visible()->get(),
                default => null,
            };
            $blocks[] = ['type' => $block['type'], 'data' => $data, 'items' => $items];
        }

        return view('home', ['blocks' => $blocks]);
    }

    private function products(string $source, int $limit)
    {
        $query = fn () => Product::query()->visible()->with(['images', 'variants'])->latest('id')->limit($limit);

        if ($source === 'featured') {
            $featured = $query()->where('featured', true)->get();
            // Si nada está destacado todavía, se muestran los más recientes.
            if ($featured->isNotEmpty()) {
                return $featured;
            }
        }

        return $query()->get();
    }
}
