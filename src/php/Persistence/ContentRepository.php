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
use VeraTag\PrestaShop\Core\ContentItem;
use VeraTag\PrestaShop\Core\PageSnapshot;

final readonly class ContentRepository
{
    public function __construct(private Connection $db, private SchemaManager $schema, private int $shopId)
    {
    }

    public function upsert(string $pageUrl, ContentItem $item, int $batchId): int
    {
        $page = $this->schema->table('page');
        $content = $this->schema->table('content');
        $hash = hash('sha256', $pageUrl, true);
        $parsed = parse_url($pageUrl);
        if ($parsed === false) {
            throw new DomainError(ErrorCode::Decode, 'Invalid page URL.', 400);
        }
        $this->db->executeStatement("INSERT IGNORE INTO $page (shop_id,batch_id,page_url,url_hash,normalized_host,normalized_path) VALUES (?,?,?,?,?,?)", [$this->shopId,$batchId,$pageUrl,$hash,isset($parsed['host']) ? strtolower($parsed['host']) : null,rtrim($parsed['path'] ?? '/', '/') ?: '/']);
        $row = Row::decode($this->db->fetchAssociative("SELECT id,page_url FROM $page WHERE shop_id=? AND url_hash=?", [$this->shopId,$hash]));
        if ($row->string('page_url') !== $pageUrl) {
            throw new DomainError(ErrorCode::Conflict, 'Page URL digest collision.');
        }
        $pageId = $row->integer('id');
        $this->db->executeStatement("INSERT INTO $content (shop_id,page_id,content_id,content_type,content_html_tag,content_display_json,disclosure_type,configuration_ref,should_be_disclosed,own_issues_json) VALUES (?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE content_type=VALUES(content_type),content_html_tag=VALUES(content_html_tag),content_display_json=VALUES(content_display_json),disclosure_type=VALUES(disclosure_type),configuration_ref=VALUES(configuration_ref),should_be_disclosed=VALUES(should_be_disclosed),own_issues_json=VALUES(own_issues_json)", [$this->shopId,$pageId,$item->id,$item->type,$item->tag,JsonEncoder::encode($item->display),$item->disclosureType,$item->configurationRef,$item->disclosed === null ? null : (int)$item->disclosed,JsonEncoder::encode($item->json()->get('issues'))]);
        return Row::decode($this->db->fetchAssociative("SELECT id FROM $content WHERE shop_id=? AND page_id=? AND content_id=?", [$this->shopId,$pageId,$item->id]))->integer('id');
    }

    public function delete(string $pageUrl, string $id): void
    {
        $page = $this->schema->table('page');
        $content = $this->schema->table('content');
        $this->db->executeStatement("DELETE c FROM $content c JOIN $page p ON p.shop_id=c.shop_id AND p.id=c.page_id WHERE c.shop_id=? AND p.url_hash=? AND p.page_url=? AND c.content_id=?", [$this->shopId,hash('sha256', $pageUrl, true),$pageUrl,$id]);
        $this->db->executeStatement("DELETE p FROM $page p LEFT JOIN $content c ON c.shop_id=p.shop_id AND c.page_id=p.id WHERE p.shop_id=? AND c.id IS NULL", [$this->shopId]);
    }

    /** @return list<Row> */
    public function rows(): array
    {
        $page = $this->schema->table('page');
        $content = $this->schema->table('content');
        return array_map(Row::decode(...), $this->db->fetchAllAssociative("SELECT c.*, p.page_url FROM $content c JOIN $page p ON p.shop_id=c.shop_id AND p.id=c.page_id WHERE c.shop_id=? ORDER BY c.id", [$this->shopId]));
    }

    public function item(Row $row): ContentItem
    {
        return ContentItem::fromJson(new JsonObject(['contentId' => $row->string('content_id'),'contentType' => $row->string('content_type'),'contentHtmlTag' => $row->string('content_html_tag'),'contentDisplay' => $row->json('content_display_json'),'disclosureType' => $row->nullableString('disclosure_type'),'configurationRef' => $row->nullableString('configuration_ref'),'shouldBeDisclosed' => $row->get('should_be_disclosed') === null ? null : $row->boolean('should_be_disclosed'),'issues' => $row->json('own_issues_json')]));
    }

    /** @return list<PageSnapshot> */
    public function pages(): array
    {
        $pages = [];
        foreach ($this->rows() as $row) {
            $pages[$row->string('page_url')][] = $this->item($row);
        }
        $result = [];
        foreach ($pages as $url => $items) {
            $result[] = new PageSnapshot($url, $items);
        }
        return $result;
    }

    public function count(): int
    {
        return Row::decode($this->db->fetchAssociative('SELECT COUNT(*) AS count FROM ' . $this->schema->table('content') . ' WHERE shop_id=?', [$this->shopId]))->integer('count');
    }
}
