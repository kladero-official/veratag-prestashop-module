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

namespace VeraTag\PrestaShop\Frontend;

use VeraTag\PrestaShop\Core\JsonObject;
use VeraTag\PrestaShop\Core\JsonList;
use VeraTag\PrestaShop\Core\LanguageSettings;
use VeraTag\PrestaShop\Core\Configuration;
use VeraTag\PrestaShop\Core\TextTemplate;
use VeraTag\PrestaShop\Persistence\SnapshotRepository;

final readonly class DisclosureLoader
{
    public function __construct(private SnapshotRepository $snapshots)
    {
    }

    public function load(PageContext $context, LanguageSettings $settings, string $acceptLanguage): PageDisclosure
    {
        $snapshot = $this->snapshots->raw();
        $records = [];
        $renderers = [];
        $candidates = LanguageSelector::candidates($settings, $acceptLanguage, $context->locale);
        foreach ($snapshot->pages as $page) {
            if (!PageMatcher::matches($page->url, $context)) {
                continue;
            }
            foreach ($page->content as $item) {
                if ($item->disclosed !== true || $item->configurationRef === null || $item->disclosureType === null || trim($item->disclosureType) === '' || !isset($snapshot->configurations[$item->configurationRef]) || $settings->fallback === null) {
                    continue;
                }
                $config = $snapshot->configurations[$item->configurationRef];
                $byLanguage = $this->resolveSlots($config, $snapshot->templates);
                $language = LanguageSelector::select(array_keys($byLanguage), $candidates, $settings->fallback->value);
                if ($language === null) {
                    continue;
                }
                $slots = $byLanguage[$language];
                $placements = [];
                foreach ($config->placementRefs as $ref) {
                    if (!isset($snapshot->placements[$ref])) {
                        continue;
                    }
                    $placement = $snapshot->placements[$ref];
                    $resolved = PlacementResolver::resolve($placement, $slots);
                    if ($resolved !== null) {
                        $placements[] = $resolved;
                        $renderers[$placement->renderer->fileName] = $placement->renderer;
                    }
                }
                if ($placements === []) {
                    continue;
                }
                $records[] = new JsonObject(['contentIdentification' => new JsonObject(['contentId' => $item->id,'contentType' => $item->type,'contentHtmlTag' => $item->tag]),'disclosure' => new JsonObject(['type' => $item->disclosureType,'disclosureInformation' => new JsonObject(['disclosureAcronym' => trim($slots['disclosure_acronym']),'disclosureLabel' => trim($slots['disclosure_label']),'disclosureGeneralMessage' => trim($slots['disclosure_message']),'disclosureLanguage' => $language]),'disclosurePlacements' => new JsonList($placements)])]);
            }
        }
        return new PageDisclosure(new JsonObject(['site' => $context->site,'page' => $context->url(),'contentRecords' => new JsonList($records)]), $renderers);
    }

    /** @param array<string,TextTemplate> $templates @return array<string,array<string,string>> */
    private function resolveSlots(Configuration $config, array $templates): array
    {
        $languages = [];
        foreach ($config->slots as $slot => $bindings) {
            foreach ($bindings as $language => $binding) {
                $text = null;
                if ($binding->has('custom')) {
                    $text = $binding->string('custom');
                } else {
                    $ref = trim($binding->string('templateRef'));
                    if (isset($templates[$ref])) {
                        $text = $templates[$ref]->texts[$language] ?? null;
                    }
                }
                if ($text !== null && trim($text) !== '') {
                    $languages[$language][$slot] = $text;
                }
            }
        }
        ksort($languages);
        return array_filter($languages, static fn(array $slots): bool => isset($slots['disclosure_acronym'], $slots['disclosure_label'], $slots['disclosure_message']));
    }
}
