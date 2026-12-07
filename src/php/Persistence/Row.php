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

namespace VeraTag\PrestaShop\Persistence;

use Doctrine\DBAL\Connection;
use VeraTag\PrestaShop\Core\DomainError;
use VeraTag\PrestaShop\Core\ErrorCode;
use VeraTag\PrestaShop\Core\JsonDecoder;
use VeraTag\PrestaShop\Core\JsonEncoder;
use VeraTag\PrestaShop\Core\JsonObject;
use VeraTag\PrestaShop\Core\JsonList;

final readonly class Row
{
    /** @param array<string, null|bool|int|float|string> $values */
    private function __construct(private array $values)
    {
    }

    // Database driver rows are untyped native values at this boundary.
    public static function decode(mixed $value): self
    {
        if (!is_array($value)) {
            throw new DomainError(ErrorCode::Storage, 'Invalid database row.');
        }
        $row = [];
        foreach ($value as $key => $entry) {
            if (!is_string($key) || (!is_scalar($entry) && $entry !== null)) {
                throw new DomainError(ErrorCode::Storage, 'Invalid database column.');
            }
            $row[$key] = $entry;
        }
        return new self($row);
    }

    public function get(string $key): null|bool|int|float|string
    {
        if (!array_key_exists($key, $this->values)) {
            throw new DomainError(ErrorCode::Storage, 'Missing database column: ' . $key);
        }
        return $this->values[$key];
    }

    public function string(string $key): string
    {
        $value = $this->get($key);
        if (!is_string($value)) {
            throw new DomainError(ErrorCode::Storage, 'Invalid database string: ' . $key);
        }
        return $value;
    }

    public function nullableString(string $key): ?string
    {
        return $this->get($key) === null ? null : $this->string($key);
    }

    public function integer(string $key): int
    {
        $value = $this->get($key);
        if (is_int($value)) {
            return $value;
        }
        if (is_string($value) && preg_match('/\A-?[0-9]+\z/D', $value) && filter_var($value, FILTER_VALIDATE_INT) !== false) {
            return (int) $value;
        }
        throw new DomainError(ErrorCode::Storage, 'Invalid database integer: ' . $key);
    }

    public function boolean(string $key): bool
    {
        $value = $this->integer($key);
        if ($value !== 0 && $value !== 1) {
            throw new DomainError(ErrorCode::Storage, 'Invalid database boolean: ' . $key);
        }
        return $value === 1;
    }

    public function json(string $key): null|bool|int|float|string|JsonObject|JsonList
    {
        return JsonDecoder::decode($this->string($key));
    }
}
