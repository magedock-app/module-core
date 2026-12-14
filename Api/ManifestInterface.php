<?php
declare(strict_types=1);

namespace MageDock\Core\Api;

/**
 * GET /V1/magedock/manifest: what this store adds to the MageDock app.
 *
 * @api
 */
interface ManifestInterface
{
    /**
     * Protocol major version. The app refuses a manifest with a major it doesn't know;
     * minor bumps only add optional keys.
     */
    public const PROTOCOL_MAJOR = 1;
    public const PROTOCOL_MINOR = 0;

    /**
     * The manifest, filtered by what the caller's token may use.
     *
     * @return \MageDock\Core\Api\Data\ResultInterface
     */
    public function get(): Data\ResultInterface;
}
