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

    /**
     * Return all evidence image URLs as a normalized array (supports both JSON array and legacy single path).
     *
     * @return list<string>
     */
    public function getEvidenceUrlsAttribute(): array
    {
        $raw = $this->bfoto_laporan;

        if (! is_string($raw) || trim($raw) === '') {
            return [];
        }

        $trimmed = trim($raw);
        $paths = [];

        if (str_starts_with($trimmed, '[')) {
            $decoded = json_decode($trimmed, true);
            if (is_array($decoded)) {
                $paths = array_values(array_filter($decoded, fn ($item): bool => is_string($item) && trim($item) !== ''));
            }
        } else {
            $paths = [$trimmed];
        }

        return array_values(array_map(function (string $item): string {
            $path = ltrim($item, '/');

            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                return $path;
            }

            if (str_starts_with($path, 'uploads/')) {
                return asset($path);
            }

            $normalized = ltrim((string) preg_replace('#^storage/#', '', $path), '/');

            return asset('storage/'.$normalized);
        }, $paths));
    }
}
