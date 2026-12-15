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
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'type', 'service_mode', 'duration_minutes', 'category_id', 'name', 'slug', 'short_description', 'description', 'price',
    'compare_at_price', 'brand', 'weight_grams', 'track_inventory', 'active', 'featured',
])]
class Product extends Model
{
    use HasFactory, HasRevisions, HasTranslations, SoftDeletes;

    public const TYPE_PHYSICAL = 'physical';

    public const TYPE_SERVICE = 'service';

    /** Cómo se contrata un servicio. */
    public const SERVICE_MODES = [
        'quote' => 'Solo cotización',
        'booking' => 'Solo reserva de fecha y hora',
        'both' => 'Cotización y reserva',
    ];

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'short_description' => 'array',
            'description' => 'array',
            'price' => 'decimal:2',
            'compare_at_price' => 'decimal:2',
            'weight_grams' => 'integer',
            'duration_minutes' => 'integer',
            'track_inventory' => 'boolean',
            'active' => 'boolean',
            'featured' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return HasMany<ProductImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort')->orderBy('id');
    }

    /** @return HasMany<ProductOption, $this> */
    public function options(): HasMany
    {
        return $this->hasMany(ProductOption::class)->orderBy('sort')->orderBy('id');
    }

    /** @return HasMany<ProductReview, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    /** @return HasMany<ProductVariant, $this> */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort')->orderBy('id');
    }

    /** @param  Builder<self>  $query */
    public function scopeVisible(Builder $query): void
    {
        $query->where('active', true)->whereHas('category', fn ($query) => $query->where('active', true));
    }

    public function coverImage(): ?ProductImage
    {
        return $this->relationLoaded('images') ? $this->images->first() : $this->images()->first();
    }

    /** Stock total de las variantes activas. */
    public function totalStock(): int
    {
        $variants = $this->relationLoaded('variants') ? $this->variants : $this->variants()->get();

        return (int) $variants->where('active', true)->sum('stock');
    }

    public function isAvailable(): bool
    {
        return ! $this->track_inventory || $this->totalStock() > 0;
    }

    public function isService(): bool
    {
        return $this->type === self::TYPE_SERVICE;
    }

    public function acceptsQuotes(): bool
    {
        return $this->isService() && in_array($this->service_mode ?? 'quote', ['quote', 'both'], true);
    }

    public function acceptsBookings(): bool
    {
        return $this->isService() && in_array($this->service_mode, ['booking', 'both'], true) && $this->duration_minutes > 0;
    }

    public function hasDiscount(): bool
    {
        return $this->compare_at_price !== null && (float) $this->compare_at_price > (float) $this->price;
    }

    /** @return list<string> */
    public function revisionFields(): array
    {
        return ['type', 'service_mode', 'duration_minutes', 'category_id', 'name', 'slug', 'short_description', 'description', 'price',
            'compare_at_price', 'brand', 'weight_grams', 'track_inventory', 'active', 'featured'];
    }
}
