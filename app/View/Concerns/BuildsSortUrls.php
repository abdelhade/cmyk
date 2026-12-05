<?php

namespace App\View\Concerns;

/**
 * Expects a public `$filters` array with at least `sort` and `dir`.
 */
trait BuildsSortUrls
{
    /**
     * Named route used for sort / filter links.
     */
    abstract protected function indexRoute(): string;

    /**
     * Query keys (besides sort/dir) preserved in sort URLs.
     *
     * @return list<string>
     */
    protected function filterKeys(): array
    {
        return array_values(array_filter(
            array_keys($this->filters),
            fn (string $key) => ! in_array($key, ['sort', 'dir'], true)
        ));
    }

    public function sortUrl(string $column): string
    {
        $nextDir = ($this->filters['sort'] === $column && $this->filters['dir'] === 'asc')
            ? 'desc'
            : 'asc';

        $query = [];
        foreach ($this->filterKeys() as $key) {
            $value = $this->filters[$key] ?? null;
            if ($value !== null && $value !== '') {
                $query[$key] = $value;
            }
        }

        $query['sort'] = $column;
        $query['dir'] = $nextDir;

        return route($this->indexRoute(), $query);
    }

    public function sortIndicator(string $column): string
    {
        if ($this->filters['sort'] !== $column) {
            return '↕';
        }

        return $this->filters['dir'] === 'asc' ? '▲' : '▼';
    }

    public function isSorted(string $column): bool
    {
        return $this->filters['sort'] === $column;
    }
}
