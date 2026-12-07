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
use VeraTag\PrestaShop\Core\JsonObject;
use VeraTag\PrestaShop\Core\StatusSource;
use VeraTag\PrestaShop\Backend\BackendService;
use VeraTag\PrestaShop\Persistence\SettingsRepository;
use VeraTag\PrestaShop\Persistence\SnapshotRepository;
use VeraTag\PrestaShop\Persistence\ContentRepository;
use VeraTag\PrestaShop\Persistence\Transaction;
use VeraTag\PrestaShop\Persistence\ShopLock;
use VeraTag\PrestaShop\Persistence\Batch;
use VeraTag\PrestaShop\Renderer\ReconciliationService;

final readonly class PullService
{
    public function __construct(private BackendService $backend, private SettingsRepository $settings, private SnapshotRepository $snapshots, private ContentRepository $content, private Transaction $transaction, private ShopLock $lock, private ReconciliationService $renderer)
    {
    }

    public function status(): JsonObject
    {
        $batch = $this->snapshots->latest();
        $last = $this->settings->pullStatus();
        return new JsonObject([
            'ok' => true,
            'message' => 'Pull synchronization status loaded successfully.',
            'entryCount' => $last->get('receivedDisclosureEntryCount'),
            'lastPullSynchronizationStatus' => $last,
            'nextPullSynchronizationAt' => SettingsRepository::utc($this->settings->nextPullAt()),
            'storedContentCount' => $this->content->count(),
            'storedContentSynchronizedAt' => $batch === null ? null : SettingsRepository::utc(new \DateTimeImmutable($batch->synchronizedAt, new \DateTimeZone('UTC'))),
            'batchId' => null,
        ]);
    }

    public function run(): JsonObject
    {
        return $this->lock->run(fn(): JsonObject=>$this->runLocked());
    }

    public function runIfDue(\DateTimeImmutable $now): ?JsonObject
    {
        return $this->lock->run(function () use ($now): ?JsonObject {
            return $this->settings->getApiKey() !== '' && $this->settings->nextPullAt() <= $now ? $this->runLocked() : null;
        });
    }

    public function saveApiKey(string $key): JsonObject
    {
        return $this->lock->run(function () use ($key): JsonObject {
            $trimmed = trim($key);
            if ($trimmed !== $this->settings->getApiKey()) {
                $this->settings->setApiKey($trimmed);
                $this->settings->resetPullStatus();
                $this->runLocked();
            }
            return $this->status();
        });
    }


    private function runLocked(): JsonObject
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $batch = null;
        $code = 0;
        $message = '';
        $statusText = '';
        $ok = false;
        $source = StatusSource::Local;
        try {
            $key = $this->settings->getApiKey();
            if ($key === '') {
                throw new DomainError(ErrorCode::Invalid, 'Missing Pull Synchronization API Key.', 400);
            }
            $response = $this->backend->fetchSnapshot($key);
            $code = $response->statusCode;
            $statusText = $response->statusText;
            $source = StatusSource::Protocol;
            \VeraTag\PrestaShop\Backend\ErrorDescriber::requireSuccess($response);
            $source = StatusSource::Backend;
            $snapshot = \VeraTag\PrestaShop\Core\Snapshot::fromJson($response->json());
            $source = StatusSource::Local;
            $batch = $this->transaction->run(function () use ($snapshot, $now): Batch {
                $batch = $this->snapshots->replace($snapshot, $now);
                $this->settings->write('connected', true);
                return $batch;
            });
            $ok = true;
            $source = StatusSource::Backend;
            $message = 'Pull synchronization completed successfully.';
        } catch (DomainError $error) {
            $message = $error->getMessage();
        }
        $this->settings->savePullStatus(new JsonObject(['httpResponseCode' => $code,'httpStatusText' => $statusText,'message' => $message,'ok' => $ok,'receivedDisclosureEntryCount' => $batch?->count,'statusSource' => $source->value,'updated_at' => SettingsRepository::utc($now)]));
        $this->settings->setNextPullAt(new \DateTimeImmutable('+2700 seconds', new \DateTimeZone('UTC')));
        if ($ok) {
            $this->renderer->reconcileAll();
        }
        return $this->status()->with(['ok' => $ok,'message' => $message,'batchId' => $batch?->id]);
    }
}
