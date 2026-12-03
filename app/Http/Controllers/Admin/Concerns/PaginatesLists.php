<?php

namespace App\Http\Controllers\Admin\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Server-side search and pagination for the plain list pages (work queues, signatures).
 * Pair with the layouts.list_search partial and js/spd-list.js.
 */
trait PaginatesLists
{
    protected function listPerPage(): int
    {
        return 25;
    }

    /** The ?q= search text, tidied and capped. */
    protected function listTerm(Request $request): string
    {
        $q = $request->query('q');

        return is_string($q) ? mb_substr(trim(preg_replace('/\s+/u', ' ', $q)), 0, 100) : '';
    }

    /**
     * Every typed word must match at least one column: $matchWord($query, $like, $word) adds
     * the OR-conditions for one word, with $like already wrapped in % and escaped.
     */
    protected function searchWords(Builder $query, string $term, callable $matchWord): Builder
    {
        foreach (array_filter(explode(' ', $term), 'strlen') as $word) {
            $like = '%' . addcslashes($word, '\\%_') . '%';
            $query->where(function ($q) use ($matchWord, $like, $word) {
                $matchWord($q, $like, $word);
            });
        }

        return $query;
    }

    protected function paginateList(Builder $query)
    {
        $page = $query->paginate($this->listPerPage());
        // An old link (or a search that now has fewer results) can point past the end: show the last page.
        if ($page->isEmpty() && $page->currentPage() > 1 && $page->total() > 0) {
            $page = $query->paginate($this->listPerPage(), ['*'], 'page', $page->lastPage());
        }

        return $page->withQueryString()->onEachSide(1);
    }
}
