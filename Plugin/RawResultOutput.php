<?php
declare(strict_types=1);

namespace MageDock\Core\Plugin;

use MageDock\Core\Api\Data\ResultInterface;
use Magento\Framework\Webapi\ServiceOutputProcessor;

/**
 * Sends a MageDock ResultInterface out as its payload, untouched.
 *
 * Magento's output processor drops the keys of associative arrays and JSON-encodes
 * "mixed" values one by one, which breaks free-form payloads (manifest, forms, grids).
 * Only results of MageDock services are passed through; everything else is untouched.
 */
class RawResultOutput
{
    /**
     * @param mixed $data
     */
    public function aroundProcess(
        ServiceOutputProcessor $subject,
        callable $proceed,
        $data,
        $serviceClassName,
        $serviceMethodName
    ) {
        if ($data instanceof ResultInterface && str_starts_with((string) $serviceClassName, 'MageDock\\')) {
            return $data->getData();
        }
        return $proceed($data, $serviceClassName, $serviceMethodName);
    }
}
