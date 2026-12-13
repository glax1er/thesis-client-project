<?php

namespace App\Concerns;

use Illuminate\Http\Request;

trait ListSearch
{
    /**
     * The trimmed `search` query parameter for an admin list page, or null
     * when the admin is not searching. Validated here so a non-string
     * `search` (e.g. `?search[]=x`) cannot reach the LIKE queries.
     */
    protected function listSearch(Request $request): ?string
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $search = trim($validated['search'] ?? '');

        return $search === '' ? null : $search;
    }

    /**
     * Escape LIKE/ILIKE wildcards in user input so `%`, `_` and `\` in a
     * search term match literally instead of acting as patterns.
     */
    protected function likePattern(string $search): string
    {
        return '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
    }
}
