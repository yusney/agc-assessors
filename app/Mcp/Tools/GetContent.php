<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use AGC\Infrastructure\Persistence\Eloquent\Models\SiteSetting;
use App\Mcp\ContentCatalog;
use App\Mcp\ContentType;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Reads one item in the three languages. Use the type and id given by list-content.')]
#[IsReadOnly]
final class GetContent extends Tool
{
    public function handle(Request $request): Response
    {
        $input = $request->validate([
            'type' => ['required', 'string', Rule::in(ContentCatalog::names())],
            'id' => ['required', 'string', 'max:100'],
        ]);

        return $input['type'] === ContentCatalog::SETTING
            ? $this->setting($input['id'])
            : $this->record(ContentCatalog::types()[$input['type']], $input['id']);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'type' => $schema->string()->enum(ContentCatalog::names())->description('Kind of content.')->required(),
            'id' => $schema->string()->description('Id given by list-content.')->required(),
        ];
    }

    private function record(ContentType $type, string $id): Response
    {
        $record = preg_match('/^\d{1,18}$/', $id) === 1 ? $type->model::query()->find((int) $id) : null;

        return $record === null
            ? Response::error('Not found. Use list-content to see the ids.')
            : Response::json($type->summary($record) + ['fields' => $type->read($record)]);
    }

    private function setting(string $id): Response
    {
        $setting = ContentCatalog::settings()[$id] ?? null;
        if ($setting === null) {
            return Response::error('Not found. Use list-content to see the ids.');
        }

        $value = SiteSetting::get($id);
        $fields = ContentType::only(is_array($value) ? $value : ['value' => $value], $setting['fields']);

        return Response::json(['id' => $id, 'label' => $setting['title'], 'fields' => $fields]
            + ($value === null ? ['note' => 'Nothing saved yet: the site shows its built-in texts.'] : []));
    }
}
