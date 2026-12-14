<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryMovement;
use App\Models\ProductVariant;
use App\Services\Catalog\InsufficientStockException;
use App\Services\Catalog\InventoryService;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InventoryController extends Controller
{
    public function index(Request $request, Settings $settings): View
    {
        $threshold = (int) $settings->get('inventory.low_stock_threshold', 3);
        $search = trim((string) $request->query('q'));
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
        $lowOnly = $request->boolean('bajo');

        $variants = ProductVariant::query()
            ->with(['product', 'optionValues'])
            ->whereHas('product', fn ($query) => $query->where('track_inventory', true))
            ->where('active', true)
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('sku', 'like', $like)
                ->orWhereHas('product', fn ($query) => $query->whereJsonLike('name', $like))))
            ->when($lowOnly, fn ($query) => $query->where('stock', '<=', $threshold))
            ->orderBy('stock')
            ->paginate(30)
            ->withQueryString();

        return view('admin.inventory.index', compact('variants', 'threshold', 'search', 'lowOnly'));
    }

    public function show(ProductVariant $variant): View
    {
        return view('admin.inventory.show', [
            'variant' => $variant->load(['product', 'optionValues']),
            'movements' => $variant->movements()->with('user')->paginate(30),
            'reasons' => InventoryMovement::REASONS,
        ]);
    }

    public function store(Request $request, ProductVariant $variant, InventoryService $inventory): RedirectResponse
    {
        $data = $request->validate([
            'mode' => ['required', 'in:sumar,restar,fijar'],
            'quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            // "Venta" y "Pedido cancelado" los registran los pedidos, no los ajustes manuales.
            'reason' => ['required', Rule::in(array_diff(array_keys(InventoryMovement::REASONS), ['sale', 'order_cancelled']))],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            match ($data['mode']) {
                'fijar' => $inventory->setTo($variant, (int) $data['quantity'], $data['reason'], $data['note'] ?? null, $request->user()),
                'sumar' => $data['quantity'] > 0 ? $inventory->adjust($variant, (int) $data['quantity'], $data['reason'], $data['note'] ?? null, $request->user()) : null,
                'restar' => $data['quantity'] > 0 ? $inventory->adjust($variant, -(int) $data['quantity'], $data['reason'], $data['note'] ?? null, $request->user()) : null,
            };
        } catch (InsufficientStockException) {
            return back()->withErrors(['quantity' => __('No hay suficiente stock para restar esa cantidad.')])->withInput();
        }

        return to_route('admin.inventory.show', $variant)->with('status', __('Inventario actualizado.'));
    }
}
