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
use VeraTag\PrestaShop\Core\Issue;

final readonly class IssueRepository
{
    public function __construct(private Connection $db, private SchemaManager $schema, private int $shopId)
    {
    }

    /** @param list<Issue> $issues */
    public function replaceForContent(int $id, array $issues): void
    {
        $table = $this->schema->table('content_issue');
        $this->db->executeStatement("DELETE FROM $table WHERE shop_id=? AND content_id=?", [$this->shopId,$id]);
        foreach ($issues as $issue) {
            $key = hash('sha256', JsonEncoder::encode($issue->json()), true);
            $this->db->executeStatement("INSERT IGNORE INTO $table (shop_id,content_id,issue_key,id,reason,impact,message,detected_at) VALUES (?,?,?,?,?,?,?,?)", [$this->shopId,$id,$key,$issue->id,$issue->reason,$issue->impact->value,$issue->message,$issue->detectedAt === null ? null : (new \DateTimeImmutable($issue->detectedAt))->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s')]);
        }
    }

    /** @return list<Issue> */
    public function forContent(int $id): array
    {
        $rows = $this->db->fetchAllAssociative('SELECT * FROM ' . $this->schema->table('content_issue') . ' WHERE shop_id=? AND content_id=? ORDER BY issue_key', [$this->shopId,$id]);
        return array_map(static function (array $native): Issue {
            $row = Row::decode($native);
            return Issue::fromJson(new JsonObject(['id' => $row->get('id') === null ? null : $row->integer('id'),'reason' => $row->string('reason'),'impact' => $row->string('impact'),'message' => $row->string('message'),'detectedAt' => $row->nullableString('detected_at')]));
        }, $rows);
    }
}
