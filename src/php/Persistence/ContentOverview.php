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

use VeraTag\PrestaShop\Core\JsonObject;
use VeraTag\PrestaShop\Core\JsonList;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use VeraTag\PrestaShop\Core\SortBy;

final readonly class ContentOverview
{
    public function __construct(private Connection $db, private SchemaManager $schema, private int $shopId, private ContentRepository $content, private IssueRepository $issues)
    {
    }

    public function page(ContentQuery $query): JsonObject
    {
        $page = $this->schema->table('page');
        $content = $this->schema->table('content');
        $configuration = $this->schema->table('configuration');
        $issue = $this->schema->table('content_issue');
        $from = " FROM $content c JOIN $page p ON p.shop_id=c.shop_id AND p.id=c.page_id LEFT JOIN $configuration d ON d.shop_id=c.shop_id AND d.ref=c.configuration_ref";
        $conditions = ['c.shop_id=?'];
        $params = [$this->shopId];
        foreach (['c.content_type' => $query->types,'c.disclosure_type' => $query->disclosures,'p.page_url' => $query->pages] as $column => $values) {
            if ($values !== []) {
                $conditions[] = $column . ' IN (' . implode(',', array_fill(0, count($values), '?')) . ')';
                array_push($params, ...$values);
            }
        }
        if ($query->impacts !== []) {
            $impactConditions = [];
            $wanted = array_values(array_filter($query->impacts, static fn (string $impact): bool => $impact !== 'none'));
            if ($wanted !== []) {
                $impactConditions[] = "EXISTS (SELECT 1 FROM $issue i WHERE i.shop_id=c.shop_id AND i.content_id=c.id AND i.impact IN (" . implode(',', array_fill(0, count($wanted), '?')) . '))';
                array_push($params, ...$wanted);
            }
            if (in_array('none', $query->impacts, true)) {
                $impactConditions[] = "NOT EXISTS (SELECT 1 FROM $issue i WHERE i.shop_id=c.shop_id AND i.content_id=c.id)";
            }
            $conditions[] = '(' . implode(' OR ', $impactConditions) . ')';
        }
        if ($query->disclosed !== null) {
            $conditions[] = 'COALESCE(c.should_be_disclosed,0)=?';
            $params[] = (int)$query->disclosed;
        }
        if ($query->search !== '') {
            $like = '%' . str_replace(['!','%','_'], ['!!','!%','!_'], $query->search) . '%';
            $conditions[] = "(c.content_id LIKE ? ESCAPE '!' OR JSON_UNQUOTE(JSON_EXTRACT(c.content_display_json, '$.text')) LIKE ? ESCAPE '!' OR JSON_UNQUOTE(JSON_EXTRACT(c.content_display_json, '$.caption')) LIKE ? ESCAPE '!')";
            array_push($params, $like, $like, $like);
        }
        $where = ' WHERE ' . implode(' AND ', $conditions);
        $count = Row::decode($this->db->fetchAssociative('SELECT COUNT(*) AS count' . $from . $where, $params))->integer('count');
        $sort = match ($query->sort) {
            SortBy::ADDED_ORDER=>'c.id',SortBy::CONTENT_TYPE=>'c.content_type',SortBy::DISCLOSURE_TYPE=>'c.disclosure_type',SortBy::PAGE_URL=>'p.page_url'
        };
        $types = array_map(static fn(int|string $v): int=>is_int($v) ? ParameterType::INTEGER : ParameterType::STRING, $params);
        $rows = $this->db->fetchAllAssociative('SELECT c.*,p.page_url,d.name AS configuration_name' . $from . $where . ' ORDER BY ' . $sort . ' ' . strtoupper($query->direction->value) . ', c.id ASC LIMIT ? OFFSET ?', array_merge($params, [$query->size,($query->page - 1) * $query->size]), array_merge($types, [ParameterType::INTEGER,ParameterType::INTEGER]));
        $items = [];
        foreach ($rows as $native) {
            $row = Row::decode($native);
            $item = $this->content->item($row);
            $items[] = new JsonObject(['id' => $item->id,'pageUrl' => $row->string('page_url'),'contentType' => $item->type,'contentHtmlTag' => $item->tag,'contentDisplay' => $item->display,'disclosureType' => $item->disclosureType,'configurationRef' => $item->configurationRef,'configurationName' => $row->nullableString('configuration_name'),'isDisclosed' => $item->configurationRef === null || trim($item->configurationRef) === '' ? null : $item->disclosed === true,'issues' => new JsonList(array_map(static fn(\VeraTag\PrestaShop\Core\Issue $v): JsonObject=>$v->json(), $this->issues->forContent($row->integer('id'))))]);
        }
        return PageResult::create($items, $count, $query->page, $query->size);
    }

    public function pageUrls(): JsonObject
    {
        $page = $this->schema->table('page');
        $content = $this->schema->table('content');
        $rows = $this->db->fetchAllAssociative("SELECT p.page_url,COUNT(c.id) AS content_count FROM $page p JOIN $content c ON c.shop_id=p.shop_id AND c.page_id=p.id WHERE p.shop_id=? GROUP BY p.id,p.page_url ORDER BY p.page_url", [$this->shopId]);
        $items = [];
        foreach ($rows as $native) {
            $row = Row::decode($native);
            $items[] = new JsonObject(['pageUrl' => $row->string('page_url'),'contentCount' => $row->integer('content_count')]);
        }
        return new JsonObject(['pageUrls' => new JsonList($items)]);
    }
}
