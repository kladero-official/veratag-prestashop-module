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

final readonly class SchemaManager
{
    private const TABLES = ['setting','batch','page','content','configuration','placement','text_template','content_issue','render_script','render_fetch_status','push_log','schema'];

    public function __construct(private Connection $db, private string $prefix)
    {
        if (!preg_match('/\A[A-Za-z0-9_]+\z/D', $prefix)) {
            throw new DomainError(ErrorCode::Storage, 'Invalid database prefix.');
        }
    }

    public function table(string $name): string
    {
        if (!in_array($name, self::TABLES, true)) {
            throw new DomainError(ErrorCode::Storage, 'Unknown module table.');
        }
        return '`' . $this->prefix . 'veratag_' . $name . '`';
    }

    public function install(): void
    {
        $this->migrate(1);
    }

    public function migrate(int $target): void
    {
        if ($target !== 1) {
            throw new DomainError(ErrorCode::Storage, 'Unsupported schema version.');
        }
        $page = $this->table('page');
        $batch = $this->table('batch');
        $content = $this->table('content');
        $definitions = [
            'schema' => 'schema_version INT UNSIGNED NOT NULL PRIMARY KEY',
            'setting' => 'shop_id INT UNSIGNED NOT NULL, setting_key VARCHAR(100) NOT NULL, value_json LONGTEXT NOT NULL, PRIMARY KEY(shop_id,setting_key)',
            'batch' => 'id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, shop_id INT UNSIGNED NOT NULL, synchronized_at DATETIME NOT NULL, count INT UNSIGNED NOT NULL, UNIQUE KEY(shop_id,id)',
            'page' => "id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, shop_id INT UNSIGNED NOT NULL, batch_id BIGINT UNSIGNED NOT NULL, page_url TEXT NOT NULL, url_hash BINARY(32) NOT NULL, normalized_host VARCHAR(255) NULL, normalized_path TEXT NOT NULL, UNIQUE KEY(shop_id,url_hash), UNIQUE KEY(shop_id,id), FOREIGN KEY(shop_id,batch_id) REFERENCES $batch(shop_id,id) ON DELETE CASCADE",
            'content' => "id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, shop_id INT UNSIGNED NOT NULL, page_id BIGINT UNSIGNED NOT NULL, content_id VARCHAR(255) NOT NULL, content_type VARCHAR(255) NOT NULL, content_html_tag VARCHAR(255) NOT NULL, content_display_json LONGTEXT NOT NULL, disclosure_type VARCHAR(255) NULL, configuration_ref VARCHAR(255) NULL, should_be_disclosed TINYINT NULL, own_issues_json LONGTEXT NOT NULL, UNIQUE KEY(shop_id,page_id,content_id), UNIQUE KEY(shop_id,id), KEY(shop_id,configuration_ref), FOREIGN KEY(shop_id,page_id) REFERENCES $page(shop_id,id) ON DELETE CASCADE",
            'configuration' => 'shop_id INT UNSIGNED NOT NULL, ref VARCHAR(255) NOT NULL, name TEXT NOT NULL, placement_refs_json LONGTEXT NOT NULL, slots_json LONGTEXT NOT NULL, issues_json LONGTEXT NOT NULL, PRIMARY KEY(shop_id,ref)',
            'placement' => 'shop_id INT UNSIGNED NOT NULL, ref VARCHAR(255) NOT NULL, name TEXT NOT NULL, schema_name VARCHAR(255) NOT NULL, schema_version VARCHAR(255) NOT NULL, script_file_name VARCHAR(255) NOT NULL, script_version VARCHAR(255) NOT NULL, raw_params_json LONGTEXT NOT NULL, slot_bindings_json LONGTEXT NOT NULL, issues_json LONGTEXT NOT NULL, PRIMARY KEY(shop_id,ref)',
            'text_template' => 'shop_id INT UNSIGNED NOT NULL, ref VARCHAR(255) NOT NULL, name TEXT NOT NULL, texts_json LONGTEXT NOT NULL, issues_json LONGTEXT NOT NULL, PRIMARY KEY(shop_id,ref)',
            'content_issue' => "shop_id INT UNSIGNED NOT NULL, content_id BIGINT UNSIGNED NOT NULL, issue_key BINARY(32) NOT NULL, id BIGINT NULL, reason VARCHAR(255) NOT NULL, impact VARCHAR(64) NOT NULL, message TEXT NOT NULL, detected_at DATETIME NULL, PRIMARY KEY(shop_id,content_id,issue_key), KEY(shop_id,impact), FOREIGN KEY(shop_id,content_id) REFERENCES $content(shop_id,id) ON DELETE CASCADE",
            'render_script' => 'shop_id INT UNSIGNED NOT NULL, file_name VARCHAR(255) NOT NULL, version VARCHAR(255) NOT NULL, sha256 CHAR(64) NOT NULL, size INT UNSIGNED NOT NULL, fetched_at DATETIME NOT NULL, PRIMARY KEY(shop_id,file_name)',
            'render_fetch_status' => 'shop_id INT UNSIGNED NOT NULL, file_name VARCHAR(255) NOT NULL, required_version VARCHAR(255) NOT NULL, ok TINYINT NOT NULL, error_message TEXT NULL, fetched_at DATETIME NOT NULL, PRIMARY KEY(shop_id,file_name)',
            'push_log' => 'id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, shop_id INT UNSIGNED NOT NULL, received_at DATETIME NOT NULL, instruction VARCHAR(255) NOT NULL, ref TEXT NULL, applied_successfully TINYINT NOT NULL, error_message TEXT NULL, KEY(shop_id,received_at)',
        ];
        try {
            foreach ($definitions as $name => $definition) {
                $this->db->executeStatement('CREATE TABLE IF NOT EXISTS ' . $this->table($name) . ' (' . $definition . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin');
            }
            $this->db->executeStatement('INSERT IGNORE INTO ' . $this->table('schema') . ' (schema_version) VALUES (?)', [1]);
        } catch (\Doctrine\DBAL\Exception $error) {
            throw new DomainError(ErrorCode::Storage, 'Unable to migrate module tables.', 500, $error);
        }
    }

    public function uninstall(): void
    {
        foreach (['content_issue','content','page','batch','configuration','placement','text_template','render_script','render_fetch_status','push_log','setting','schema'] as $name) {
            $this->db->executeStatement('DROP TABLE IF EXISTS ' . $this->table($name));
        }
    }
}
