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

use VeraTag\PrestaShop\Core\Issue;
use VeraTag\PrestaShop\Persistence\ContentRepository;
use VeraTag\PrestaShop\Persistence\DictionaryRepository;
use VeraTag\PrestaShop\Persistence\IssueRepository;

final readonly class IssueAggregator
{
    public function __construct(private ContentRepository $content, private DictionaryRepository $dictionary, private IssueRepository $issues)
    {
    }

    public function reconcile(): void
    {
        $configurations = $this->dictionary->configurations();
        $placements = $this->dictionary->placements();
        $templates = $this->dictionary->templates();
        foreach ($this->content->rows() as $row) {
            $item = $this->content->item($row);
            $issues = $item->issues;
            $configuration = $item->configurationRef === null ? null : ($configurations[$item->configurationRef] ?? null);
            if ($configuration !== null) {
                $issues = array_merge($issues, $configuration->issues);
                foreach ($configuration->placementRefs as $ref) {
                    if (isset($placements[$ref])) {
                        $issues = array_merge($issues, $placements[$ref]->issues);
                    }
                }
                foreach ($configuration->slots as $languages) {
                    foreach ($languages as $binding) {
                        if ($binding->has('templateRef')) {
                            $ref = $binding->string('templateRef');
                            if (isset($templates[$ref])) {
                                $issues = array_merge($issues, $templates[$ref]->issues);
                            }
                        }
                    }
                }
            }
            $this->issues->replaceForContent($row->integer('id'), $issues);
        }
    }
}
