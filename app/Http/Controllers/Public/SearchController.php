<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class SearchController extends Controller
{
    private const PER_PAGE = 10;

    private const MAX_PAGE = 10_000;

    public function __invoke(Request $request): View
    {
        $query = $request->query('q');
        // PostgreSQL rejects NUL bytes and invalid UTF-8.
        $query = is_string($query) ? trim(str_replace("\0", '', mb_scrub($query))) : '';
        $locale = app()->getLocale();
        $langConf = match ($locale) {
            'ca' => 'catalan',
            'es' => 'spanish',
            default => 'english',
        };

        $results = new Collection;
        $paginator = null;

        if (mb_strlen($query) >= 3) {
            $page = min(self::MAX_PAGE, max(1, (int) $request->query('page', 1)));
            $offset = ($page - 1) * self::PER_PAGE;

            $sources = [
                $this->sourceSql('news', 'news_articles', ['title', 'excerpt', 'body'], 'published = true AND deleted_at IS NULL', $locale, $langConf),
                $this->sourceSql('service', 'services', ['name', 'description'], 'active = true', $locale, $langConf),
                $this->sourceSql('page', 'pages', ['title', 'content'], 'published = true AND deleted_at IS NULL', $locale, $langConf),
            ];
            $unionSql = implode(' UNION ALL ', $sources);

            // Each source needs 3 bindings: ts_headline query, ts_rank query, WHERE @@ query
            $bindings = array_fill(0, count($sources) * 3, $query);

            $total = DB::selectOne(
                "SELECT COUNT(*) AS total FROM ({$unionSql}) AS combined",
                $bindings
            )?->total ?? 0;

            $rows = DB::select(
                "{$unionSql} ORDER BY rank DESC LIMIT ? OFFSET ?",
                array_merge($bindings, [self::PER_PAGE, $offset])
            );

            $results = new Collection($rows);
            $paginator = new LengthAwarePaginator(
                $results,
                (int) $total,
                self::PER_PAGE,
                $page,
                ['path' => $request->url(), 'query' => ['q' => $query]]
            );
        }

        return view('public.search.index', [
            'results' => $results,
            'query' => $query,
            'paginator' => $paginator,
        ]);
    }

    /**
     * Searches the current text instead of a stored index: the site has few
     * records, and an index can fall out of step with the content.
     *
     * @param  non-empty-list<string>  $columns  the first one is the title
     */
    private function sourceSql(string $type, string $table, array $columns, string $visible, string $locale, string $langConf): string
    {
        $fields = array_map(static fn (string $column): string => "coalesce({$column}->>'{$locale}','')", $columns);
        $text = 'regexp_replace('.implode(" || ' ' || ", $fields).", '<[^>]*>', ' ', 'g')";

        // People often search without accents.
        $withoutAccents = static fn (string $sql): string => "translate(lower({$sql}), 'áàäéèëíìïóòöúùüç', 'aaaeeeiiiooouuuc')";
        $plainText = $withoutAccents($text);
        $plainQuery = "plainto_tsquery('{$langConf}', ".$withoutAccents('?::text').')';

        return "
            SELECT
                '{$type}' AS source_type,
                id,
                ({$columns[0]}->>'{$locale}') AS title,
                ts_headline(
                    '{$langConf}',
                    {$text},
                    plainto_tsquery('{$langConf}', ?),
                    'MaxWords=35,MinWords=15,StartSel=<mark>,StopSel=</mark>,HighlightAll=false'
                ) AS snippet,
                slug,
                ts_rank(to_tsvector('{$langConf}', {$plainText}), {$plainQuery}) AS rank
            FROM {$table}
            WHERE {$visible}
              AND to_tsvector('{$langConf}', {$plainText}) @@ {$plainQuery}
        ";
    }
}
