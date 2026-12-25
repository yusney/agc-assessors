<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use AGC\Infrastructure\Persistence\Eloquent\Models\McpChange;
use AGC\Infrastructure\Persistence\Eloquent\Models\McpToken;
use App\Mcp\ContentEditor;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Undoes one change of the history and puts back the previous values. Refused if the content changed again later.')]
final class UndoChange extends Tool
{
    public function shouldRegister(McpToken $token): bool
    {
        return (bool) $token->can_write;
    }

    public function handle(Request $request, McpToken $token, ContentEditor $editor): Response
    {
        $input = $request->validate(['change_id' => ['required', 'integer', 'min:1']]);
        $change = McpChange::query()->find($input['change_id']);
        if ($change === null) {
            return Response::error('Not found. Use list-changes to see the ids.');
        }

        $editor->undo($change, $token->name);

        return Response::json(['undone' => $change->id]);
    }

    public function schema(JsonSchema $schema): array
    {
        return ['change_id' => $schema->integer()->description('Id given by update-content or list-changes.')->required()];
    }
}
