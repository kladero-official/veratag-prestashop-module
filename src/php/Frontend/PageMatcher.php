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

namespace VeraTag\PrestaShop\Frontend;

use VeraTag\PrestaShop\Core\DomainError;
use VeraTag\PrestaShop\Core\ErrorCode;
use VeraTag\PrestaShop\Host\ShopContext;

final class PageMatcher
{
    public static function context(ShopContext $shop, string $requestUri): PageContext
    {
        $parts = parse_url($requestUri);
        if ($parts === false || !str_starts_with($requestUri, '/') || str_starts_with($requestUri, '//')) {
            throw new DomainError(ErrorCode::Invalid, 'Invalid storefront request path.', 400);
        }
        return new PageContext($shop->siteUrl, $shop->origin(), self::path($parts['path'] ?? '/'), $shop->locale);
    }

    public static function matches(string $pageUrl, PageContext $context): bool
    {
        $pageUrl = trim($pageUrl);
        if ($pageUrl === '') {
            return false;
        }
        $parts = parse_url($pageUrl);
        if ($parts === false || isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }
        $path = self::path($parts['path'] ?? '/');
        // Stored addresses may carry characters such as "ü" that the request sends percent-encoded.
        if (rawurldecode($path) !== rawurldecode($context->path)) {
            return false;
        }
        if (!isset($parts['scheme'], $parts['host'])) {
            return str_starts_with($pageUrl, '/') && !str_starts_with($pageUrl, '//');
        }
        $origin = strtolower($parts['scheme']) . '://' . strtolower($parts['host']) . (isset($parts['port']) ? ':' . $parts['port'] : '');
        return $origin === $context->origin;
    }

    private static function path(string $path): string
    {
        $normalized = rtrim($path, '/');
        return $normalized === '' ? '/' : $normalized;
    }
}
