<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Transaction extends Model
{
    protected $table = 'transactions';

    protected $primaryKey = 'trans_id';

    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'bid_id',
        'buyer_id',
        'seller_id',
        'no_va',
        'total_byr',
        'batas_byr',
        'sts_trans',
        'wkt_trans',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_byr' => 'decimal:2',
            'batas_byr' => 'datetime',
            'wkt_trans' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function bid(): BelongsTo
    {
        return $this->belongsTo(Bid::class, 'bid_id', 'bid_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id', 'user_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id', 'user_id');
    }

    public function shipment(): HasOne
    {
        return $this->hasOne(Shipment::class, 'trans_id', 'trans_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'trans_id', 'trans_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'trans_id', 'trans_id');
    }
}
