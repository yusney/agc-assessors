<?php

declare(strict_types=1);

namespace App\Mcp;

use AGC\Infrastructure\Persistence\Eloquent\Models\McpChange;
use AGC\Infrastructure\Persistence\Eloquent\Models\McpToken;
use AGC\Infrastructure\Persistence\Eloquent\Models\NewsModel;
use AGC\Infrastructure\Persistence\Eloquent\Models\SiteSetting;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Every write of an assistant goes through here and leaves a history entry. */
final class ContentEditor
{
    private const MAX_CHANGES = 100;

    /** @param  array<array-key, mixed>  $changes  new value by field path */
    public function update(McpToken $token, string $type, string $id, array $changes): McpChange
    {
        $this->authorize($token);
        if ($changes === [] || count($changes) > self::MAX_CHANGES) {
            FieldRules::fail('changes', 'must have between 1 and '.self::MAX_CHANGES.' fields.');
        }

        return DB::transaction(function () use ($token, $type, $id, $changes): McpChange {
            [$record, $values, $fields, $label] = $this->load($type, $id);
            $history = [];

            foreach ($changes as $path => $value) {
                $path = (string) $path;
                if ($this->isNewItem($type, $id, $values, $path)) {
                    $item = $this->newItem($type, $id, $path, $value);
                    Arr::set($values, $path, $item);
                    $history[] = ['path' => $path, 'before' => null, 'after' => $item, 'added' => true];

                    continue;
                }

                if (! ContentType::matches($path, $fields) || ContentType::matches($path, ContentCatalog::READ_ONLY)) {
                    FieldRules::fail($path, 'cannot be changed. Use get-content to see the fields.');
                }
                $this->assertListItemExists($values, $path);
                $this->assertSameShape($values, $path);

                $before = Arr::get($values, $path);
                $after = FieldRules::clean($type, $id, $path, $value);
                if (self::same($before, $after)) {
                    continue;
                }
                Arr::set($values, $path, $after);
                $history[] = ['path' => $path, 'before' => $before, 'after' => $after, 'added' => false];
            }

            if ($history === []) {
                FieldRules::fail('changes', 'nothing to change: the content already has these values.');
            }
            $this->save($record, $id, $values, array_column($history, 'path'));

            return $this->remember($token, McpChange::UPDATE, $type, $id, $label, $history);
        });
    }

    /** @param  array<string, array<string, string>>  $texts  title, excerpt and body by language */
    public function createNewsDraft(McpToken $token, array $texts): McpChange
    {
        $this->authorize($token);
        // The three columns are required, even without a text.
        $attributes = ['title' => [], 'excerpt' => [], 'body' => []];
        foreach (['title', 'excerpt', 'body'] as $field) {
            foreach ($texts[$field] ?? [] as $locale => $text) {
                $attributes[$field][$locale] = FieldRules::clean('news', '', "{$field}.{$locale}", $text);
            }
        }
        ($attributes['title']['ca'] ?? '') !== '' || FieldRules::fail('title.ca', 'cannot be empty.');

        return DB::transaction(function () use ($token, $attributes): McpChange {
            $base = Str::limit(Str::slug($attributes['title']['ca']) ?: 'noticia', 200, '');
            $slug = $base;
            for ($i = 2; NewsModel::withTrashed()->where('slug', $slug)->exists(); $i++) {
                $slug = "{$base}-{$i}";
            }
            $article = NewsModel::create([...$attributes, 'slug' => $slug, 'published' => false]);

            return $this->remember($token, McpChange::CREATE, 'news', (string) $article->getKey(), $attributes['title']['ca'], []);
        });
    }

    /** Puts back the previous values, unless someone changed them later. */
    public function undo(McpChange $change, string $by): void
    {
        DB::transaction(function () use ($change, $by): void {
            $change = McpChange::query()->lockForUpdate()->findOrFail($change->getKey());
            if (! $change->canBeUndone()) {
                FieldRules::fail('change', $change->action === McpChange::CREATE
                    ? 'a new article is a draft; a person can delete it in the panel.'
                    : 'it was already undone.');
            }

            [$record, $values] = $this->load($change->content_type, $change->content_id);

            foreach (array_reverse($change->changes) as $entry) {
                $path = $entry['path'];
                if (! self::same(Arr::get($values, $path), $entry['after'])) {
                    FieldRules::fail($path, 'was changed again later, so it cannot be undone.');
                }
                if ($entry['added'] && ! $this->isLastItem($values, $path)) {
                    FieldRules::fail($path, 'other items were added later, so it cannot be undone.');
                }
                if ($path === 'published' && $entry['before'] === true && $record->updated_at?->gt($change->created_at)) {
                    FieldRules::fail($path, 'the content was edited later, so only a person can publish it again, in the panel.');
                }
                $entry['added'] || $entry['before'] === null
                    ? Arr::forget($values, $path)
                    : Arr::set($values, $path, $entry['before']);
            }

            $this->save($record, $change->content_id, $values, array_column($change->changes, 'path'));
            $change->update(['reverted_at' => now(), 'reverted_by' => $by]);
        });
    }

    private function authorize(McpToken $token): void
    {
        if (! $token->can_write) {
            throw new AuthorizationException('This token can only read.');
        }
    }

    /** @return array{Model, array<array-key, mixed>, list<string>, string} */
    private function load(string $type, string $id): array
    {
        if ($type === ContentCatalog::SETTING) {
            $setting = ContentCatalog::settings()[$id] ?? FieldRules::fail('id', 'not found.');
            $isText = $setting['fields'] === ['value'];
            $record = SiteSetting::query()->where('key', $id)->lockForUpdate()->first();
            if ($record === null && ! $isText) {
                FieldRules::fail('id', 'nothing is saved yet: a person must save it once in the panel.');
            }
            $record ??= new SiteSetting(['key' => $id]);

            return [$record, $isText ? ['value' => $record->value] : (array) $record->value, $setting['fields'], $setting['title']];
        }

        $definition = ContentCatalog::types()[$type] ?? FieldRules::fail('type', 'not found.');
        $record = preg_match('/^\d{1,18}$/D', $id) === 1 ? $definition->model::query()->lockForUpdate()->find((int) $id) : null;
        $record ?? FieldRules::fail('id', 'not found.');

        return [$record, $definition->values($record), $definition->fields, $definition->summary($record)['label'] ?: $definition->title];
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @param  list<string>  $paths
     */
    private function save(Model $record, string $id, array $values, array $paths): void
    {
        if ($record instanceof SiteSetting) {
            $record->value = array_key_exists($id, ContentCatalog::settings()) && ContentCatalog::settings()[$id]['fields'] === ['value']
                ? ($values['value'] ?? null)
                : $values;
            // Undoing the first text of a setting leaves it as it was: not saved.
            $record->value === null ? $record->delete() : $record->save();

            return;
        }

        foreach (array_unique(array_map(fn (string $path): string => explode('.', $path)[0], $paths)) as $attribute) {
            in_array($attribute, $record->translatable ?? [], true)
                ? $record->replaceTranslations($attribute, $values[$attribute] ?? [])
                : $record->setAttribute($attribute, $values[$attribute] ?? null);
        }
        $record->save();
    }

    /** @param  list<array{path: string, before: mixed, after: mixed, added: bool}>  $changes */
    private function remember(McpToken $token, string $action, string $type, string $id, string $label, array $changes): McpChange
    {
        return McpChange::create([
            'mcp_token_id' => $token->getKey(),
            'token_name' => $token->name,
            'action' => $action,
            'content_type' => $type,
            'content_id' => $id,
            'content_label' => Str::limit($label, 200),
            'changes' => $changes,
        ]);
    }

    /** @param  array<array-key, mixed>  $values */
    private function isNewItem(string $type, string $id, array $values, string $path): bool
    {
        [$list, $index] = self::split($path);
        if (! isset($this->appendable($type, $id)[$list])) {
            return false;
        }
        // Only a statistics section has that list; the others must not get one.
        $items = $list === '' ? $values : Arr::get($values, $list);

        return is_array($items) && array_is_list($items) && $index === (string) count($items);
    }

    /** @return array<string, mixed> */
    private function newItem(string $type, string $id, string $path, mixed $value): array
    {
        [$list, $index] = self::split($path);
        $fields = $this->appendable($type, $id)[$list];
        $given = is_array($value) ? Arr::dot($value) : [];
        if (array_diff($fields, array_keys($given)) !== [] || array_diff(array_keys($given), $fields) !== []) {
            FieldRules::fail($path, 'a new item needs exactly these fields: '.implode(', ', $fields).'.');
        }

        $item = [];
        foreach ($fields as $field) {
            Arr::set($item, $field, FieldRules::clean($type, $id, "{$path}.{$field}", $given[$field]));
        }

        return $id === 'trust_bar'
            ? $item + ['icon' => 'verified', 'image_media_id' => null, 'url' => '', 'is_active' => true, 'sort_order' => (int) $index + 1]
            : $item;
    }

    /** @return array<string, list<string>> */
    private function appendable(string $type, string $id): array
    {
        return ContentCatalog::APPENDABLE[$type === ContentCatalog::SETTING ? $id : $type] ?? [];
    }

    /** @param  array<array-key, mixed>  $values */
    private function isLastItem(array $values, string $path): bool
    {
        [$list, $index] = self::split($path);
        $items = $list === '' ? $values : Arr::get($values, $list, []);

        return is_array($items) && $index === (string) (count($items) - 1);
    }

    /**
     * Writing to a missing position would create a broken item.
     *
     * @param  array<array-key, mixed>  $values
     */
    private function assertListItemExists(array $values, string $path): void
    {
        $segments = explode('.', $path);
        foreach ($segments as $i => $segment) {
            if (ctype_digit($segment) && ! Arr::has($values, implode('.', array_slice($segments, 0, $i + 1)))) {
                FieldRules::fail($path, 'this list has no such item.');
            }
        }
    }

    /**
     * Old settings may hold one text where newer ones hold one per language.
     * Writing the other form would lose the rest.
     *
     * @param  array<array-key, mixed>  $values
     */
    private function assertSameShape(array $values, string $path): void
    {
        is_array(Arr::get($values, $path)) && FieldRules::fail($path, 'has one text per language, for example '.$path.'.es.');

        $parent = self::split($path)[0];
        if ($parent !== '' && ! is_array(Arr::get($values, $parent) ?? [])) {
            FieldRules::fail($path, "is a single text for every language: use {$parent}.");
        }
    }

    /** @return array{string, string} the list and the position in it */
    private static function split(string $path): array
    {
        $dot = strrpos($path, '.');

        return $dot === false ? ['', $path] : [substr($path, 0, $dot), substr($path, $dot + 1)];
    }

    /** Models drop empty texts, so an empty one and a missing one are the same. */
    private static function same(mixed $a, mixed $b): bool
    {
        // The database does not keep the order of the keys.
        $normalize = fn (mixed $value): mixed => is_array($value) ? Arr::sortRecursive($value) : ($value ?? '');

        return $normalize($a) === $normalize($b);
    }
}
