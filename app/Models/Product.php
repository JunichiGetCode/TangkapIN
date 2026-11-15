<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'products';
    protected $primaryKey = 'product_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'catch_id',
        'price_per_kg',
        'stock_kg',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'price_per_kg' => 'decimal:2',
            'stock_kg' => 'decimal:2',
            'is_published' => 'boolean',
        ];
    }

    /**
     * US-09: hanya produk yang tayang di etalase.
     */
    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }

    public function catchRecord(): BelongsTo
    {
        return $this->belongsTo(CatchRecord::class, 'catch_id', 'catch_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'product_id', 'product_id');
    }
}
