<?php
declare(strict_types=1);

namespace MageDock\Core\Model;

use MageDock\Core\Api\Data\ResultInterface;
use MageDock\Core\Api\ExtensionInterface;
use MageDock\Core\Api\ManifestInterface;
use Magento\Framework\App\ProductMetadataInterface;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Module\Manager as ModuleManager;
use Magento\Framework\Module\PackageInfo;

/**
 * Builds the manifest from the registered extensions, filtered by the caller's ACL.
 */
class Manifest implements ManifestInterface
{
    public function __construct(
        private readonly ExtensionPool $pool,
        private readonly AuthorizationInterface $authorization,
        private readonly ModuleManager $moduleManager,
        private readonly PackageInfo $packageInfo,
        private readonly ProductMetadataInterface $productMetadata
    ) {
    }

    /**
     * @inheritdoc
     */
    public function get(): ResultInterface
    {
        $extensions = [];
        foreach ($this->pool->getAll() as $extension) {
            $entry = $this->describe($extension);
            if ($entry !== null) {
                $extensions[] = $entry;
            }
        }

        return new Result([
            'protocol' => ['major' => self::PROTOCOL_MAJOR, 'minor' => self::PROTOCOL_MINOR],
            'core_version' => $this->packageInfo->getVersion('MageDock_Core') ?: null,
            'magento' => [
                'version' => $this->productMetadata->getVersion(),
                'edition' => $this->productMetadata->getEdition(),
            ],
            'extensions' => $extensions,
        ]);
    }

    /**
     * One extension's entry, or null when the caller can't use any of it.
     */
    private function describe(ExtensionInterface $extension): ?array
    {
        $module = $extension->getModuleName();
        if (!$this->moduleManager->isEnabled($module) || !$extension->isAvailable()) {
            return null;
        }
        $code = $extension->getCode();
        $definition = $extension->getDefinition();

        // 1. Endpoints the token may call.
        $endpoints = [];
        foreach ($definition['endpoints'] ?? [] as $id => $endpoint) {
            if ($this->authorization->isAllowed($endpoint['acl'])) {
                unset($endpoint['acl']);
                $endpoints[$id] = $endpoint;
            }
        }
        if (!$endpoints) {
            return null;
        }

        // 2. Screens whose "load" endpoint is left. Actions (save, delete, flush, ...) whose
        //    endpoint is gone just drop out, so the app shows the screen read-only.
        $screens = [];
        foreach ($definition['screens'] ?? [] as $id => $screen) {
            if (!isset($endpoints[$screen['load'] ?? ''])) {
                continue;
            }
            $screen['actions'] = (object) array_filter(
                $screen['actions'] ?? [],
                static fn (string $endpointId) => isset($endpoints[$endpointId])
            );
            foreach (['buttons', 'row_actions', 'mass_actions'] as $list) {
                if (isset($screen[$list])) {
                    $screen[$list] = array_values(array_filter(
                        $screen[$list],
                        static fn (array $action) => isset($endpoints[$action['endpoint'] ?? ''])
                    ));
                }
            }
            $screens[$id] = $screen;
        }

        // 3. Menu entries that open a screen that is left.
        $menu = array_values(array_filter(
            $definition['menu'] ?? [],
            static fn (array $item) => isset($screens[$item['screen']])
        ));

        // 4. Calls the app makes on its own, outside any screen (e.g. push registration).
        $registration = $definition['registration'] ?? null;
        if ($registration && !isset($endpoints[$registration['endpoint'] ?? ''])) {
            $registration = null;
        }

        $described = [
            'code' => $code,
            'module' => $module,
            'version' => $this->packageInfo->getVersion($module) ?: null,
            'protocol' => $extension->getProtocol(),
            'title' => $definition['title'] ?? $code,
            'menu' => $menu,
            'screens' => $screens,
            'endpoints' => $endpoints,
        ];
        if ($registration) {
            $described['registration'] = $registration;
        }
        return $described;
    }
}
