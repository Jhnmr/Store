<?php

namespace App\Models;

use App\Models\Concerns\HasRevisions;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

#[Fillable(['parent_id', 'name', 'slug', 'description', 'image', 'active', 'sort'])]
class Category extends Model
{
    use HasFactory, HasRevisions, HasTranslations;

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'description' => 'array',
            'active' => 'boolean',
            'sort' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return BelongsTo<Category, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    /** @return HasMany<Category, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('sort')->orderBy('id');
    }

    /** @return HasMany<Product, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** @param  Builder<self>  $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('active', true);
    }

    /**
     * Ids de esta categoría y de todas sus subcategorías (a cualquier profundidad).
     *
     * @return list<int>
     */
    public function selfAndDescendantIds(): array
    {
        $all = self::query()->get(['id', 'parent_id'])->groupBy('parent_id');
        $ids = [];
        $pending = [$this->id];

        while ($pending !== []) {
            $id = array_shift($pending);
            $ids[] = $id;
            foreach ($all->get($id, collect()) as $child) {
                $pending[] = $child->id;
            }
        }

        return $ids;
    }

    /**
     * Todas las categorías en orden de árbol, con su profundidad, para listas y selectores.
     *
     * @return Collection<int, array{category: Category, depth: int}>
     */
    public static function tree(bool $onlyActive = false): Collection
    {
        $all = self::query()
            ->when($onlyActive, fn ($query) => $query->active())
            ->orderBy('sort')->orderBy('id')->get()
            ->groupBy(fn (Category $category) => $category->parent_id ?? 0);

        $rows = collect();
        $walk = function (int $parentId, int $depth) use (&$walk, $all, $rows) {
            foreach ($all->get($parentId, collect()) as $category) {
                $rows->push(['category' => $category, 'depth' => $depth]);
                $walk($category->id, $depth + 1);
            }
        };
        $walk(0, 0);

        return $rows;
    }

    /** @return list<Category> Desde la raíz hasta esta categoría. */
    public function breadcrumb(): array
    {
        $trail = [];
        $node = $this;
        $guard = 0;
        while ($node !== null && $guard++ < 20) {
            array_unshift($trail, $node);
            $node = $node->parent;
        }

        return $trail;
    }

    /** @return list<string> Sin la imagen: los archivos no se versionan. */
    public function revisionFields(): array
    {
        return ['parent_id', 'name', 'slug', 'description', 'active', 'sort'];
    }
}
