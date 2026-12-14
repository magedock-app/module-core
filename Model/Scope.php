<?php
declare(strict_types=1);

namespace MageDock\Core\Model;

use Magento\Framework\Exception\InputException;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The protocol's scope parameters (scope = default | websites | stores, scopeId), resolved to the
 * store views they cover. Used by every endpoint with a store switcher.
 */
class Scope
{
    public function __construct(private readonly StoreManagerInterface $storeManager)
    {
    }

    /**
     * @return array{type: string, id: int, code: ?string, store_ids: int[], website_id: ?int}
     */
    public function resolve(string $scope = 'default', int $scopeId = 0): array
    {
        switch ($scope) {
            case '':
            case 'default':
                return ['type' => 'default', 'id' => 0, 'code' => null, 'store_ids' => [], 'website_id' => null];
            case 'websites':
            case 'website':
                $website = $this->storeManager->getWebsite($scopeId);
                return [
                    'type' => 'websites',
                    'id' => (int) $website->getId(),
                    'code' => $website->getCode(),
                    'store_ids' => array_map('intval', array_values($website->getStoreIds())),
                    'website_id' => (int) $website->getId(),
                ];
            case 'stores':
            case 'store':
                $store = $this->storeManager->getStore($scopeId);
                return [
                    'type' => 'stores',
                    'id' => (int) $store->getId(),
                    'code' => $store->getCode(),
                    'store_ids' => [(int) $store->getId()],
                    'website_id' => (int) $store->getWebsiteId(),
                ];
        }
        throw new InputException(__('Scope must be default, websites or stores.'));
    }
}
