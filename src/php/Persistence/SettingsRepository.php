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
use VeraTag\PrestaShop\Core\ChannelDetails;
use VeraTag\PrestaShop\Core\LanguageSettings;
use VeraTag\PrestaShop\Host\SecretBox;

final readonly class SettingsRepository
{
    public function __construct(private Connection $db, private SchemaManager $schema, private int $shopId, private SecretBox $secretBox)
    {
    }

    public function read(string $key): null|bool|int|float|string|JsonObject|JsonList
    {
        $value = $this->db->fetchOne('SELECT value_json FROM ' . $this->schema->table('setting') . ' WHERE shop_id=? AND setting_key=?', [$this->shopId, $key]);
        if ($value === false) {
            return null;
        }
        if (!is_string($value)) {
            throw new DomainError(ErrorCode::Storage, 'Invalid setting storage.');
        }
        return JsonDecoder::decode($value);
    }

    public function write(string $key, null|bool|int|float|string|JsonObject|JsonList $value): void
    {
        $json = JsonEncoder::encode($value);
        $this->db->executeStatement('INSERT INTO ' . $this->schema->table('setting') . ' (shop_id,setting_key,value_json) VALUES (?,?,?) ON DUPLICATE KEY UPDATE value_json=VALUES(value_json)', [$this->shopId, $key, $json]);
    }

    public function string(string $key): string
    {
        $value = $this->read($key);
        if ($value === null) {
            return '';
        }
        if (!is_string($value)) {
            throw new DomainError(ErrorCode::Storage, 'Invalid stored string: ' . $key);
        }
        return $value;
    }

    public function getApiKey(): string
    {
        $value = $this->string('api_key');
        return $value === '' ? '' : $this->secretBox->open($value);
    }

    public function setApiKey(string $key): void
    {
        $key = trim($key);
        $this->write('api_key', $key === '' ? '' : $this->secretBox->seal($key));
    }

    public function pushSettings(): PushSettings
    {
        $value = $this->read('push_settings');
        if ($value === null) {
            return new PushSettings(false, '', null);
        }
        $record = JsonDecoder::object($value);
        $secret = $record->string('secret');
        return new PushSettings($record->boolean('enabled'), $secret === '' ? '' : $this->secretBox->open($secret), $record->nullableString('lastReceivedAt'));
    }

    /** Read without decrypting the credential, so the setup panel does not depend on the encryption key. */
    public function isPushEnabled(): bool
    {
        $value = $this->read('push_settings');
        return $value !== null && JsonDecoder::object($value)->boolean('enabled');
    }

    public function savePushSettings(PushSettings $value): void
    {
        $this->write('push_settings', new JsonObject(['enabled' => $value->enabled, 'secret' => $value->secret() === '' ? '' : $this->secretBox->seal($value->secret()), 'lastReceivedAt' => $value->lastReceivedAt]));
    }

    public function channelDetails(): ChannelDetails
    {
        $value = $this->read('channel');
        return $value === null ? ChannelDetails::initial() : ChannelDetails::fromJson(JsonDecoder::object($value));
    }

    public function saveChannelDetails(ChannelDetails $value): void
    {
        $this->write('channel', $value->json());
    }

    public function languageSettings(): LanguageSettings
    {
        return $this->channelDetails()->language;
    }

    public function saveLanguageSettings(LanguageSettings $value): void
    {
        $channel = $this->channelDetails();
        $this->saveChannelDetails(new ChannelDetails($channel->name, $channel->paths, $value, $channel->pushStatus));
    }

    public function nextPullAt(): \DateTimeImmutable
    {
        return $this->deadline('next_pull_at');
    }

    public function nextRendererAt(): \DateTimeImmutable
    {
        return $this->deadline('next_renderer_at');
    }

    private function deadline(string $key): \DateTimeImmutable
    {
        $value = $this->string($key);
        if ($value === '') {
            return new \DateTimeImmutable('@' . time());
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z', $value, new \DateTimeZone('UTC'));
        if ($date === false || $date->format('Y-m-d\TH:i:s\Z') !== $value) {
            throw new DomainError(ErrorCode::Storage, 'Invalid stored deadline.');
        }
        return $date;
    }

    public function setNextPullAt(\DateTimeImmutable $time): void
    {
        $this->write('next_pull_at', self::utc($time));
    }

    public function setNextRendererAt(\DateTimeImmutable $time): void
    {
        $this->write('next_renderer_at', self::utc($time));
    }

    public static function utc(\DateTimeImmutable $time): string
    {
        return $time->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
    }

    public function pullStatus(): JsonObject
    {
        $value = $this->read('pull_status');
        return $value === null ? new JsonObject(['httpResponseCode' => 0, 'httpStatusText' => '', 'message' => '', 'ok' => false, 'receivedDisclosureEntryCount' => null, 'statusSource' => 'local-plugin', 'updated_at' => '']) : JsonDecoder::object($value);
    }

    public function resetPullStatus(): void
    {
        $this->write('pull_status', null);
    }

    public function savePullStatus(JsonObject $status): void
    {
        $this->write('pull_status', $status);
    }

    public function reset(): void
    {
        $this->db->executeStatement('DELETE FROM ' . $this->schema->table('setting') . ' WHERE shop_id=?', [$this->shopId]);
    }
}
