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
use VeraTag\PrestaShop\Host\SecretBox;
use VeraTag\PrestaShop\Persistence\SettingsRepository;
use VeraTag\PrestaShop\Persistence\ShopLock;
use VeraTag\PrestaShop\Renderer\ReconciliationService;

final readonly class DueScheduler
{
    public function __construct(private SettingsRepository $settings, private PullService $pull, private ReconciliationService $renderer, private ShopLock $lock, private SecretBox $secret)
    {
    }

    public function tick(\DateTimeImmutable $now): string
    {
        $this->settings->write('heartbeat', new JsonObject(['fingerprint' => $this->secret->fingerprint(),'time' => $now->getTimestamp()]));
        $result = $this->pull->runIfDue($now);
        $this->lock->run(function () use ($now): void {
            if ($this->settings->getApiKey() !== '' && $this->settings->nextRendererAt() <= $now) {
                $this->renderer->reconcileAll();
            }
        });
        if ($result === null) {
            return 'not due';
        }
        if (!$result->boolean('ok')) {
            throw new DomainError(ErrorCode::Backend, $result->string('message'));
        }
        return 'pulled ' . $result->integer('storedContentCount') . '; next=' . $result->string('nextPullSynchronizationAt');
    }
}
