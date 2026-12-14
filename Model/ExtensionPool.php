<?php
declare(strict_types=1);

namespace MageDock\Core\Model;

use MageDock\Core\Api\ExtensionInterface;

/**
 * All registered MageDock extensions, filled through di.xml.
 */
class ExtensionPool
{
    /** @var ExtensionInterface[] */
    private array $extensions = [];

    /**
     * @param ExtensionInterface[] $extensions
     */
    public function __construct(array $extensions = [])
    {
        foreach ($extensions as $extension) {
            if (!$extension instanceof ExtensionInterface) {
                throw new \InvalidArgumentException(
                    get_class($extension) . ' must implement ' . ExtensionInterface::class
                );
            }
            $this->extensions[$extension->getCode()] = $extension;
        }
    }

    /**
     * @return ExtensionInterface[]
     */
    public function getAll(): array
    {
        return $this->extensions;
    }
}
