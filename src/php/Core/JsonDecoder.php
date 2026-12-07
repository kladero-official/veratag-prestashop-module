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

namespace VeraTag\PrestaShop\Core;

final class JsonDecoder
{
    public static function decode(string $body): null|bool|int|float|string|JsonObject|JsonList
    {
        try {
            return self::native(json_decode($body, false, 128, JSON_THROW_ON_ERROR));
        } catch (\JsonException $error) {
            throw new DomainError(ErrorCode::Decode, 'Invalid JSON document.', 400, $error);
        }
    }

    // Native JSON and request values enter here before becoming typed JSON values.
    public static function native(mixed $value): null|bool|int|float|string|JsonObject|JsonList
    {
        if ($value === null || is_bool($value) || is_int($value) || is_string($value) || (is_float($value) && is_finite($value))) {
            return $value;
        }
        if ($value instanceof \stdClass) {
            $map = [];
            foreach (get_object_vars($value) as $key => $entry) {
                $map[$key] = self::native($entry);
            }
            return new JsonObject($map);
        }
        if (is_array($value) && array_is_list($value)) {
            return new JsonList(array_map(self::native(...), $value));
        }
        throw new DomainError(ErrorCode::Decode, 'Unsupported JSON value.', 400);
    }

    public static function object(null|bool|int|float|string|JsonObject|JsonList $value, string $field = 'body'): JsonObject
    {
        if (!$value instanceof JsonObject) {
            throw new DomainError(ErrorCode::Decode, 'Invalid object: ' . $field, 400);
        }
        return $value;
    }
}
