<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class Category extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'description',
        'icon_class',
        'icon_name',
        'sort_order',
        'is_featured',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    public function childrenRecursive(): HasMany
    {
        return $this->children()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->with('childrenRecursive');
    }

    /**
     * Build ordered ancestor chain from root down to immediate parent without N+1 loops
     * when categories are queried or via single lightweight lookup.
     *
     * @return Collection<int, Category>
     */
    public function ancestors(): Collection
    {
        $allById = static::query()
            ->select(['id', 'parent_id', 'name', 'slug', 'icon_class'])
            ->get()
            ->keyBy('id');

        $chain = collect();
        $visited = [$this->id => true];
        $currentParentId = $this->parent_id;

        while ($currentParentId !== null && isset($allById[$currentParentId]) && ! isset($visited[$currentParentId])) {
            $parent = $allById[$currentParentId];
            $chain->prepend($parent);
            $visited[$currentParentId] = true;
            $currentParentId = $parent->parent_id;
        }

        return $chain;
    }

    /**
     * Return this category's ID plus all active descendant category IDs using a single query.
     *
     * @return list<int>
     */
    public function descendantIds(): array
    {
        $childrenByParent = static::query()
            ->where('is_active', true)
            ->select(['id', 'parent_id'])
            ->get()
            ->groupBy('parent_id');

        $ids = [(int) $this->id];
        $queue = [(int) $this->id];
        $seen = [(int) $this->id => true];

        while ($queue !== []) {
            $current = array_shift($queue);
            foreach ($childrenByParent->get($current, []) as $child) {
                $childId = (int) $child->id;
                if (! isset($seen[$childId])) {
                    $seen[$childId] = true;
                    $ids[] = $childId;
                    $queue[] = $childId;
                }
            }
        }

        return $ids;
    }

    public function primaryBusinesses(): HasMany
    {
        return $this->hasMany(Business::class, 'primary_category_id');
    }

    public function businesses(): BelongsToMany
    {
        return $this->belongsToMany(Business::class, 'business_category')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopeRoot(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }
}
