<?php
declare(strict_types=1);

namespace MageDock\Core\Model\Grid;

use Magento\Framework\Data\Collection\AbstractDb;

/**
 * Builds the protocol's grid payload:
 *
 *   {"columns": [{"id", "label", "type", "sortable", "filter": {"type", "options"}}],
 *    "rows": [...], "total": 123, "page": 1, "page_size": 20, "row_id": "id", "totals": {...}|null}
 *
 * Column definition (PHP array, keyed by column id):
 *   label     string
 *   type      text | number | currency | date | datetime | options | boolean | html
 *   field     collection field to sort/filter on (default: the id); false = not sortable/filterable
 *   filter    text | select | range | date_range | false (default: by type)
 *   options   [[value, label], ...] for type "options" and select filters
 *   search    true: free-text search looks in this column
 *   hidden    true: in the rows, but the app hides it unless asked
 */
class GridBuilder
{
    /**
     * Grid from a Magento collection: filters, search, sort and paging run in SQL.
     *
     * @param array<string, array> $columns
     * @param callable|null $mapRow fn(\Magento\Framework\DataObject $item): array
     * @param callable|null $afterLoad fn($collection): void, runs once the page is loaded
     */
    public function fromCollection(
        AbstractDb $collection,
        array $columns,
        GridQuery $query,
        ?callable $mapRow = null,
        string $rowId = 'id',
        ?callable $afterLoad = null
    ): array {
        foreach ($query->filters as $columnId => $value) {
            $column = $columns[$columnId] ?? null;
            $field = $column ? $this->field($columnId, $column) : null;
            if (!$field) {
                continue;
            }
            $condition = $this->condition($this->filterType($column), $value);
            if ($condition !== null) {
                $collection->addFieldToFilter($field, $condition);
            }
        }
        if ($query->search !== '') {
            $fields = [];
            $conditions = [];
            foreach ($columns as $columnId => $column) {
                if (!empty($column['search']) && ($field = $this->field($columnId, $column))) {
                    $fields[] = $field;
                    $conditions[] = ['like' => '%' . $this->escapeLike($query->search) . '%'];
                }
            }
            if ($fields) {
                $collection->addFieldToFilter($fields, $conditions);
            }
        }
        if ($query->sort !== '' && isset($columns[$query->sort])
            && ($field = $this->field($query->sort, $columns[$query->sort]))) {
            $collection->setOrder($field, strtoupper($query->dir));
        }
        $collection->setPageSize($query->pageSize)->setCurPage($query->page);
        $total = $collection->getSize();

        $rows = [];
        if (($query->page - 1) * $query->pageSize < $total) {
            $collection->load();
            if ($afterLoad) {
                $afterLoad($collection);
            }
            foreach ($collection as $item) {
                $rows[] = $mapRow ? $mapRow($item) : $this->pick($item->getData(), $columns, $rowId);
            }
        }

        return $this->payload($columns, $rows, $total, $query, $rowId);
    }

    /**
     * Grid from rows already in memory (cache types, indexers, report intervals):
     * filters, search, sort and paging run here.
     *
     * @param array<string, array> $columns
     * @param array<int, array> $rows
     */
    public function fromRows(array $rows, array $columns, GridQuery $query, string $rowId = 'id', ?array $totals = null): array
    {
        foreach ($query->filters as $columnId => $value) {
            if (!isset($columns[$columnId]) || $this->field($columnId, $columns[$columnId]) === null) {
                continue;
            }
            $type = $this->filterType($columns[$columnId]);
            $rows = array_filter($rows, fn (array $row) => $this->matches($row[$columnId] ?? null, $type, $value));
        }
        if ($query->search !== '') {
            $needle = mb_strtolower($query->search);
            $searchable = array_keys(array_filter($columns, static fn ($c) => !empty($c['search'])));
            $rows = array_filter($rows, static function (array $row) use ($searchable, $needle) {
                foreach ($searchable as $id) {
                    if (str_contains(mb_strtolower((string) ($row[$id] ?? '')), $needle)) {
                        return true;
                    }
                }
                return false;
            });
        }
        if ($query->sort !== '' && isset($columns[$query->sort])) {
            $sort = $query->sort;
            $sign = $query->dir === 'desc' ? -1 : 1;
            usort($rows, static fn ($a, $b) => $sign * (($a[$sort] ?? null) <=> ($b[$sort] ?? null)));
        }
        $total = count($rows);
        $rows = array_slice(array_values($rows), ($query->page - 1) * $query->pageSize, $query->pageSize);

        return $this->payload($columns, $rows, $total, $query, $rowId, $totals);
    }

    /**
     * Column definitions as the app sees them.
     *
     * @param array<string, array> $columns
     */
    public function describeColumns(array $columns): array
    {
        $out = [];
        foreach ($columns as $id => $column) {
            $filterable = $this->field($id, $column) !== null;
            $filter = $filterable ? $this->filterType($column) : null;
            $out[] = [
                'id' => $id,
                'label' => (string) $column['label'],
                'type' => $column['type'] ?? 'text',
                'sortable' => $filterable && ($column['sortable'] ?? true),
                'filter' => $filter ? array_filter([
                    'type' => $filter,
                    'options' => isset($column['options']) ? $this->options($column['options']) : null,
                ], static fn ($v) => $v !== null) : null,
                'options' => isset($column['options']) ? $this->options($column['options']) : null,
                'hidden' => !empty($column['hidden']),
            ];
        }
        return $out;
    }

    private function payload(array $columns, array $rows, int $total, GridQuery $query, string $rowId, ?array $totals = null): array
    {
        return [
            'columns' => $this->describeColumns($columns),
            'rows' => array_values($rows),
            'total' => $total,
            'page' => $query->page,
            'page_size' => $query->pageSize,
            'row_id' => $rowId,
            'totals' => $totals,
        ];
    }

    private function field(string $id, array $column): ?string
    {
        if (array_key_exists('field', $column) && $column['field'] === false) {
            return null;
        }
        return $column['field'] ?? $id;
    }

    private function filterType(array $column): ?string
    {
        if (array_key_exists('filter', $column)) {
            return $column['filter'] ?: null;
        }
        return match ($column['type'] ?? 'text') {
            'number', 'currency' => 'range',
            'date', 'datetime' => 'date_range',
            'options', 'boolean' => 'select',
            'html' => null,
            default => 'text',
        };
    }

    private function condition(?string $type, $value): ?array
    {
        if ($type === null || $value === null || $value === '' || $value === []) {
            return null;
        }
        switch ($type) {
            case 'range':
            case 'date_range':
                if (!is_array($value)) {
                    return ['eq' => $value];
                }
                $condition = [];
                if (($value['from'] ?? '') !== '') {
                    $condition['from'] = $value['from'];
                }
                if (($value['to'] ?? '') !== '') {
                    $condition['to'] = $value['to'];
                    if ($type === 'date_range' && strlen((string) $value['to']) === 10) {
                        $condition['to'] .= ' 23:59:59';
                    }
                }
                return $condition ?: null;
            case 'select':
                return is_array($value) ? ['in' => $value] : ['eq' => $value];
            default:
                return ['like' => '%' . $this->escapeLike((string) $value) . '%'];
        }
    }

    private function matches($cell, ?string $type, $value): bool
    {
        if ($type === null || $value === null || $value === '' || $value === []) {
            return true;
        }
        switch ($type) {
            case 'range':
            case 'date_range':
                if (!is_array($value)) {
                    return (string) $cell === (string) $value;
                }
                $to = $value['to'] ?? '';
                if ($type === 'date_range' && strlen((string) $to) === 10) {
                    $to .= ' 23:59:59';
                }
                return (($value['from'] ?? '') === '' || $cell >= $value['from'])
                    && ($to === '' || $cell <= $to);
            case 'select':
                $cell = is_bool($cell) ? (int) $cell : $cell;
                return in_array((string) $cell, array_map('strval', (array) $value), true);
            default:
                return str_contains(mb_strtolower((string) $cell), mb_strtolower((string) $value));
        }
    }

    private function options(array $options): array
    {
        $out = [];
        foreach ($options as $key => $option) {
            if (is_array($option)) {
                $out[] = ['value' => (string) ($option['value'] ?? $option[0]), 'label' => (string) ($option['label'] ?? $option[1])];
            } else {
                $out[] = ['value' => (string) $key, 'label' => (string) $option];
            }
        }
        return $out;
    }

    private function pick(array $data, array $columns, string $rowId): array
    {
        $row = [$rowId => $data[$rowId] ?? null];
        foreach (array_keys($columns) as $id) {
            $row[$id] = $data[$id] ?? null;
        }
        return $row;
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '\\%_');
    }
}
