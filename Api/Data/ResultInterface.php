<?php
declare(strict_types=1);

namespace MageDock\Core\Api\Data;

/**
 * What every MageDock endpoint returns: a free-form JSON payload.
 *
 * Magento's REST output drops the keys of an associative array a service returns at the
 * top level, so MageDock services return this object and Plugin\RawResultOutput sends getData() out as is.
 *
 * @api
 */
interface ResultInterface
{
    /**
     * @return mixed
     */
    public function getData();
}
