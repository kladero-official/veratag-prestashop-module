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

use VeraTag\PrestaShop\Core\DomainError;
use VeraTag\PrestaShop\Core\ErrorCode;
use VeraTag\PrestaShop\Core\SortBy;
use VeraTag\PrestaShop\Core\SortDirection;

final readonly class ContentQuery
{
    /** @param list<string> $types @param list<string> $disclosures @param list<string> $pages @param list<string> $impacts */
    public function __construct(public string $search, public array $types, public array $disclosures, public array $pages, public array $impacts, public ?bool $disclosed, public SortBy $sort, public SortDirection $direction, public int $page, public int $size)
    {
    }

    // Symfony query parameters are decoded before entering persistence.
    public static function fromNative(mixed $value): self
    {
        if (!is_array($value)) {
            throw new DomainError(ErrorCode::Invalid, 'Invalid query.', 400);
        }
        $sort = SortBy::tryFrom(self::scalar($value, 'sortBy', 'ADDED_ORDER'));
        $direction = SortDirection::tryFrom(strtolower(self::scalar($value, 'sortDir', 'desc')));
        $disclosed = strtolower(self::scalar($value, 'isDisclosed', ''));
        if ($sort === null || $direction === null || !in_array($disclosed, ['','true','false','1','0'], true)) {
            throw new DomainError(ErrorCode::Invalid, 'Invalid content filter.', 400);
        }
        return new self(trim(self::scalar($value, 'searchText', '')), self::strings($value, 'contentType'), self::strings($value, 'disclosureType'), self::strings($value, 'pageUrl'), self::strings($value, 'issueImpact'), $disclosed === '' ? null : in_array($disclosed, ['true','1'], true), $sort, $direction, self::number($value, 'pageNumber', 1, 1000000), self::number($value, 'pageSize', 15, 100));
    }

    // Native query parameters for the independent push-history paging contract.
    public static function historyFromNative(mixed $value): self
    {
        if (!is_array($value)) {
            throw new DomainError(ErrorCode::Invalid, 'Invalid query.', 400);
        }
        return new self('', [], [], [], [], null, SortBy::ADDED_ORDER, SortDirection::Desc, self::number($value, 'pageNumber', 1, 1000000), self::number($value, 'pageSize', 5, 200));
    }

    /** @param array<array-key, mixed> $values */
    private static function scalar(array $values, string $key, string $default): string
    {
        $value = $values[$key] ?? $default;
        if (!is_string($value)) {
            throw new DomainError(ErrorCode::Invalid, 'Invalid query field: ' . $key, 400);
        }
        return $value;
    }

    /** @param array<array-key, mixed> $values @return list<string> */
    private static function strings(array $values, string $key): array
    {
        $value = $values[$key] ?? [];
        if (is_string($value)) {
            $value = trim($value) === '' ? [] : [$value];
        }
        if (!is_array($value) || !array_is_list($value)) {
            throw new DomainError(ErrorCode::Invalid, 'Invalid query list: ' . $key, 400);
        }
        $items = [];
        foreach ($value as $item) {
            if (!is_string($item) || trim($item) === '') {
                throw new DomainError(ErrorCode::Invalid, 'Invalid query item: ' . $key, 400);
            } $items[] = $item;
        }
        return $items;
    }

    /** @param array<array-key, mixed> $values */
    private static function number(array $values, string $key, int $default, int $max): int
    {
        $value = self::scalar($values, $key, (string)$default);
        $number = filter_var($value, FILTER_VALIDATE_INT);
        if (!is_int($number)) {
            throw new DomainError(ErrorCode::Invalid, 'Invalid paging field: ' . $key, 400);
        }
        return $number < 1 ? $default : min($number, $max);
    }
}
