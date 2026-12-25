<?php

declare(strict_types=1);

namespace AGC\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One change made by an assistant. Each entry of "changes" holds the field
 * path, its value before and after, and whether it is a new list item.
 */
final class McpChange extends Model
{
    public const UPDATE = 'update';

    public const CREATE = 'create';

    protected $fillable = ['mcp_token_id', 'token_name', 'action', 'content_type', 'content_id', 'content_label', 'changes', 'reverted_at', 'reverted_by'];

    protected $casts = ['changes' => 'array', 'reverted_at' => 'datetime'];

    /** A created article is not undone: it is a draft, and only a person deletes content. */
    public function canBeUndone(): bool
    {
        return $this->action === self::UPDATE && $this->reverted_at === null;
    }
}
