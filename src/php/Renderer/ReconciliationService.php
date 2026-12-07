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

namespace VeraTag\PrestaShop\Renderer;

use VeraTag\PrestaShop\Core\JsonObject;
use VeraTag\PrestaShop\Core\JsonList;
use VeraTag\PrestaShop\Persistence\SnapshotRepository;
use VeraTag\PrestaShop\Persistence\SettingsRepository;

final readonly class ReconciliationService
{
    public function __construct(private RendererCache $cache, private SnapshotRepository $snapshots, private SettingsRepository $settings)
    {
    }

    public function reconcileAll(): JsonObject
    {
        $this->cache->removeUnused();
        foreach ($this->snapshots->raw()->renderers() as $renderer) {
            $this->cache->reconcile($renderer);
        }
        $this->settings->setNextRendererAt(new \DateTimeImmutable('+2700 seconds', new \DateTimeZone('UTC')));
        return $this->status();
    }

    public function status(): JsonObject
    {
        $statuses = [];
        $ok = true;
        foreach ($this->snapshots->raw()->renderers() as $renderer) {
            $status = $this->cache->status($renderer);
            $statuses[] = $status;
            $ok = $ok && $status->boolean('lastFetchOk');
        }
        return new JsonObject(['ok' => $ok,'message' => $statuses === [] ? 'No render scripts are currently required.' : ($ok ? 'All required render scripts are cached.' : 'One or more required render scripts are missing or stale.'),'statuses' => new JsonList($statuses)]);
    }
}
