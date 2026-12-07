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

final class ErrorDescriber
{
    public static function field(HttpResponse $response, string $key): ?string
    {
        // An error response may be plain text or HTML, rather than a JSON envelope.
        $decoded = json_decode($response->body);
        if (!$decoded instanceof \stdClass || !isset($decoded->{$key}) || !is_string($decoded->{$key})) {
            return null;
        }
        $value = trim($decoded->{$key});
        return $value === '' ? null : $value;
    }

    public static function requireSuccess(HttpResponse $response): void
    {
        if ($response->successful()) {
            return;
        }
        if ($response->transportError !== null) {
            throw new DomainError(ErrorCode::Backend, $response->transportError, 502);
        }
        $label = trim($response->statusCode . ' ' . $response->statusText);
        $detail = self::field($response, 'message');
        if ($detail === null) {
            $excerpt = trim(strip_tags($response->body));
            $detail = $excerpt === '' ? 'Request failed with no further details.' : self::excerpt($excerpt);
        }
        throw new DomainError(ErrorCode::Backend, '(' . $label . ') - ' . $detail, $response->statusCode >= 400 && $response->statusCode < 600 ? $response->statusCode : 502);
    }

    private static function excerpt(string $text): string
    {
        // Match characters rather than bytes so the resulting JSON remains valid UTF-8.
        if (preg_match('/\A.{0,200}/us', $text, $match) !== 1) {
            return 'Backend response contains invalid text encoding.';
        }
        return $match[0];
    }
}
