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
use VeraTag\PrestaShop\Core\JsonObject;
use VeraTag\PrestaShop\Core\JsonList;
use VeraTag\PrestaShop\Core\Snapshot;
use VeraTag\PrestaShop\Synchronization\IssueAggregator;

final readonly class SnapshotRepository
{
    public function __construct(private Connection $db, private SchemaManager $schema, private int $shopId, private SettingsRepository $settings, private ContentRepository $content, private DictionaryRepository $dictionary, private IssueAggregator $issues, private IssueRepository $issueRepository)
    {
    }

    public function latest(): ?Batch
    {
        $native = $this->db->fetchAssociative('SELECT id,synchronized_at,count FROM ' . $this->schema->table('batch') . ' WHERE shop_id=? ORDER BY id DESC LIMIT 1', [$this->shopId]);
        if ($native === false) {
            return null;
        }
        $row = Row::decode($native);
        return new Batch($row->integer('id'), $row->string('synchronized_at'), $row->integer('count'));
    }

    public function createBatch(\DateTimeImmutable $now, int $count): Batch
    {
        $date = $now->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $this->db->executeStatement('INSERT INTO ' . $this->schema->table('batch') . ' (shop_id,synchronized_at,count) VALUES (?,?,?)', [$this->shopId,$date,$count]);
        $batch = $this->latest();
        if ($batch === null) {
            throw new DomainError(ErrorCode::Storage, 'Unable to read newly stored batch.');
        }
        return $batch;
    }

    public function replace(Snapshot $snapshot, \DateTimeImmutable $now): Batch
    {
        $snapshot->renderers();
        $this->clear();
        $batch = $this->createBatch($now, $snapshot->count());
        foreach ($snapshot->configurations as $ref => $value) {
            $this->dictionary->upsertConfiguration($ref, $value);
        }
        foreach ($snapshot->placements as $ref => $value) {
            $this->dictionary->upsertPlacement($ref, $value);
        }
        foreach ($snapshot->templates as $ref => $value) {
            $this->dictionary->upsertTextTemplate($ref, $value);
        }
        foreach ($snapshot->pages as $page) {
            foreach ($page->content as $item) {
                $this->content->upsert($page->url, $item, $batch->id);
            }
        }
        $this->settings->saveChannelDetails($snapshot->channel);
        $this->issues->reconcile();
        return $batch;
    }

    public function raw(): Snapshot
    {
        return new Snapshot($this->settings->channelDetails(), $this->dictionary->configurations(), $this->dictionary->placements(), $this->dictionary->templates(), $this->content->pages());
    }

    public function adminRaw(): JsonObject
    {
        $snapshot = $this->raw();
        $pages = [];
        foreach ($this->content->rows() as $row) {
            $item = $this->content->item($row);
            $pages[$row->string('page_url')][] = $item->json()->with([
                'shouldBeDisclosed' => $item->configurationRef === null || trim($item->configurationRef) === '' ? null : $item->disclosed === true,
                'issues' => new JsonList(array_map(static fn (\VeraTag\PrestaShop\Core\Issue $issue): JsonObject => $issue->json(), $this->issueRepository->forContent($row->integer('id')))),
            ]);
        }
        $projected = [];
        foreach ($pages as $url => $items) {
            $projected[] = new JsonObject(['pageUrl' => $url, 'content' => new JsonList($items)]);
        }
        return $snapshot->json()->with([
            'channelDetails' => new JsonObject(['displayName' => $snapshot->channel->name, 'paths' => $snapshot->channel->paths, 'pushApiStatus' => null]),
            'pages' => new JsonList($projected),
        ]);
    }

    public function clear(): void
    {
        $this->db->executeStatement('DELETE FROM ' . $this->schema->table('batch') . ' WHERE shop_id=?', [$this->shopId]);
        $this->dictionary->reset();
    }
}
