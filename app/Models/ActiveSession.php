<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * A server-side record of one logged-in session (Telegram-style
 * active sessions). Only the SHA-256 hash of the issued token is
 * stored — never the raw token.
 *
 * A session is "live" when it has not been revoked AND its Sanctum
 * token row still exists AND that token has not expired (Sanctum
 * expiration from config/sanctum.php + the token's own expires_at).
 * Rows without a token link (should not happen for tokens issued
 * through the hooked login/register) fall back to the revoked_at
 * check alone.
 */
class ActiveSession extends Model
{
    protected $fillable = [
        'sessionable_type',
        'sessionable_id',
        'personal_access_token_id',
        'token_hash',
        'device',
        'platform',
        'ip_address',
        'location',
        'user_agent',
        'logged_in_at',
        'last_active_at',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'logged_in_at' => 'datetime',
            'last_active_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function sessionable(): MorphTo
    {
        return $this->morphTo();
    }

    public function accessToken(): BelongsTo
    {
        return $this->belongsTo(PersonalAccessToken::class, 'personal_access_token_id');
    }

    /**
     * Live sessions only: not revoked, token row exists, token not
     * expired (mirrors Sanctum Guard::isValidAccessToken — created_at
     * within config('sanctum.expiration') minutes + expires_at not
     * past). Sessions with no token link are kept (revoked_at is
     * their only signal).
     */
    public function scopeLive(Builder $query): Builder
    {
        $expiration = (int) config('sanctum.expiration', 0);

        return $query->whereNull('revoked_at')
            ->where(function (Builder $q) use ($expiration): void {
                $q->whereNull('personal_access_token_id')
                    ->orWhereHas('accessToken', function (Builder $t) use ($expiration): void {
                        $t->where(function (Builder $w): void {
                            $w->whereNull('expires_at')->orWhere('expires_at', '>', now());
                        });

                        if ($expiration > 0) {
                            $t->where('created_at', '>', now()->subMinutes($expiration));
                        }
                    });
            });
    }

    /** Public shape for the user-side list (no token data, ever). */
    public function toUserArray(bool $isCurrent = false): array
    {
        return [
            'id' => $this->id,
            'device' => $this->device,
            'platform' => $this->platform,
            'ip_address' => $this->ip_address,
            'location' => $this->location,
            'logged_in_at' => $this->logged_in_at?->toIso8601String(),
            'last_active_at' => $this->last_active_at?->toIso8601String(),
            'is_current' => $isCurrent,
        ];
    }
}
