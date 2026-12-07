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

namespace VeraTag\PrestaShop\Synchronization;

use VeraTag\PrestaShop\Core\DomainError;
use VeraTag\PrestaShop\Core\ErrorCode;
use VeraTag\PrestaShop\Core\JsonDecoder;
use VeraTag\PrestaShop\Core\JsonEncoder;
use VeraTag\PrestaShop\Core\JsonObject;
use VeraTag\PrestaShop\Core\JsonList;
use VeraTag\PrestaShop\Backend\BackendService;
use VeraTag\PrestaShop\Persistence\SettingsRepository;
use VeraTag\PrestaShop\Persistence\PushSettings;
use VeraTag\PrestaShop\Persistence\ShopLock;
use VeraTag\PrestaShop\Host\ShopContext;

final readonly class PushConfigurationService
{
    public function __construct(private BackendService $backend, private SettingsRepository $settings, private ShopLock $lock, private ShopContext $shop)
    {
    }

    public function url(): string
    {
        return $this->shop->origin() . '/veratag/v1/push-api/receive';
    }

    public function status(): JsonObject
    {
        $key = $this->settings->getApiKey();
        return $this->project($key === '' ? BackendService::emptyPush() : $this->backend->getPushStatus($key));
    }

    private function project(JsonObject $value): JsonObject
    {
        return new JsonObject(['configured' => $value->boolean('configured'),'enabled' => $value->boolean('enabled'),'endpointUrl' => $value->nullableString('endpointUrl'),'hasCredential' => $value->boolean('hasCredential'),'secretStub' => $value->nullableString('secretStub'),'lastPushAttemptAt' => $value->nullableString('lastPushAttemptAt'),'lastPushAttemptStatus' => $value->nullableString('lastPushAttemptStatus'),'lastPushAttemptStatusMessage' => $value->nullableString('lastPushAttemptStatusMessage'),'lastSuccessfulPushAt' => $value->nullableString('lastSuccessfulPushAt'),'lastSuccessfulPushMessage' => $value->nullableString('lastSuccessfulPushMessage'),'receivingUrl' => $this->url()]);
    }

    public function configure(): JsonObject
    {
        return $this->lock->run(function (): JsonObject {
            $secret = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
            $result = $this->project($this->backend->configurePush($this->settings->getApiKey(), $this->url(), $secret));
            $this->settings->savePushSettings(new PushSettings($result->boolean('enabled'), $secret, $this->settings->pushSettings()->lastReceivedAt));
            return $result;
        });
    }

    public function setEnabled(bool $enabled): JsonObject
    {
        return $this->lock->run(function () use ($enabled): JsonObject {
            $current = $this->settings->pushSettings();
            $result = $this->project($this->backend->setPushEnabled($this->settings->getApiKey(), $enabled));
            $this->settings->savePushSettings(new PushSettings($result->boolean('enabled'), $current->secret(), $current->lastReceivedAt));
            return $result;
        });
    }

    public function remove(): JsonObject
    {
        return $this->lock->run(function (): JsonObject {
            $result = $this->project($this->backend->removePush($this->settings->getApiKey()));
            $this->settings->savePushSettings(new PushSettings(false, '', $this->settings->pushSettings()->lastReceivedAt));
            return $result;
        });
    }

    public function removeForDisconnect(int $timeout = 20): ?string
    {
        try {
            $key = $this->settings->getApiKey();
            if ($key !== '') {
                $this->backend->removePush($key, $timeout);
            } return null;
        } catch (DomainError $error) {
            return $error->getMessage();
        }
    }
}
