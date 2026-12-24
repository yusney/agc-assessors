<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\ContentCatalog;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Lists the content of one type with the id needed to read it. Without a type, lists the available types.')]
#[IsReadOnly]
final class ListContent extends Tool
{
    private const PER_PAGE = 50;

    public function handle(Request $request): Response
    {
        $input = $request->validate([
            'type' => ['nullable', 'string', Rule::in(ContentCatalog::names())],
            'page' => ['nullable', 'integer', 'min:1', 'max:10000'],
        ]);
        $types = ContentCatalog::types();

        if (! isset($input['type'])) {
            return Response::json(['types' => array_map(fn ($type): string => $type->title, $types) + [ContentCatalog::SETTING => 'Site settings: contact, footer, trust badges, top bar, search engines']]);
        }

        if ($input['type'] === ContentCatalog::SETTING) {
            $settings = ContentCatalog::settings();

            return Response::json(['items' => array_map(fn (string $id): array => ['id' => $id, 'label' => $settings[$id]['title']], array_keys($settings))]);
        }

        $type = $types[$input['type']];
        $page = $type->model::query()->orderBy('id')->paginate(self::PER_PAGE, ['*'], 'page', (int) ($input['page'] ?? 1));

        return Response::json([
            'items' => array_map(fn (Model $record): array => $type->summary($record), $page->items()),
            'page' => $page->currentPage(),
            'pages' => $page->lastPage(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'type' => $schema->string()->enum(ContentCatalog::names())->description('Kind of content.'),
            'page' => $schema->integer()->min(1)->description('Page of results, 50 items each.'),
        ];
    }
}
