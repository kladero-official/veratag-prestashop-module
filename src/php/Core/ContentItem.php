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

namespace VeraTag\PrestaShop\Core;

final readonly class ContentItem
{
    /** @param list<Issue> $issues */
    public function __construct(public string $id, public string $type, public string $tag, public null|bool|int|float|string|JsonObject|JsonList $display, public ?string $disclosureType, public ?string $configurationRef, public ?bool $disclosed, public array $issues)
    {
    }

    public static function fromJson(JsonObject $value): self
    {
        return new self(trim($value->string('contentId', true)), trim($value->string('contentType', true)), trim($value->string('contentHtmlTag', true)), $value->get('contentDisplay'), self::optionalText($value->nullableString('disclosureType')), self::optionalText($value->nullableString('configurationRef')), $value->get('shouldBeDisclosed') === null ? null : $value->boolean('shouldBeDisclosed'), Issue::list($value->list('issues')));
    }

    private static function optionalText(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim($value);
        return $value === '' ? null : $value;
    }

    public function json(): JsonObject
    {
        return new JsonObject(['contentId' => $this->id, 'contentType' => $this->type, 'contentHtmlTag' => $this->tag, 'contentDisplay' => $this->display, 'disclosureType' => $this->disclosureType, 'configurationRef' => $this->configurationRef, 'shouldBeDisclosed' => $this->disclosed, 'issues' => new JsonList(array_map(static fn (Issue $issue): JsonObject => $issue->json(), $this->issues))]);
    }
}
