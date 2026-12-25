<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use AGC\Infrastructure\Persistence\Eloquent\Models\McpToken;
use App\Mcp\ContentEditor;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Creates a news article as a draft. It is not public until a person reviews and publishes it in the panel.')]
final class CreateNewsDraft extends Tool
{
    public function shouldRegister(McpToken $token): bool
    {
        return (bool) $token->can_write;
    }

    public function handle(Request $request, McpToken $token, ContentEditor $editor): Response
    {
        $input = $request->validate([
            'title' => ['required', 'array:ca,es,en'],
            'excerpt' => ['nullable', 'array:ca,es,en'],
            'body' => ['required', 'array:ca,es,en'],
        ]);

        $change = $editor->createNewsDraft($token, $input);

        return Response::json(['id' => $change->content_id, 'change_id' => $change->id, 'published' => false]);
    }

    public function schema(JsonSchema $schema): array
    {
        $languages = fn (): array => ['ca' => $schema->string(), 'es' => $schema->string(), 'en' => $schema->string()];

        return [
            'title' => $schema->object($languages())->description('Title by language. Catalan is required.')->required(),
            'excerpt' => $schema->object($languages())->description('Short summary by language, plain text.'),
            'body' => $schema->object($languages())->description('Text by language, in simple HTML: p, h2, h3, ul, ol, strong, em, a.')->required(),
        ];
    }
}
