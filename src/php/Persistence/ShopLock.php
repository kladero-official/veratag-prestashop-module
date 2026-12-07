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

final readonly class ShopLock
{
    private string $name;

    public function __construct(private Connection $db, string $prefix, int $shopId)
    {
        $this->name = 'veratag:' . substr(hash('sha256', $prefix . ':' . $shopId), 0, 48);
    }

    /**
     * @template T
     * @param callable(): T $operation
     * @return T
     */
    public function run(callable $operation): mixed
    {
        $result = $this->db->fetchOne('SELECT GET_LOCK(?, 20)', [$this->name]);
        if ($result !== 1 && $result !== '1') {
            throw new DomainError(ErrorCode::Storage, 'Unable to acquire the shop synchronization lock.', 503);
        }
        try {
            return $operation();
        } finally {
            $released = $this->db->fetchOne('SELECT RELEASE_LOCK(?)', [$this->name]);
            if ($released !== 1 && $released !== '1') {
                throw new DomainError(ErrorCode::Storage, 'Unable to release the shop synchronization lock.');
            }
        }
    }
}
