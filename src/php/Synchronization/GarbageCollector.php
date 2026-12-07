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
use VeraTag\PrestaShop\Persistence\SnapshotRepository;
use VeraTag\PrestaShop\Persistence\DictionaryRepository;
use VeraTag\PrestaShop\Core\Snapshot;

final readonly class GarbageCollector
{
    public function __construct(private SnapshotRepository $snapshots, private DictionaryRepository $dictionary)
    {
    }

    public function collectDetached(Snapshot $before): void
    {
        $after = $this->snapshots->raw();
        $old = $this->references($before);
        $new = $this->references($after);
        foreach (array_diff_key($old[0], $new[0]) as $ref => $unused) {
            $this->dictionary->deleteConfiguration($ref);
        }
        $new = $this->references($this->snapshots->raw());
        foreach (array_diff_key($old[1], $new[1]) as $ref => $unused) {
            $this->dictionary->deletePlacement($ref);
        }
        foreach (array_diff_key($old[2], $new[2]) as $ref => $unused) {
            $this->dictionary->deleteTextTemplate($ref);
        }
    }

    /** @return array{array<string,true>,array<string,true>,array<string,true>} */
    private function references(Snapshot $snapshot): array
    {
        $configs = [];
        $placements = [];
        $templates = [];
        foreach ($snapshot->pages as $page) {
            foreach ($page->content as $item) {
                if ($item->configurationRef !== null) {
                    $configs[$item->configurationRef] = true;
                }
            }
        }
        foreach ($snapshot->configurations as $configuration) {
            foreach ($configuration->placementRefs as $ref) {
                $placements[$ref] = true;
            }
            foreach ($configuration->slots as $bindings) {
                foreach ($bindings as $binding) {
                    if ($binding->has('templateRef')) {
                        $templates[$binding->string('templateRef')] = true;
                    }
                }
            }
        }
        return [$configs,$placements,$templates];
    }
}
