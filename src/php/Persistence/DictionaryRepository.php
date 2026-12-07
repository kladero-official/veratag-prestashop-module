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
use VeraTag\PrestaShop\Core\Configuration;
use VeraTag\PrestaShop\Core\Placement;
use VeraTag\PrestaShop\Core\TextTemplate;

final readonly class DictionaryRepository
{
    public function __construct(private Connection $db, private SchemaManager $schema, private int $shopId)
    {
    }

    public function upsertConfiguration(string $ref, Configuration $value): void
    {
        $json = $value->json();
        $this->db->executeStatement('INSERT INTO ' . $this->schema->table('configuration') . ' (shop_id,ref,name,placement_refs_json,slots_json,issues_json) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE name=VALUES(name),placement_refs_json=VALUES(placement_refs_json),slots_json=VALUES(slots_json),issues_json=VALUES(issues_json)', [$this->shopId,$ref,$value->name,JsonEncoder::encode($json->get('placementRefs')),JsonEncoder::encode($json->get('slots')),JsonEncoder::encode($json->get('issues'))]);
    }

    public function upsertPlacement(string $ref, Placement $value): void
    {
        $json = $value->json();
        $this->db->executeStatement('INSERT INTO ' . $this->schema->table('placement') . ' (shop_id,ref,name,schema_name,schema_version,script_file_name,script_version,raw_params_json,slot_bindings_json,issues_json) VALUES (?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE name=VALUES(name),schema_name=VALUES(schema_name),schema_version=VALUES(schema_version),script_file_name=VALUES(script_file_name),script_version=VALUES(script_version),raw_params_json=VALUES(raw_params_json),slot_bindings_json=VALUES(slot_bindings_json),issues_json=VALUES(issues_json)', [$this->shopId,$ref,$value->name,$value->schemaName,$value->schemaVersion,$value->renderer->fileName,$value->renderer->version,JsonEncoder::encode($value->params),JsonEncoder::encode($json->get('slotBindings')),JsonEncoder::encode($json->get('issues'))]);
    }

    public function upsertTextTemplate(string $ref, TextTemplate $value): void
    {
        $json = $value->json();
        $this->db->executeStatement('INSERT INTO ' . $this->schema->table('text_template') . ' (shop_id,ref,name,texts_json,issues_json) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE name=VALUES(name),texts_json=VALUES(texts_json),issues_json=VALUES(issues_json)', [$this->shopId,$ref,$value->name,JsonEncoder::encode($json->get('texts')),JsonEncoder::encode($json->get('issues'))]);
    }

    public function deleteConfiguration(string $ref): void
    {
        $this->delete('configuration', $ref);
    }
    public function deletePlacement(string $ref): void
    {
        $this->delete('placement', $ref);
    }
    public function deleteTextTemplate(string $ref): void
    {
        $this->delete('text_template', $ref);
    }

    private function delete(string $table, string $ref): void
    {
        $this->db->executeStatement('DELETE FROM ' . $this->schema->table($table) . ' WHERE shop_id=? AND ref=?', [$this->shopId,$ref]);
    }

    /** @return array<string,Configuration> */
    public function configurations(): array
    {
        $result = [];
        foreach ($this->rows('configuration') as $row) {
            $result[$row->string('ref')] = Configuration::fromJson(new JsonObject(['name' => $row->string('name'),'issues' => $row->json('issues_json'),'placementRefs' => $row->json('placement_refs_json'),'slots' => $row->json('slots_json')]));
        }
        return $result;
    }

    /** @return array<string,Placement> */
    public function placements(): array
    {
        $result = [];
        foreach ($this->rows('placement') as $row) {
            $result[$row->string('ref')] = Placement::fromJson(new JsonObject(['name' => $row->string('name'),'issues' => $row->json('issues_json'),'schema' => new JsonObject(['schemaName' => $row->string('schema_name'),'schemaVersion' => $row->string('schema_version')]),'renderScript' => new JsonObject(['fileName' => $row->string('script_file_name'),'scriptReleaseVersion' => $row->string('script_version')]),'rawParams' => $row->json('raw_params_json'),'slotBindings' => $row->json('slot_bindings_json')]));
        }
        return $result;
    }

    /** @return array<string,TextTemplate> */
    public function templates(): array
    {
        $result = [];
        foreach ($this->rows('text_template') as $row) {
            $result[$row->string('ref')] = TextTemplate::fromJson(new JsonObject(['name' => $row->string('name'),'issues' => $row->json('issues_json'),'texts' => $row->json('texts_json')]));
        }
        return $result;
    }

    /** @return list<Row> */
    private function rows(string $table): array
    {
        return array_map(Row::decode(...), $this->db->fetchAllAssociative('SELECT * FROM ' . $this->schema->table($table) . ' WHERE shop_id=? ORDER BY ref', [$this->shopId]));
    }

    public function reset(): void
    {
        foreach (['configuration','placement','text_template'] as $name) {
            $this->db->executeStatement('DELETE FROM ' . $this->schema->table($name) . ' WHERE shop_id=?', [$this->shopId]);
        }
    }
}
