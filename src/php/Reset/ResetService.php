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

namespace VeraTag\PrestaShop\Reset;

use VeraTag\PrestaShop\Core\DomainError;
use VeraTag\PrestaShop\Core\ErrorCode;
use VeraTag\PrestaShop\Core\JsonDecoder;
use VeraTag\PrestaShop\Core\JsonEncoder;
use VeraTag\PrestaShop\Core\JsonObject;
use VeraTag\PrestaShop\Core\JsonList;
use VeraTag\PrestaShop\Persistence\SettingsRepository;
use VeraTag\PrestaShop\Persistence\SnapshotRepository;
use VeraTag\PrestaShop\Persistence\PushHistoryRepository;
use VeraTag\PrestaShop\Persistence\Transaction;
use VeraTag\PrestaShop\Persistence\ShopLock;
use VeraTag\PrestaShop\Renderer\RendererCache;
use VeraTag\PrestaShop\Synchronization\PushConfigurationService;

final readonly class ResetService
{
    public function __construct(private SettingsRepository $settings, private SnapshotRepository $snapshots, private PushHistoryRepository $history, private RendererCache $renderer, private Transaction $transaction, private ShopLock $lock, private PushConfigurationService $push)
    {
    }

    public function disconnect(): JsonObject
    {
        return $this->lock->run(function (): JsonObject {
            $warning = $this->push->removeForDisconnect();
            $this->resetLocal();
            return new JsonObject(['ok' => true,'backendRemovalWarning' => $warning]);
        });
    }

    public function resetLocal(): void
    {
        $this->transaction->run(function (): void {
            $this->snapshots->clear();
            $this->settings->reset();
            $this->history->clear();
        });
        $this->renderer->clear();
    }

    public function uninstall(): void
    {
        $this->lock->run(function (): void {
            $warning = $this->push->removeForDisconnect(3);
            if ($warning !== null) {
                error_log('vera[tag]: remote push removal failed during uninstall.');
            } $this->resetLocal();
        });
    }
}
