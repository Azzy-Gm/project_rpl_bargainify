<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Shipment extends Model
{
    protected $table = 'shipments';

    protected $primaryKey = 'spt_id';

    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'trans_id',
        'ekspedisi',
        'alm_tujuan',
        'jadwal_kirim',
        'sts_kirim',
        'bfoto_buy',
        'batas_waktu',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jadwal_kirim' => 'datetime',
            'batas_waktu' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'trans_id', 'trans_id');
    }
}
