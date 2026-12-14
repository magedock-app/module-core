<?php
/**
 * MageDock_Core: the app-facing registry for MageDock companion modules.
 */
declare(strict_types=1);

use Magento\Framework\Component\ComponentRegistrar;

ComponentRegistrar::register(ComponentRegistrar::MODULE, 'MageDock_Core', __DIR__);
