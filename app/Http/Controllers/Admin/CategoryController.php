<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Language;
use App\Services\Catalog\ImageUploader;
use App\Support\ActivityLogger;
use App\Support\Slugger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories.index', [
            'tree' => Category::tree(),
            'counts' => Category::query()->withCount('products')->pluck('products_count', 'id'),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Category(['active' => true]));
    }

    public function store(Request $request, ImageUploader $images, ActivityLogger $logger): RedirectResponse
    {
        $category = new Category;
        $this->save($request, $category, $images);
        $logger->log('category.created', "Categoría {$category->slug} creada", $category);

        return to_route('admin.categories.index')->with('status', __('Categoría guardada.'));
    }

    public function edit(Category $category): View
    {
        return $this->form($category);
    }

    public function update(Request $request, Category $category, ImageUploader $images, ActivityLogger $logger): RedirectResponse
    {
        $this->save($request, $category, $images);
        $logger->log('category.updated', "Categoría {$category->slug} actualizada", $category);

        return to_route('admin.categories.index')->with('status', __('Categoría guardada.'));
    }

    public function destroy(Category $category, ImageUploader $images, ActivityLogger $logger): RedirectResponse
    {
        if ($category->children()->exists() || $category->products()->withTrashed()->exists()) {
            return back()->withErrors(['category' => __('Solo se puede eliminar una categoría sin subcategorías ni productos. Puedes desactivarla.')]);
        }

        $images->delete($category->image);
        $logger->log('category.deleted', "Categoría {$category->slug} eliminada", properties: ['name' => $category->name]);
        $category->delete();

        return to_route('admin.categories.index')->with('status', __('Categoría eliminada.'));
    }

    private function form(Category $category): View
    {
        $excluded = $category->exists ? $category->selfAndDescendantIds() : [];

        return view('admin.categories.form', [
            'category' => $category,
            'languages' => Language::query()->orderBy('sort')->get(),
            'parents' => Category::tree()->reject(fn ($row) => in_array($row['category']->id, $excluded, true)),
        ]);
    }

    private function save(Request $request, Category $category, ImageUploader $images): void
    {
        $fallback = config('app.fallback_locale');
        $excluded = $category->exists ? $category->selfAndDescendantIds() : [];

        $data = $request->validate([
            'name' => ['required', 'array'],
            'name.'.$fallback => ['required', 'string', 'max:100'],
            'name.*' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'array'],
            'description.*' => ['nullable', 'string', 'max:2000'],
            'parent_id' => ['nullable', 'integer', Rule::exists('categories', 'id'), Rule::notIn($excluded)],
            'sort' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
        ]);

        $category->fill([
            'name' => array_filter($data['name']),
            'description' => array_filter($data['description'] ?? []) ?: null,
            'parent_id' => $data['parent_id'] ?? null,
            'sort' => $data['sort'] ?? 0,
            'active' => $request->boolean('active'),
        ]);

        if (! $category->exists || $category->isDirty('name')) {
            $category->slug = Slugger::unique(Category::class, $data['name'][$fallback], $category->id);
        }

        if ($request->boolean('remove_image')) {
            $images->delete($category->image);
            $category->image = null;
        }

        if ($request->hasFile('image')) {
            $images->delete($category->image);
            $category->image = $images->store($request->file('image'), 'categories', 1200);
        }

        $category->save();
    }
}
