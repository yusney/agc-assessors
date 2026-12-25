<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use AGC\Infrastructure\Persistence\Eloquent\Models\McpChange;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Lists the last 20 changes made by assistants, newest first, with the values before and after.')]
#[IsReadOnly]
final class ListChanges extends Tool
{
    public function handle(Request $request): Response
    {
        return Response::json(['changes' => McpChange::query()->latest('id')->limit(20)->get()->map(fn (McpChange $change): array => [
            'id' => $change->id,
            'date' => $change->created_at?->toIso8601String(),
            'made_with' => $change->token_name,
            'action' => $change->action,
            'type' => $change->content_type,
            'content_id' => $change->content_id,
            'label' => $change->content_label,
            'changes' => $change->changes,
            'undone' => $change->reverted_at !== null,
        ])->all()]);
    }
}
