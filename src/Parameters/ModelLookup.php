<?php

declare(strict_types=1);

namespace TimeZHero\FilamentEmailPreviews\Parameters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Every query here is bounded: it selects at most two columns and never more than RESULTS_LIMIT rows (PRELOADED_LIMIT before a search).
 */
final class ModelLookup
{
    public const int RESULTS_LIMIT = 50;

    public const int PRELOADED_LIMIT = 10;

    public const array LABEL_COLUMN_CANDIDATES = ['name', 'title', 'email', 'label', 'subject', 'slug'];

    private Model $model;

    private bool $labelColumnIsResolved;

    /**
     * @param  class-string<Model>  $modelClass
     */
    public function __construct(string $modelClass, private ?string $labelColumn = null)
    {
        $this->model = new $modelClass;
        $this->labelColumnIsResolved = $labelColumn !== null;
    }

    /**
     * @return array<int|string, string>
     */
    public function search(string $search): array
    {
        $search = trim($search);
        $labelColumn = $this->labelColumn();
        $searchesKey = $this->canBeKey($search);

        if ($search === '') {
            return [];
        }

        if ($labelColumn === null && ! $searchesKey) {
            return [];
        }

        $keyName = $this->model->getKeyName();

        return $this->options(
            $this->query()->where(function (Builder $query) use ($search, $labelColumn, $searchesKey, $keyName): void {
                if ($labelColumn !== null) {
                    // Prefix match only: a leading wildcard could not use an index on the column.
                    $query->where($labelColumn, 'like', addcslashes($search, '%_\\').'%');
                }

                if ($searchesKey) {
                    $query->orWhere($keyName, $search);
                }
            }),
        );
    }

    /**
     * @return array<int|string, string>
     */
    public function latest(): array
    {
        return $this->options($this->query()->orderByDesc($this->model->getKeyName())->limit(self::PRELOADED_LIMIT));
    }

    public function label(int|string $key): ?string
    {
        return $this->options($this->query()->whereKey($key))[$key] ?? null;
    }

    public function latestKey(): int|string|null
    {
        $keyName = $this->model->getKeyName();

        $key = $this->model->newQuery()->orderByDesc($keyName)->value($keyName);

        if (is_int($key) || is_string($key)) {
            return $key;
        }

        return null;
    }

    public function find(int|string $key): Model
    {
        return $this->model->newQuery()->findOrFail($key);
    }

    /**
     * @return Builder<Model>
     */
    private function query(): Builder
    {
        return $this->model->newQuery()
            ->select(array_filter([$this->model->getKeyName(), $this->labelColumn()]))
            ->limit(self::RESULTS_LIMIT);
    }

    /**
     * @param  Builder<Model>  $query
     * @return array<int|string, string>
     */
    private function options(Builder $query): array
    {
        $labelColumn = $this->labelColumn();
        $options = [];

        foreach ($query->toBase()->get() as $row) {
            $attributes = (array) $row;
            $key = $attributes[$this->model->getKeyName()];

            if (! is_int($key) && ! is_string($key)) {
                continue;
            }

            $label = $labelColumn === null ? null : ($attributes[$labelColumn] ?? null);

            $options[$key] = is_scalar($label) && $label !== ''
                ? "{$label} (#{$key})"
                : "#{$key}";
        }

        return $options;
    }

    private function canBeKey(string $search): bool
    {
        if ($this->model->getKeyType() !== 'int') {
            return true;
        }

        return ctype_digit($search);
    }

    private function labelColumn(): ?string
    {
        if ($this->labelColumnIsResolved) {
            return $this->labelColumn;
        }

        $columns = $this->model->getConnection()->getSchemaBuilder()->getColumnListing($this->model->getTable());

        $this->labelColumn = array_values(array_intersect(self::LABEL_COLUMN_CANDIDATES, $columns))[0] ?? null;
        $this->labelColumnIsResolved = true;

        return $this->labelColumn;
    }
}
