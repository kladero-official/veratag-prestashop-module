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

final readonly class JsonObject implements \JsonSerializable
{
    /** @param array<string, null|bool|int|float|string|JsonObject|JsonList> $values */
    public function __construct(public array $values)
    {
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->values);
    }

    public function get(string $key): null|bool|int|float|string|JsonObject|JsonList
    {
        if (!$this->has($key)) {
            throw new DomainError(ErrorCode::Decode, 'Missing field: ' . $key, 400);
        }
        return $this->values[$key];
    }

    public function string(string $key, bool $nonempty = false): string
    {
        $value = $this->get($key);
        if (!is_string($value) || ($nonempty && trim($value) === '')) {
            throw new DomainError(ErrorCode::Decode, 'Invalid string: ' . $key, 400);
        }
        return $value;
    }

    public function nullableString(string $key): ?string
    {
        return $this->get($key) === null ? null : $this->string($key);
    }

    public function boolean(string $key): bool
    {
        $value = $this->get($key);
        if (!is_bool($value)) {
            throw new DomainError(ErrorCode::Decode, 'Invalid boolean: ' . $key, 400);
        }
        return $value;
    }

    public function integer(string $key): int
    {
        $value = $this->get($key);
        if (!is_int($value)) {
            throw new DomainError(ErrorCode::Decode, 'Invalid integer: ' . $key, 400);
        }
        return $value;
    }

    public function object(string $key): self
    {
        return JsonDecoder::object($this->get($key), $key);
    }

    public function list(string $key): JsonList
    {
        $value = $this->get($key);
        if (!$value instanceof JsonList) {
            throw new DomainError(ErrorCode::Decode, 'Invalid list: ' . $key, 400);
        }
        return $value;
    }

    /** @param array<string, null|bool|int|float|string|JsonObject|JsonList> $changes */
    public function with(array $changes): self
    {
        return new self(array_replace($this->values, $changes));
    }

    public function jsonSerialize(): object
    {
        return (object) $this->values;
    }
}
