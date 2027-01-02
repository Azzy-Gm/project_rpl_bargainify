<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $table = 'product';

    protected $primaryKey = 'prod_id';

    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'seller_id',
        'nama',
        'deskripsi',
        'harga',
        'kondisi',
        'kategori',
        'opsi_nego',
        'sts_prod',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'harga' => 'decimal:2',
            'opsi_nego' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id', 'user_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class, 'prod_id', 'prod_id');
    }

    public function bids(): HasMany
    {
        return $this->hasMany(Bid::class, 'prod_id', 'prod_id');
    }

    public function hasActiveTransaction(): bool
    {
        return Transaction::query()
            ->whereIn('sts_trans', ['unpaid', 'paid'])
            ->whereHas('bid', fn ($query) => $query->where('prod_id', $this->prod_id))
            ->exists();
    }
}
