<?php

namespace App\Models;

use App\Services\MediaStorageService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    public const SOURCE_K2D = 'k2d';

    public const SOURCE_L2D = 'l2d';

    public const SOURCE_KA2D = 'ka2d';

    public const SOURCE_CUSTOM = 'custom';

    public const SOURCE_QUICK = 'quick';

    /** @var array<string, string> */
    public const SOURCE_LABELS = [
        self::SOURCE_K2D => 'K2D',
        self::SOURCE_L2D => 'L2D',
        self::SOURCE_KA2D => 'Ka2D',
        self::SOURCE_CUSTOM => 'Custom',
        self::SOURCE_QUICK => 'Quick Upload',
    ];

    protected $fillable = [
        'category_id', 'slug', 'name', 'brand', 'price', 'original_price', 'purchase_price',
        'image', 'images', 'badge', 'badge_variant', 'rating', 'short_description', 'description',
        'sizes', 'colors', 'stock', 'is_featured', 'is_new_arrival', 'is_active', 'is_manual', 'source',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'original_price' => 'decimal:2',
            'purchase_price' => 'decimal:2',
            'rating' => 'decimal:1',
            'images' => 'array',
            'sizes' => 'array',
            'colors' => 'array',
            'stock' => 'integer',
            'is_featured' => 'boolean',
            'is_new_arrival' => 'boolean',
            'is_active' => 'boolean',
            'is_manual' => 'boolean',
        ];
    }

    public static function sourceLabel(?string $source): string
    {
        $key = strtolower(trim((string) $source));

        return self::SOURCE_LABELS[$key] ?? (filled($source) ? strtoupper($key) : '—');
    }

    public function isK2dSource(): bool
    {
        return strtolower((string) $this->source) === self::SOURCE_K2D;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function apiReceivedItem(): HasOne
    {
        return $this->hasOne(ApiReceivedItem::class);
    }

    public function scopeLiveFromApi(Builder $query): Builder
    {
        return $query->whereHas('apiReceivedItem', function (Builder $relation) {
            $relation->where('status', ApiReceivedItem::STATUS_IMPORTED);
        });
    }

    public function scopeOnStorefront(Builder $query): Builder
    {
        return $query->where('is_active', true)->where(function (Builder $builder) {
            $builder->liveFromApi()->orWhere('is_manual', true);
        });
    }

    public function scopeOrderByNewest(Builder $query): Builder
    {
        return $query->orderByRaw(
            'COALESCE(
                (SELECT reviewed_at FROM api_received_items WHERE api_received_items.product_id = products.id AND api_received_items.status = ? LIMIT 1),
                products.created_at
            ) DESC',
            [ApiReceivedItem::STATUS_IMPORTED]
        );
    }

    public function publishedAt(): ?\Illuminate\Support\Carbon
    {
        $reviewedAt = $this->relationLoaded('apiReceivedItem')
            ? $this->apiReceivedItem?->reviewed_at
            : $this->apiReceivedItem()->value('reviewed_at');

        return $reviewedAt ?? $this->created_at;
    }

    public function isManualProduct(): bool
    {
        return (bool) $this->is_manual;
    }

    public function isLiveFromApi(): bool
    {
        return $this->apiReceivedItem()
            ->where('status', ApiReceivedItem::STATUS_IMPORTED)
            ->exists();
    }

    public function imageUrl(): ?string
    {
        return app(\App\Services\MediaStorageService::class)->url($this->image);
    }

    /** @return array<int, string|null> */
    public function imageUrls(): array
    {
        $images = $this->images ?? ($this->image ? [$this->image] : []);
        $media = app(\App\Services\MediaStorageService::class);

        return collect($images)
            ->map(fn ($img) => $media->url($img))
            ->filter()
            ->values()
            ->all();
    }

    public function toCatalogArray(bool $withGallery = true): array
    {
        $image = $this->imageUrl();

        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'brand' => $this->brand,
            'price' => (float) $this->price,
            'original_price' => $this->original_price ? (float) $this->original_price : null,
            'purchase_price' => $this->purchase_price ? (float) $this->purchase_price : null,
            'image' => $image,
            'images' => $withGallery
                ? ($this->imageUrls() ?: ($image ? [$image] : []))
                : ($image ? [$image] : []),
            'badge' => $this->badge,
            'badge_variant' => $this->badge_variant,
            'rating' => (float) $this->rating,
            'category' => $this->category?->name ?? 'Dresses',
            'short_description' => $this->short_description,
            'description' => $this->description,
            'sizes' => $this->normalizedList($this->sizes),
            'colors' => $this->normalizedList($this->colors),
            'stock' => (int) $this->stock,
            'in_stock' => ! $this->is_manual || (int) $this->stock > 0,
            'is_manual' => (bool) $this->is_manual,
            'source' => $this->source,
            'published_at' => $this->publishedAt()?->getTimestamp() ?? 0,
        ];
    }

    /** @return array<int, string> */
    private function normalizedList(?array $values): array
    {
        return array_values(array_filter(
            $values ?? [],
            fn ($value) => trim((string) $value) !== ''
        ));
    }
}
