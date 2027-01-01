<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Report extends Model
{
    protected $table = 'reports';

    protected $primaryKey = 'rep_id';

    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'trans_id',
        'pel_id',
        'adm_id',
        'kategori',
        'kronologi',
        'bfoto_laporan',
        'sts_laporan',
        'kep_admin',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'trans_id', 'trans_id');
    }

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pel_id', 'user_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adm_id', 'user_id');
    }
}
