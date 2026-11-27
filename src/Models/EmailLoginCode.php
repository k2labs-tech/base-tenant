<?php

declare(strict_types=1);

namespace Base\Tenant\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One code mailed to a person, good until it is used, expires or runs out of
 * attempts.
 *
 * @property string $code
 * @property int $attempts
 */
class EmailLoginCode extends Model
{
    public const PURPOSE_LOGIN = 'login';

    public const PURPOSE_SECOND_FACTOR = 'second_factor';

    protected $guarded = ['id'];

    protected $hidden = ['code'];

    protected $casts = [
        'attempts' => 'integer',
        'expires_at' => 'datetime',
        'consumed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('base-tenant.models.user', User::class));
    }

    /**
     * Still worth checking: not spent, not expired, attempts left.
     *
     * @param  Builder<EmailLoginCode>  $query
     */
    public function scopeUsable(Builder $query, int $maxAttempts): void
    {
        $query->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->where('attempts', '<', $maxAttempts);
    }

    /**
     * Keyed with the application key and the user, so a leaked table cannot be
     * reversed by hashing the million possible codes once.
     */
    public static function fingerprint(string $code, string $userId): string
    {
        return hash_hmac('sha256', "{$userId}|{$code}", (string) config('app.key'));
    }
}
