<?php
declare(strict_types=1);

namespace MageDock\Core\Model\Grid;

use Magento\Framework\Exception\InputException;

/**
 * Paging, sorting, search and filters of a MageDock grid request.
 *
 * Grid endpoints take the same query parameters:
 *   page (1-based), pageSize (max 200), sort (column id), dir (asc|desc), search (free text),
 *   filters (JSON object: {"status": "1", "created_at": {"from": "2026-01-01", "to": "2026-01-31"},
 *   "store_id": ["1", "2"]}).
 */
class GridQuery
{
    public const MAX_PAGE_SIZE = 200;

    /** Query parameters of every grid endpoint, for the endpoint definitions in the manifest. */
    public const PARAMS = ['page', 'pageSize', 'sort', 'dir', 'search', 'filters'];

    /**
     * @param array<string, mixed> $filters
     */
    public function __construct(
        public readonly int $page = 1,
        public readonly int $pageSize = 20,
        public readonly string $sort = '',
        public readonly string $dir = 'asc',
        public readonly string $search = '',
        public readonly array $filters = []
    ) {
    }

    public static function fromParams(
        int $page = 1,
        int $pageSize = 20,
        string $sort = '',
        string $dir = '',
        string $search = '',
        string $filters = ''
    ): self {
        $decoded = [];
        if ($filters !== '') {
            $decoded = json_decode($filters, true);
            if (!is_array($decoded)) {
                throw new InputException(__('"filters" must be a JSON object.'));
            }
        }
        return new self(
            max(1, $page),
            min(self::MAX_PAGE_SIZE, max(1, $pageSize)),
            $sort,
            strtolower($dir) === 'desc' ? 'desc' : 'asc',
            trim($search),
            $decoded
        );
    }
}
