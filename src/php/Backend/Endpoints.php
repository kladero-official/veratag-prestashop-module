<?php

/**
 * Copyright since 2026 Kladero GmbH
 *
 * NOTICE OF LICENSE
 *
 * Licensed under the Academic Free License version 3.0
 *
 * This source file is subject to the Academic Free License version 3.0
 * that is bundled with this package in the file LICENSE.
 * It is also available through the world-wide-web at this URL:
 * https://opensource.org/licenses/AFL-3.0
 *
 * @author    Kladero GmbH
 * @copyright Since 2026 Kladero GmbH
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License version 3.0
 */

declare(strict_types=1);

namespace VeraTag\PrestaShop\Backend;

use VeraTag\PrestaShop\Core\DomainError;
use VeraTag\PrestaShop\Core\ErrorCode;
use VeraTag\PrestaShop\Bootstrap\GeneratedBuildConfig;

final class Endpoints
{
    public static function url(Endpoint $endpoint, ?string $version = null): string
    {
        $base = GeneratedBuildConfig::BACKEND_BASE_URL;
        $parts = parse_url($base);
        if (($parts['scheme'] ?? null) !== 'https' || !isset($parts['host']) || (isset($parts['user']) || isset($parts['pass'])) || isset($parts['port']) || isset($parts['query']) || isset($parts['fragment']) || !in_array($parts['host'], GeneratedBuildConfig::ALLOWED_HOSTS, true)) {
            throw new DomainError(ErrorCode::Backend, 'Invalid configured backend origin.');
        }
        if ($endpoint === Endpoint::Renderer) {
            if ($version === null || !preg_match('/\A[0-9A-Za-z][0-9A-Za-z.+_-]*\z/D', $version)) {
                throw new DomainError(ErrorCode::Invalid, 'Invalid renderer version.', 400);
            }
            return $base . $endpoint->value . '?version=' . rawurlencode($version);
        }
        if ($version !== null) {
            throw new DomainError(ErrorCode::Invalid, 'Unexpected endpoint version.', 400);
        }
        return $base . $endpoint->value;
    }
}
