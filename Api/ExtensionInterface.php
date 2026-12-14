<?php
declare(strict_types=1);

namespace MageDock\Core\Api;

/**
 * One MageDock sub-module (MageDock_Config, MageDock_Cache, ...), registered with
 * MageDock\Core\Model\ExtensionPool from the sub-module's di.xml.
 *
 * @api
 */
interface ExtensionInterface
{
    /**
     * Stable id, unique across extensions ("config"). Screen and endpoint ids are prefixed with it.
     */
    public function getCode(): string;

    /**
     * Magento module name ("MageDock_Config"); Core reads the version from its composer.json.
     */
    public function getModuleName(): string;

    /**
     * Lowest protocol major this extension's definition is written for.
     */
    public function getProtocol(): int;

    /**
     * False hides the extension (e.g. the Magento module it wraps is disabled).
     */
    public function isAvailable(): bool;

    /**
     * The extension's definition: title, menu entries, screens and endpoints.
     * See docs/magedock-core-plan.md for the format. Core removes the endpoints the caller's
     * ACL doesn't allow, then the screens that need them, then the menu entries for those.
     *
     * @return array<string, mixed>
     */
    public function getDefinition(): array;
}
