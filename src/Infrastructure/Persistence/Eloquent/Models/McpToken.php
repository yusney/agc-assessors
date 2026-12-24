<?php

declare(strict_types=1);

namespace AGC\Infrastructure\Persistence\Eloquent\Models;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** Access of one AI assistant to the content server. Only the hash is stored. */
final class McpToken extends Model
{
    private const PREFIX = 'agc_';

    protected $fillable = ['name', 'can_write', 'expires_at'];

    protected $hidden = ['token_hash'];

    protected $casts = [
        'can_write' => 'boolean',
        'expires_at' => 'datetime',
        'last_used_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    /** @return array{self, string} the token and its plain text, which cannot be read again */
    public static function issue(User $user, string $name, CarbonInterface $expiresAt, bool $canWrite = false): array
    {
        $plain = self::PREFIX.Str::random(48);

        $token = new self(['name' => $name, 'can_write' => $canWrite, 'expires_at' => $expiresAt]);
        $token->user()->associate($user);
        $token->token_hash = hash('sha256', $plain);
        $token->save();

        return [$token, $plain];
    }

    public static function findUsable(string $plain): ?self
    {
        $token = self::query()->with('user')->where('token_hash', hash('sha256', $plain))->first();

        return $token?->isUsable() ? $token : null;
    }

    /** A token never outlives the administrator role of the person who created it. */
    public function isUsable(): bool
    {
        return $this->revoked_at === null
            && $this->expires_at->isFuture()
            && $this->user?->hasRole('super_admin') === true;
    }

    public function revoke(): void
    {
        $this->revoked_at ??= now();
        $this->save();
    }

    public function markUsed(): void
    {
        if ($this->last_used_at === null || $this->last_used_at->lt(now()->subMinute())) {
            $this->forceFill(['last_used_at' => now()])->saveQuietly();
        }
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
