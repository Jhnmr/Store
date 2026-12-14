<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Http\Response;

/** robots.txt y sitemap.xml generados con las direcciones reales de la tienda. */
class SeoController extends Controller
{
    public function robots(): Response
    {
        $lines = ['User-agent: *'];
        if (app()->environment('production')) {
            foreach (['/admin', '/carrito', '/checkout', '/cuenta', '/pedido', '/cotizar', '/reservar', '/login', '/register', '/forgot-password'] as $path) {
                $lines[] = 'Disallow: '.$path;
            }
            $lines[] = '';
            $lines[] = 'Sitemap: '.route('sitemap');
        } else {
            // Fuera de producción (pruebas, staging) no se indexa nada.
            $lines[] = 'Disallow: /';
        }

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        $urls = [
            ['loc' => route('home'), 'lastmod' => null],
            ['loc' => route('catalog.index'), 'lastmod' => null],
        ];
        foreach (Category::query()->where('active', true)->get(['slug', 'updated_at']) as $category) {
            $urls[] = ['loc' => route('catalog.category', $category), 'lastmod' => $category->updated_at];
        }
        foreach (Product::query()->visible()->get(['id', 'slug', 'category_id', 'updated_at']) as $product) {
            $urls[] = ['loc' => route('catalog.product', $product), 'lastmod' => $product->updated_at];
        }
        foreach (Page::query()->published()->get(['slug', 'updated_at']) as $page) {
            $urls[] = ['loc' => route('pages.show', $page), 'lastmod' => $page->updated_at];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $url) {
            $xml .= '  <url><loc>'.e($url['loc']).'</loc>'.($url['lastmod'] ? '<lastmod>'.$url['lastmod']->toAtomString().'</lastmod>' : '')."</url>\n";
        }
        $xml .= "</urlset>\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
