<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use AGC\Infrastructure\Persistence\Eloquent\Models\McpToken;
use App\Mcp\ContentCatalog;
use App\Mcp\ContentEditor;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Changes fields of one item on the public site at once. Read it first with get-content. Either every field is saved or none. To add a figure to a stats section or a trust badge, use the next position of the list with the complete item.')]
final class UpdateContent extends Tool
{
    public function shouldRegister(McpToken $token): bool
    {
        return (bool) $token->can_write;
    }

    public function handle(Request $request, McpToken $token, ContentEditor $editor): Response
    {
        $input = $request->validate([
            'type' => ['required', 'string', Rule::in(ContentCatalog::names())],
            'id' => ['required', 'string', 'max:100'],
        ]);
        $changes = $request->get('changes');

        $change = $editor->update($token, $input['type'], $input['id'], is_array($changes) ? $changes : []);

        return Response::json(['change_id' => $change->id, 'changes' => $change->changes]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'type' => $schema->string()->enum(ContentCatalog::names())->description('Kind of content.')->required(),
            'id' => $schema->string()->description('Id given by list-content.')->required(),
            'changes' => $schema->object()->description('New value by field, for example {"title.es": "Hola", "settings.stats.0.value": "+30"}.')->required(),
        ];
    }
}
