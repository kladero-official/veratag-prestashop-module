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
use VeraTag\PrestaShop\Core\JsonDecoder;
use VeraTag\PrestaShop\Core\JsonEncoder;
use VeraTag\PrestaShop\Core\JsonObject;
use VeraTag\PrestaShop\Core\JsonList;
use Doctrine\DBAL\Connection;

final readonly class PushHistoryRepository
{
    public function __construct(private Connection $db, private SchemaManager $schema, private int $shopId)
    {
    }

    public function append(string $instruction, ?string $ref, bool $ok, ?string $message): void
    {
        $this->db->executeStatement('INSERT INTO ' . $this->schema->table('push_log') . ' (shop_id,received_at,instruction,ref,applied_successfully,error_message) VALUES (?,?,?,?,?,?)', [$this->shopId,gmdate('Y-m-d H:i:s'),$instruction,$ref,(int)$ok,$message]);
    }

    public function page(int $number, int $size): JsonObject
    {
        $table = $this->schema->table('push_log');
        $count = Row::decode($this->db->fetchAssociative("SELECT COUNT(*) AS count FROM $table WHERE shop_id=?", [$this->shopId]))->integer('count');
        $rows = $this->db->fetchAllAssociative("SELECT * FROM $table WHERE shop_id=? ORDER BY id DESC LIMIT ? OFFSET ?", [$this->shopId,$size,($number - 1) * $size], [\Doctrine\DBAL\ParameterType::INTEGER,\Doctrine\DBAL\ParameterType::INTEGER,\Doctrine\DBAL\ParameterType::INTEGER]);
        $items = [];
        foreach ($rows as $native) {
            $row = Row::decode($native);
            $items[] = new JsonObject(['id' => $row->integer('id'),'receivedAt' => $row->string('received_at'),'instruction' => $row->string('instruction'),'ref' => $row->nullableString('ref'),'appliedSuccessfully' => $row->boolean('applied_successfully'),'errorMessage' => $row->nullableString('error_message')]);
        }
        return PageResult::create($items, $count, $number, $size);
    }

    public function clear(): void
    {
        $this->db->executeStatement('DELETE FROM ' . $this->schema->table('push_log') . ' WHERE shop_id=?', [$this->shopId]);
    }
}
