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
use VeraTag\PrestaShop\Core\RendererRequirement;

final readonly class RendererRepository
{
    public function __construct(private Connection $db, private SchemaManager $schema, private int $shopId)
    {
    }

    public function find(string $name): ?Row
    {
        $value = $this->db->fetchAssociative('SELECT * FROM ' . $this->schema->table('render_script') . ' WHERE shop_id=? AND file_name=?', [$this->shopId,$name]);
        return $value === false ? null : Row::decode($value);
    }

    public function status(string $name): ?Row
    {
        $value = $this->db->fetchAssociative('SELECT * FROM ' . $this->schema->table('render_fetch_status') . ' WHERE shop_id=? AND file_name=?', [$this->shopId,$name]);
        return $value === false ? null : Row::decode($value);
    }

    public function store(RendererRequirement $required, string $digest, int $size, string $time): void
    {
        $this->db->executeStatement('INSERT INTO ' . $this->schema->table('render_script') . ' (shop_id,file_name,version,sha256,size,fetched_at) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE version=VALUES(version),sha256=VALUES(sha256),size=VALUES(size),fetched_at=VALUES(fetched_at)', [$this->shopId,$required->fileName,$required->version,$digest,$size,$time]);
    }

    public function storeStatus(RendererRequirement $required, bool $ok, ?string $error, string $time): void
    {
        $this->db->executeStatement('INSERT INTO ' . $this->schema->table('render_fetch_status') . ' (shop_id,file_name,required_version,ok,error_message,fetched_at) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE required_version=VALUES(required_version),ok=VALUES(ok),error_message=VALUES(error_message),fetched_at=VALUES(fetched_at)', [$this->shopId,$required->fileName,$required->version,(int)$ok,$error,$time]);
    }

    /** @return list<string> */
    public function names(): array
    {
        $rows = $this->db->fetchAllAssociative('SELECT file_name FROM ' . $this->schema->table('render_script') . ' WHERE shop_id=? UNION SELECT file_name FROM ' . $this->schema->table('render_fetch_status') . ' WHERE shop_id=?', [$this->shopId,$this->shopId]);
        return array_map(static fn(array $row): string=>Row::decode($row)->string('file_name'), $rows);
    }

    public function delete(string $name): void
    {
        foreach (['render_script','render_fetch_status'] as $table) {
            $this->db->executeStatement('DELETE FROM ' . $this->schema->table($table) . ' WHERE shop_id=? AND file_name=?', [$this->shopId,$name]);
        }
    }
}
