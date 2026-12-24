<?php

declare(strict_types=1);

namespace App\Mcp;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/** One kind of content and the only fields an assistant can see. */
final readonly class ContentType
{
    /**
     * @param  class-string<Model>  $model
     * @param  list<string>  $fields  dotted paths, where * is any key: a language or a list position
     * @param  list<string>  $facts  plain columns that identify the item
     */
    public function __construct(
        public string $title,
        public string $model,
        public string $label,
        public array $fields,
        public array $facts,
    ) {}

    /** @return array<string, mixed> */
    public function read(Model $record): array
    {
        $values = [];
        foreach (array_unique(array_map(fn (string $path): string => strtok($path, '.'), $this->fields)) as $attribute) {
            $values[$attribute] = in_array($attribute, $record->translatable ?? [], true)
                ? $record->getTranslations($attribute)
                : $record->getAttribute($attribute);
        }

        return self::only($values, $this->fields);
    }

    /** @return array<string, mixed> */
    public function summary(Model $record): array
    {
        $label = $record->getAttribute($this->label);

        return ['id' => (string) $record->getKey(), 'label' => is_string($label) ? $label : ''] + $record->only($this->facts);
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @param  list<string>  $fields
     * @return array<array-key, mixed>
     */
    public static function only(array $values, array $fields): array
    {
        $patterns = array_map(fn (string $path): string => str_replace('\*', '[^.]+', preg_quote($path, '/')), $fields);
        $allowed = '/^(?:'.implode('|', $patterns).')$/';

        return Arr::undot(array_filter(
            Arr::dot($values),
            fn (mixed $value, string|int $path): bool => preg_match($allowed, (string) $path) === 1,
            ARRAY_FILTER_USE_BOTH,
        ));
    }
}
